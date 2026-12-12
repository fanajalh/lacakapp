<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $fillable = [
        'school_id',
        'created_by',
        'title',
        'slug',
        'description',
        'event_type',
        'location_type',
        'location_details',
        'start_date',
        'end_date',
        'banner_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event): void {
            if (! $event->slug) {
                $base = Str::limit(Str::slug($event->title) ?: 'kegiatan', 180, '');
                do {
                    $slug = $base.'-'.Str::lower(Str::random(5));
                } while (self::where('slug', $slug)->exists());

                $event->slug = $slug;
            }
        });
    }

    public static function eventTypeLabels(): array
    {
        return [
            'webinar' => 'Webinar',
            'bootcamp' => 'Bootcamp',
            'training' => 'Pelatihan',
            'job_fair' => 'Job Fair',
            'other' => 'Lainnya',
        ];
    }

    public static function locationTypeLabels(): array
    {
        return [
            'online' => 'Online',
            'offline' => 'Offline',
            'hybrid' => 'Hybrid',
        ];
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
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now()->startOfDay());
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

    public function participants(): HasMany
    {
        return $this->hasMany(EventParticipant::class);
    }
}
