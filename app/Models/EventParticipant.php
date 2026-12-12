<?php

namespace App\Models;

use App\Models\Concerns\HasSchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventParticipant extends Model
{
    use HasSchoolScope;

    protected $fillable = [
        'event_id',
        'user_id',
        'school_id',
        'status',
    ];

    protected static function booted(): void
    {
        static::saving(function (EventParticipant $participant): void {
            if (($participant->school_id === null || ($participant->isDirty('user_id') && ! $participant->isDirty('school_id'))) && $participant->user_id !== null) {
                $participant->school_id = $participant->relationLoaded('user')
                    ? $participant->user?->school_id
                    : User::whereKey($participant->user_id)->value('school_id');
            }
        });
    }

    public static function statusLabels(): array
    {
        return [
            'registered' => 'Terdaftar',
            'attended' => 'Hadir',
            'cancelled' => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
