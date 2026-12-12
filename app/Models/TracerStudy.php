<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TracerStudy extends Model
{
    protected $fillable = [
        'tracer_submission_id',
        'university_name',
        'study_program',
        'enrollment_date',
        'is_linear',
    ];

    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
            'is_linear' => 'boolean',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(TracerSubmission::class, 'tracer_submission_id');
    }
}
