<?php

namespace App\Observers;

use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\News;
use App\Models\School;
use App\Models\SiteSetting;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Database\Eloquent\Model;

class DashboardCacheObserver
{
    public function __construct(protected DashboardCacheService $cacheService) {}

    public function saved(Model $model): void
    {
        $this->invalidateForModel($model);
    }

    public function deleted(Model $model): void
    {
        $this->invalidateForModel($model);
    }

    protected function invalidateForModel(Model $model): void
    {
        if ($model instanceof School) {
            $this->cacheService->invalidateSchools($model->id);

            return;
        }

        if ($model instanceof MasterMajor) {
            $this->cacheService->invalidateMajors($model->school_id);
            if ($model->wasChanged('school_id')) {
                $originalSchoolId = $model->getOriginal('school_id');
                $this->cacheService->invalidateMajors($originalSchoolId !== null ? (int) $originalSchoolId : null);
            }

            return;
        }

        if ($model instanceof JobVacancy || $model instanceof Event) {
            $schoolId = $model->school_id;
            $originalSchoolId = $model->wasChanged('school_id') ? $model->getOriginal('school_id') : null;

            if ($schoolId === null || ($model->wasChanged('school_id') && $originalSchoolId === null)) {
                $this->cacheService->invalidateSharedContent();
            }

            if ($schoolId !== null) {
                $this->cacheService->invalidateSchool((int) $schoolId);
            }
            if ($originalSchoolId !== null) {
                $this->cacheService->invalidateSchool((int) $originalSchoolId);
            }

            return;
        }

        if ($model instanceof News || $model instanceof SiteSetting) {
            $this->cacheService->invalidateGlobal();

            return;
        }

        if ($model instanceof User) {
            $this->cacheService->invalidateSchool($model->school_id !== null ? (int) $model->school_id : null);
            if ($model->wasChanged('school_id')) {
                $originalSchoolId = $model->getOriginal('school_id');
                $this->cacheService->invalidateSchool($originalSchoolId !== null ? (int) $originalSchoolId : null);
            }

            return;
        }

        $schoolId = $this->resolveSchoolId($model);
        $this->cacheService->invalidateSchool($schoolId);
    }

    protected function resolveSchoolId(Model $model): ?int
    {
        if ($model instanceof AlumniProfile) {
            if ($model->school_id !== null) {
                return (int) $model->school_id;
            }

            $schoolId = $model->relationLoaded('user')
                ? $model->user?->school_id
                : User::whereKey($model->user_id)->value('school_id');

            return $schoolId !== null ? (int) $schoolId : null;
        }

        if ($model instanceof TracerSubmission) {
            if ($model->school_id !== null) {
                return (int) $model->school_id;
            }

            $profile = $model->relationLoaded('alumniProfile')
                ? $model->alumniProfile
                : AlumniProfile::with('user:id,school_id')->find($model->alumni_profile_id);

            $schoolId = $profile?->school_id ?? $profile?->user?->school_id;

            return $schoolId !== null ? (int) $schoolId : null;
        }

        if ($model instanceof TracerWork) {
            $submission = $model->relationLoaded('submission')
                ? $model->submission
                : TracerSubmission::with('alumniProfile.user:id,school_id')->find($model->tracer_submission_id);

            $schoolId = $submission?->school_id ?? $submission?->alumniProfile?->school_id ?? $submission?->alumniProfile?->user?->school_id;

            return $schoolId !== null ? (int) $schoolId : null;
        }

        if ($model instanceof JobApplication || $model instanceof EventParticipant) {
            if ($model->school_id !== null) {
                return (int) $model->school_id;
            }

            $schoolId = $model->relationLoaded('user')
                ? $model->user?->school_id
                : User::whereKey($model->user_id)->value('school_id');

            return $schoolId !== null ? (int) $schoolId : null;
        }

        return null;
    }
}
