<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\JobVacancy;
use App\Models\News;
use App\Models\SiteSetting;
use App\Services\DashboardCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function newsIndex(Request $request): View|JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);
        $escapedSearch = addcslashes($search, '%_\\');
        $rawCategory = (string) $request->query('category', '');
        $category = array_key_exists($rawCategory, News::categoryLabels()) ? $rawCategory : '';

        $articles = News::with(['school', 'author'])
            ->withCount([
                'likes',
                'comments' => fn ($q) => $q->whereNull('parent_id'),
            ])
            ->published()
            ->when($search !== '', function ($q) use ($escapedSearch) {
                $q->where(function ($sub) use ($escapedSearch) {
                    $sub->where('title', 'like', "%{$escapedSearch}%")
                        ->orWhere('summary', 'like', "%{$escapedSearch}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('published_at')
            ->simplePaginate(9)
            ->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('public.news._items', compact('articles'))->render(),
                'next_url' => $articles->nextPageUrl(),
            ]);
        }

        return view('public.news.index', compact('articles', 'search', 'category'));
    }

    public function newsShow(Request $request, string $slug): View
    {
        $article = News::with(['school', 'author'])
            ->withCount([
                'likes',
                'comments' => fn ($q) => $q->whereNull('parent_id'),
            ])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $visitorKey = NewsInteractionController::resolveVisitorKey($request);
        $hasLiked = $article->likes()->where('visitor_key', $visitorKey)->exists();
        $comments = $article->comments()
            ->whereNull('parent_id')
            ->with(['replies' => fn ($q) => $q->oldest()])
            ->latest()
            ->take(30)
            ->get();

        $related = News::with('school')
            ->published()
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('public.news.show', compact('article', 'related', 'hasLiked', 'comments'));
    }

    public function jobsIndex(Request $request): View|JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);
        $escapedSearch = addcslashes($search, '%_\\');
        $rawSchool = (string) $request->query('school_id', '');
        $schoolId = ($rawSchool === 'pusat' || ctype_digit($rawSchool)) ? $rawSchool : '';

        $jobs = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->when($search !== '', function ($q) use ($escapedSearch) {
                $q->where(function ($sub) use ($escapedSearch) {
                    $sub->where('title', 'like', "%{$escapedSearch}%")
                        ->orWhere('company_name', 'like', "%{$escapedSearch}%")
                        ->orWhere('location', 'like', "%{$escapedSearch}%");
                });
            })
            ->when($schoolId === 'pusat', fn ($q) => $q->whereNull('school_id'))
            ->when(is_numeric($schoolId), fn ($q) => $q->where('school_id', (int) $schoolId))
            ->latest()
            ->simplePaginate(9)
            ->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('public.jobs._items', compact('jobs'))->render(),
                'next_url' => $jobs->nextPageUrl(),
            ]);
        }

        $schools = $this->dashboardCache->getActiveSchools();

        return view('public.jobs.index', compact('jobs', 'schools', 'search', 'schoolId'));
    }

    public function jobsShow(string $slug): View
    {
        $job = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $otherJobs = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->where('id', '!=', $job->id)
            ->latest()
            ->take(6)
            ->get();

        return view('public.jobs.show', compact('job', 'otherJobs'));
    }

    public function jobfairIndex(Request $request): View|JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);
        $escapedSearch = addcslashes($search, '%_\\');
        $rawType = (string) $request->query('type', '');
        $type = array_key_exists($rawType, Event::eventTypeLabels()) ? $rawType : '';

        $events = Event::with('school')
            ->withCount('participants')
            ->active()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$escapedSearch}%"))
            ->when($type !== '', fn ($q) => $q->where('event_type', $type))
            ->orderBy('start_date')
            ->simplePaginate(9)
            ->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('public.jobfair._items', compact('events'))->render(),
                'next_url' => $events->nextPageUrl(),
            ]);
        }

        $featuredJobFair = Event::with('school')
            ->withCount('participants')
            ->active()
            ->where('event_type', 'job_fair')
            ->orderBy('start_date')
            ->first();

        return view('public.jobfair.index', compact('events', 'featuredJobFair', 'search', 'type'));
    }

    public function jobfairShow(string $slug): View
    {
        $event = Event::with('school')
            ->withCount('participants')
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $otherEvents = Event::with('school')
            ->active()
            ->where('id', '!=', $event->id)
            ->orderBy('start_date')
            ->take(3)
            ->get();

        return view('public.jobfair.show', compact('event', 'otherEvents'));
    }

    public function privacyPolicy(): View
    {
        $document = $this->dashboardCache->getLegalDocument(SiteSetting::KEY_PRIVACY);

        return view('public.legal', compact('document'));
    }

    public function termsConditions(): View
    {
        $document = $this->dashboardCache->getLegalDocument(SiteSetting::KEY_TERMS);

        return view('public.legal', compact('document'));
    }

    public function sitemap(): Response
    {
        $xml = $this->dashboardCache->rememberSitemapXml(function (): string {
            $urls = [
                ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0'],
                ['loc' => route('public.jobs.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
                ['loc' => route('public.jobfair.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
                ['loc' => route('public.news.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
                ['loc' => route('public.legal.privacy'), 'changefreq' => 'monthly', 'priority' => '0.4'],
                ['loc' => route('public.legal.terms'), 'changefreq' => 'monthly', 'priority' => '0.4'],
            ];

            JobVacancy::active()
                ->whereNotNull('slug')
                ->latest()
                ->limit(1000)
                ->get(['slug', 'updated_at'])
                ->each(function (JobVacancy $job) use (&$urls): void {
                    $urls[] = [
                        'loc' => route('public.jobs.show', $job->slug),
                        'lastmod' => $job->updated_at?->toAtomString(),
                        'changefreq' => 'daily',
                        'priority' => '0.8',
                    ];
                });

            Event::active()
                ->whereNotNull('slug')
                ->orderBy('start_date')
                ->limit(1000)
                ->get(['slug', 'updated_at'])
                ->each(function (Event $event) use (&$urls): void {
                    $urls[] = [
                        'loc' => route('public.jobfair.show', $event->slug),
                        'lastmod' => $event->updated_at?->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.8',
                    ];
                });

            News::published()
                ->latest('published_at')
                ->limit(1000)
                ->get(['slug', 'updated_at'])
                ->each(function (News $article) use (&$urls): void {
                    $urls[] = [
                        'loc' => route('public.news.show', $article->slug),
                        'lastmod' => $article->updated_at?->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                    ];
                });

            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

            foreach ($urls as $item) {
                $xml .= "  <url>\n";
                $xml .= '    <loc>'.htmlspecialchars($item['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8')."</loc>\n";
                if (! empty($item['lastmod'])) {
                    $xml .= '    <lastmod>'.$item['lastmod']."</lastmod>\n";
                }
                $xml .= '    <changefreq>'.$item['changefreq']."</changefreq>\n";
                $xml .= '    <priority>'.$item['priority']."</priority>\n";
                $xml .= "  </url>\n";
            }

            $xml .= "</urlset>\n";

            return $xml;
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
