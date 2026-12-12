<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TracerWork extends Model
{
    protected $fillable = [
        'tracer_submission_id',
        'location_scale',
        'location_country',
        'field_of_work',
        'salary_range',
        'company_name',
        'position',
        'start_date',
        'is_linear',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'is_linear' => 'boolean',
        ];
    }

    public static function salaryLabels(): array
    {
        return [
            '<_umr' => '< UMR',
            'umr_-_5_juta' => 'UMR - 5 Juta',
            '5_-_10_juta' => '5 - 10 Juta',
            '>_10_juta' => '> 10 Juta',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(TracerSubmission::class, 'tracer_submission_id');
    }
}
