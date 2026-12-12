<?php

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\JobVacancy;
use App\Models\News;
use App\Models\School;
use App\Models\TracerSubmission;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $working = TracerSubmission::where('status', 'bekerja')->count();
        $studying = TracerSubmission::where('status', 'kuliah')->count();
        $entrepreneur = TracerSubmission::where('status', 'wirausaha')->count();
        $seeking = TracerSubmission::where('status', 'belum_bekerja')->count();

        $stats = [
            'schools' => School::where('is_active', true)->count(),
            'alumni' => AlumniProfile::count(),
            'tracers' => TracerSubmission::count(),
            'jobs' => JobVacancy::active()->count(),
            'events' => Event::active()->count(),
            'absorbed' => $working + $studying + $entrepreneur,
            'working' => $working,
            'studying' => $studying,
            'entrepreneur' => $entrepreneur,
            'seeking' => $seeking,
        ];

        $schools = School::where('is_active', true)
            ->withCount(['majors', 'users'])
            ->orderBy('name')
            ->take(4)
            ->get();

        $latestJobs = JobVacancy::with('school')
            ->active()
            ->latest()
            ->take(3)
            ->get();

        $latestEvents = Event::with('school')
            ->active()
            ->orderBy('start_date')
            ->take(3)
            ->get();

        $latestNews = News::with('school')
            ->published()
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('welcome', compact('stats', 'schools', 'latestJobs', 'latestEvents', 'latestNews'));
    }
}
