<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\JobVacancy;
use App\Models\News;
use App\Services\DashboardCacheService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(): View
    {
        $stats = $this->dashboardCache->getPublicHomeStats();
        $schools = $this->dashboardCache->getActiveSchools()->take(4);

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
