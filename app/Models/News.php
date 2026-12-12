<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
