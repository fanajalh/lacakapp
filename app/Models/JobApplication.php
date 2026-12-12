<?php

namespace App\Models;

use App\Models\Concerns\HasSchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    use HasSchoolScope;

    protected $fillable = [
        'job_vacancy_id',
        'user_id',
        'school_id',
        'cv_url',
        'cover_letter',
        'status',
        'admin_notes',
    ];

    protected static function booted(): void
    {
        static::saving(function (JobApplication $application): void {
            if (($application->school_id === null || ($application->isDirty('user_id') && ! $application->isDirty('school_id'))) && $application->user_id !== null) {
                $application->school_id = $application->relationLoaded('user')
                    ? $application->user?->school_id
                    : User::whereKey($application->user_id)->value('school_id');
            }
        });
    }

    public static function statusLabels(): array
    {
        return [
            'pending' => 'Menunggu BKK',
            'reviewed' => 'Ditinjau BKK',
            'forwarded' => 'Diserahkan ke HRD',
            'accepted' => 'Diterima',
            'rejected' => 'Tidak Lolos',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function jobVacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
