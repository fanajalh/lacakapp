<?php

namespace App\Models;

use App\Models\Concerns\HasSchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EventParticipant extends Model
{
    use HasSchoolScope;

    protected $fillable = [
        'event_id',
        'user_id',
        'school_id',
        'status',
        'ticket_code',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (EventParticipant $participant): void {
            if (! $participant->ticket_code) {
                $participant->ticket_code = self::generateUniqueTicketCode();
            }
        });

        static::saving(function (EventParticipant $participant): void {
            if (($participant->school_id === null || ($participant->isDirty('user_id') && ! $participant->isDirty('school_id'))) && $participant->user_id !== null) {
                $participant->school_id = $participant->relationLoaded('user')
                    ? $participant->user?->school_id
                    : User::whereKey($participant->user_id)->value('school_id');
            }

            if ($participant->status === 'attended' && $participant->checked_in_at === null) {
                $participant->checked_in_at = now();
            } elseif ($participant->status !== 'attended' && $participant->isDirty('status')) {
                $participant->checked_in_at = null;
            }
        });
    }

    public static function generateUniqueTicketCode(): string
    {
        do {
            $code = 'LCK-'.strtoupper(Str::random(8));
        } while (self::where('ticket_code', $code)->exists());

        return $code;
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
