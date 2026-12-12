<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AlumniProfile extends Model
{
    protected $fillable = [
        'user_id',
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
