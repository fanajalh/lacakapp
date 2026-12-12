<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TracerEntrepreneur extends Model
{
    protected $fillable = [
        'tracer_submission_id',
        'ownership_type',
        'employee_count',
        'monthly_omset_range',
        'business_type',
    ];

    protected function casts(): array
    {
        return [
            'employee_count' => 'integer',
        ];
    }

    public static function omsetLabels(): array
    {
        return [
            '<_5_juta' => '< 5 Juta',
            '5_-_15_juta' => '5 - 15 Juta',
            '>_15_juta' => '> 15 Juta',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(TracerSubmission::class, 'tracer_submission_id');
    }
}
