<?php

namespace App\Models;

use App\Models\Concerns\HasSchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AlumniProfile extends Model
{
    use HasSchoolScope;

    protected $fillable = [
        'user_id',
        'school_id',
        'major_id',
        'graduation_year',
        'phone_number',
        'avatar_url',
        'about_me',
        'skills',
        'linkedin_url',
        'portfolio_url',
        'resume_url',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'graduation_year' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AlumniProfile $profile): void {
            if (($profile->school_id === null || ($profile->isDirty('user_id') && ! $profile->isDirty('school_id'))) && $profile->user_id !== null) {
                $profile->school_id = $profile->relationLoaded('user')
                    ? $profile->user?->school_id
                    : User::whereKey($profile->user_id)->value('school_id');
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(MasterMajor::class, 'major_id');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(AlumniExperience::class)->orderByDesc('start_date');
    }

    public function tracerSubmission(): HasOne
    {
        return $this->hasOne(TracerSubmission::class);
    }
}
