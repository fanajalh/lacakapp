<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\JobVacancy;
use App\Models\News;
use App\Models\School;
use App\Services\DashboardCacheService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(): View
    {
        $stats = $this->dashboardCache->getPublicHomeStats();
        $schools = $this->dashboardCache->getActiveSchools()->take(4);

        $rawFeed = $this->dashboardCache->rememberPublicHomeFeed(function (): array {
            $jobs = JobVacancy::with('school:id,name,code')
                ->active()
                ->latest()
                ->take(3)
                ->get()
                ->map(fn (JobVacancy $j): array => [
                    'attrs' => $j->getAttributes(),
                    'school' => $j->school?->getAttributes(),
                ])
                ->all();

            $events = Event::with('school:id,name,code')
                ->active()
                ->orderBy('start_date')
                ->take(3)
                ->get()
                ->map(fn (Event $e): array => [
                    'attrs' => $e->getAttributes(),
                    'school' => $e->school?->getAttributes(),
                ])
                ->all();

            $news = News::with('school:id,name,code')
                ->published()
                ->latest('published_at')
                ->take(3)
                ->get()
                ->map(fn (News $n): array => [
                    'attrs' => $n->getAttributes(),
                    'school' => $n->school?->getAttributes(),
                ])
                ->all();

            return compact('jobs', 'events', 'news');
        });

        $latestJobs = $this->hydrateWithSchool(JobVacancy::class, $rawFeed['jobs'] ?? []);
        $latestEvents = $this->hydrateWithSchool(Event::class, $rawFeed['events'] ?? []);
        $latestNews = $this->hydrateWithSchool(News::class, $rawFeed['news'] ?? []);

        return view('welcome', compact('stats', 'schools', 'latestJobs', 'latestEvents', 'latestNews'));
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  array<int, array{attrs: array<string, mixed>, school: array<string, mixed>|null}>  $rows
     * @return Collection<int, TModel>
     */
    protected function hydrateWithSchool(string $modelClass, array $rows): Collection
    {
        $models = [];
        foreach ($rows as $row) {
            /** @var TModel $model */
            $model = $modelClass::hydrate([$row['attrs']])->first();
            $school = $row['school'] ? School::hydrate([$row['school']])->first() : null;
            $model->setRelation('school', $school);
            $models[] = $model;
        }

        return new Collection($models);
    }
}
