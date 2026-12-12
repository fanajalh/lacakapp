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

        $applicationAgg = $user->jobApplications()
            ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END), 0) as accepted_count")
            ->first();

        $applicationsCount = (int) ($applicationAgg?->total_count ?? 0);
        $acceptedCount = (int) ($applicationAgg?->accepted_count ?? 0);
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
