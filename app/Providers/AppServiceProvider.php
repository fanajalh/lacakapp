<?php

namespace App\Providers;

use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\News;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use App\Observers\DashboardCacheObserver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([
            School::class,
            MasterMajor::class,
            User::class,
            AlumniProfile::class,
            TracerSubmission::class,
            TracerWork::class,
            JobVacancy::class,
            JobApplication::class,
            Event::class,
            EventParticipant::class,
            News::class,
        ] as $modelClass) {
            $modelClass::observe(DashboardCacheObserver::class);
        }

        View::composer('layouts.dashboard', function (): void {
            $user = Auth::user();
            if ($user && $user->school_id !== null) {
                $user->loadMissing('school');
            }
        });
    }
}
