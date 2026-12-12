<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'school_id',
        'name',
        'nisn',
        'email',
        'role',
        'avatar',
        'email_verified_at',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if (! $user->wasChanged('school_id')) {
                return;
            }

            $schoolId = $user->school_id;

            AlumniProfile::where('user_id', $user->id)->update(['school_id' => $schoolId]);
            TracerSubmission::whereIn(
                'alumni_profile_id',
                AlumniProfile::where('user_id', $user->id)->select('id')
            )->update(['school_id' => $schoolId]);
            JobApplication::where('user_id', $user->id)->update(['school_id' => $schoolId]);
            EventParticipant::where('user_id', $user->id)->update(['school_id' => $schoolId]);
        });
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdminBkk(): bool
    {
        return $this->role === 'admin_bkk';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin_bkk'], true);
    }

    public function isAlumni(): bool
    {
        return $this->role === 'alumni';
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin Pusat',
            'admin_bkk' => 'Admin BKK Sekolah',
            default => 'Alumni',
        };
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function alumniProfile(): HasOne
    {
        return $this->hasOne(AlumniProfile::class);
    }

    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function eventParticipants(): HasMany
    {
        return $this->hasMany(EventParticipant::class);
    }
}
