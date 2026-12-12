<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\JobVacancy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['school', 'alumniProfile.major', 'alumniProfile.tracerSubmission']);
        $profile = $user->alumniProfile;
        $tracer = $profile?->tracerSubmission;

        $applicationsCount = $user->jobApplications()->count();
        $acceptedCount = $user->jobApplications()->where('status', 'accepted')->count();
        $eventsCount = $user->eventParticipants()->count();

        $latestJobs = JobVacancy::with('school')
            ->visibleTo($user)
            ->active()
            ->withExists(['jobApplications as is_applied' => fn ($q) => $q->where('user_id', $user->id)])
            ->latest()
            ->take(4)
            ->get();

        $latestEvents = Event::with('school')
            ->visibleTo($user)
            ->active()
            ->withExists(['participants as is_registered' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderBy('start_date')
            ->take(3)
            ->get();

        $recentApplications = $user->jobApplications()
            ->with('jobVacancy')
            ->latest()
            ->take(4)
            ->get();

        return view('alumni.dashboard', compact(
            'user',
            'profile',
            'tracer',
            'applicationsCount',
            'acceptedCount',
            'eventsCount',
            'latestJobs',
            'latestEvents',
            'recentApplications'
        ));
    }
}
