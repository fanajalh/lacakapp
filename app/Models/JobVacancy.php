<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class JobVacancy extends Model
{
    protected $fillable = [
        'school_id',
        'created_by',
        'title',
        'slug',
        'company_name',
        'location',
        'images',
        'description',
        'requirements',
        'is_active',
        'expires_at',
        'hrd_token',
        'hrd_token_enabled',
    ];

    protected $hidden = [
        'hrd_token',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'is_active' => 'boolean',
            'expires_at' => 'date',
            'hrd_token_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (JobVacancy $job): void {
            if (! $job->slug) {
                $job->slug = self::generateUniqueSlug($job->title, $job->company_name);
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?string $companyName = null): string
    {
        $base = Str::slug(trim($title.' '.($companyName ?? '')));
        if ($base === '') {
            $base = 'lowongan';
        }
        $base = Str::limit($base, 180, '');

        do {
            $slug = $base.'-'.Str::lower(Str::random(5));
        } while (self::where('slug', $slug)->exists());

        return $slug;
    }

    public function ensureHrdToken(): string
    {
        if (! $this->hrd_token) {
            $this->hrd_token = Str::random(40);
        }

        return $this->hrd_token;
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (!$user || $user->isSuperAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('school_id', $user->school_id)
                ->orWhereNull('school_id');
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now()->toDateString());
            });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
