<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TracerSubmission extends Model
{
    protected $fillable = [
        'alumni_profile_id',
        'status',
        'notes',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            'bekerja' => 'Bekerja',
            'kuliah' => 'Melanjutkan / Kuliah',
            'wirausaha' => 'Wirausaha',
            'belum_bekerja' => 'Belum Bekerja / Mencari Kerja',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function alumniProfile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class);
    }

    public function work(): HasOne
    {
        return $this->hasOne(TracerWork::class);
    }

    public function study(): HasOne
    {
        return $this->hasOne(TracerStudy::class);
    }

    public function entrepreneur(): HasOne
    {
        return $this->hasOne(TracerEntrepreneur::class);
    }
}
