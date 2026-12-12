<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\JobVacancy;
use App\Models\News;
use App\Services\DashboardCacheService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function newsIndex(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');

        $articles = News::with(['school', 'author'])
            ->published()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('summary', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.news.index', compact('articles', 'search', 'category'));
    }

    public function newsShow(string $slug): View
    {
        $article = News::with(['school', 'author'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $related = News::with('school')
            ->published()
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('public.news.show', compact('article', 'related'));
    }

    public function jobsIndex(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $schoolId = (string) $request->query('school_id', '');

        $jobs = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($schoolId === 'pusat', fn ($q) => $q->whereNull('school_id'))
            ->when(is_numeric($schoolId), fn ($q) => $q->where('school_id', (int) $schoolId))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $schools = $this->dashboardCache->getActiveSchools();

        return view('public.jobs.index', compact('jobs', 'schools', 'search', 'schoolId'));
    }

    public function jobsShow(int $id): View
    {
        $job = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->findOrFail($id);

        $otherJobs = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->where('id', '!=', $job->id)
            ->latest()
            ->take(6)
            ->get();

        return view('public.jobs.show', compact('job', 'otherJobs'));
    }

    public function jobfairIndex(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $type = (string) $request->query('type', '');

        $featuredJobFair = Event::with('school')
            ->withCount('participants')
            ->active()
            ->where('event_type', 'job_fair')
            ->orderBy('start_date')
            ->first();

        $events = Event::with('school')
            ->withCount('participants')
            ->active()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($type !== '', fn ($q) => $q->where('event_type', $type))
            ->orderBy('start_date')
            ->paginate(9)
            ->withQueryString();

        return view('public.jobfair.index', compact('events', 'featuredJobFair', 'search', 'type'));
    }

    public function jobfairShow(int $id): View
    {
        $event = Event::with('school')
            ->withCount('participants')
            ->active()
            ->findOrFail($id);

        $otherEvents = Event::with('school')
            ->active()
            ->where('id', '!=', $event->id)
            ->orderBy('start_date')
            ->take(3)
            ->get();

        return view('public.jobfair.show', compact('event', 'otherEvents'));
    }
}
