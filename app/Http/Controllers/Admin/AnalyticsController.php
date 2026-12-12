<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Services\AnalyticsReportService;
use App\Services\DashboardCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AnalyticsController extends Controller
{
    public function __construct(
        protected AnalyticsReportService $analytics,
        protected DashboardCacheService $dashboardCache,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $this->extractFilters($request, $user);

        $report = $this->analytics->buildSummary($user, $filters);
        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();
        $years = range((int) date('Y') + 1, 2018);

        return view('admin.analytics.index', compact('report', 'filters', 'schools', 'years'));
    }

    public function print(Request $request): View
    {
        $user = $request->user();
        $filters = $this->extractFilters($request, $user);
        $type = (string) $request->query('type', 'summary');
        if (! in_array($type, ['summary', 'tracer', 'alumni', 'applications', 'participants'], true)) {
            $type = 'summary';
        }
        $rawLimit = (string) $request->query('limit', '100');
        $isAll = $rawLimit === 'all';
        $limit = $isAll
            ? 'all'
            : (in_array((int) $rawLimit, [50, 100, 250, 500], true) ? (int) $rawLimit : 100);

        if ($isAll) {
            @set_time_limit(120);
        }

        $effectiveSchoolId = $user->isSuperAdmin() ? $filters['school_id'] : (int) $user->school_id;
        $selectedSchool = $effectiveSchoolId > 0 ? School::find($effectiveSchoolId) : null;

        $summary = $this->analytics->buildSummary($user, $filters);
        $records = collect();

        if ($type === 'tracer') {
            $records = $this->analytics->applyTracerFilters(
                TracerSubmission::with(['alumniProfile.user.school', 'alumniProfile.major', 'work', 'study', 'entrepreneur'])
                    ->latest('submitted_at'),
                $user,
                $filters
            )->when(! $isAll, fn (Builder $q) => $q->limit((int) $limit))->get();
        } elseif ($type === 'alumni') {
            $records = AlumniProfile::with(['user.school', 'major', 'tracerSubmission'])
                ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
                ->when($filters['graduation_year'] > 0, fn (Builder $q) => $q->where('graduation_year', $filters['graduation_year']))
                ->latest()
                ->when(! $isAll, fn (Builder $q) => $q->limit((int) $limit))
                ->get();
        } elseif ($type === 'applications') {
            $records = JobApplication::with(['user.school', 'user.alumniProfile.major', 'jobVacancy'])
                ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
                ->when($filters['date_from'] !== '', fn (Builder $q) => $q->where('created_at', '>=', $filters['date_from'].' 00:00:00'))
                ->when($filters['date_to'] !== '', fn (Builder $q) => $q->where('created_at', '<=', $filters['date_to'].' 23:59:59'))
                ->latest()
                ->when(! $isAll, fn (Builder $q) => $q->limit((int) $limit))
                ->get();
        } elseif ($type === 'participants') {
            $records = EventParticipant::with(['user.school', 'user.alumniProfile.major', 'event'])
                ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
                ->when($filters['date_from'] !== '', fn (Builder $q) => $q->where('created_at', '>=', $filters['date_from'].' 00:00:00'))
                ->when($filters['date_to'] !== '', fn (Builder $q) => $q->where('created_at', '<=', $filters['date_to'].' 23:59:59'))
                ->latest()
                ->when(! $isAll, fn (Builder $q) => $q->limit((int) $limit))
                ->get();
        }

        return view('admin.analytics.print', compact(
            'type',
            'limit',
            'filters',
            'selectedSchool',
            'summary',
            'records'
        ));
    }

    public function export(Request $request): Response
    {
        $user = $request->user();
        $filters = $this->extractFilters($request, $user);
        $type = (string) $request->query('type', 'tracer');
        if (! in_array($type, ['summary', 'tracer', 'alumni', 'applications', 'participants'], true)) {
            $type = 'tracer';
        }

        return $this->analytics->downloadExcel($user, $type, $filters);
    }

    /**
     * @return array{school_id: int, graduation_year: int, date_from: string, date_to: string}
     */
    protected function extractFilters(Request $request, \App\Models\User $user): array
    {
        return [
            'school_id' => $user->isSuperAdmin() ? max(0, (int) $request->query('school_id', 0)) : (int) $user->school_id,
            'graduation_year' => max(0, (int) $request->query('graduation_year', 0)),
            'date_from' => $this->sanitizeDateFilter((string) $request->query('date_from', '')),
            'date_to' => $this->sanitizeDateFilter((string) $request->query('date_to', '')),
        ];
    }

    protected function sanitizeDateFilter(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return '';
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);

            return $parsed && $parsed->format('Y-m-d') === $trimmed ? $trimmed : '';
        } catch (\Throwable) {
            return '';
        }
    }
}
