<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class News extends Model
{
    protected $table = 'news';

    protected $fillable = [
        'school_id',
        'created_by',
        'title',
        'slug',
        'category',
        'summary',
        'content',
        'thumbnail_url',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public static function categoryLabels(): array
    {
        return [
            'berita' => 'Berita BKK',
            'pengumuman' => 'Pengumuman',
            'tips_karier' => 'Tips Karier',
            'prestasi' => 'Prestasi Alumni',
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? $this->category;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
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

    /**
     * Batasi berita yang boleh dikelola & dibalas komentarnya (tenant-strict untuk Admin BKK).
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where('school_id', $user->school_id);
    }

    public function isManageableBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdminBkk()
            && $this->school_id !== null
            && $this->school_id === $user->school_id;
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(NewsLike::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(NewsComment::class);
    }
}
