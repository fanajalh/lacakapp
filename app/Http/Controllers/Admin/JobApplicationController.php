<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Services\DashboardCacheService;
use App\Services\PrivateDocumentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JobApplicationController extends Controller
{
    public function __construct(
        protected PrivateDocumentStorage $documentStorage,
        protected DashboardCacheService $dashboardCache,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $status = (string) $request->query('status', '');
        $jobId = (int) $request->query('job_id', 0);
        $schoolId = $user->isSuperAdmin() ? (int) $request->query('school_id', 0) : 0;
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $perPage = $this->resolveBatchPerPage($request);

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        $jobScopedQuery = JobApplication::query()
            ->forUserSchool($user)
            ->when($jobId > 0, fn ($q) => $q->where('job_vacancy_id', $jobId));

        $schoolBreakdown = collect();
        if ($user->isSuperAdmin()) {
            $schoolMap = $schools->keyBy('id');
            $schoolBreakdown = (clone $jobScopedQuery)
                ->selectRaw('school_id, COUNT(*) as total')
                ->groupBy('school_id')
                ->get()
                ->map(function ($row) use ($schoolMap): array {
                    $school = $row->school_id !== null ? $schoolMap->get((int) $row->school_id) : null;

                    return [
                        'school_id' => $row->school_id !== null ? (int) $row->school_id : 0,
                        'code' => $school?->code ?? 'UMUM',
                        'name' => $school?->name ?? 'Sekolah Tidak Tercatat',
                        'total' => (int) $row->total,
                    ];
                })
                ->sortByDesc('total')
                ->values();
        }

        $baseQuery = (clone $jobScopedQuery)
            ->when($user->isSuperAdmin() && $schoolId > 0, fn ($q) => $q->where('school_id', $schoolId))
            ->when($search !== '', function ($q) use ($escapedSearch) {
                $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$escapedSearch}%")
                    ->orWhere('nisn', 'like', "%{$escapedSearch}%")
                    ->orWhere('email', 'like', "%{$escapedSearch}%"));
            });

        $applications = $this->paginateOrFetchAll(
            (clone $baseQuery)
                ->with(['user.school', 'user.alumniProfile.major', 'jobVacancy'])
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->latest(),
            $perPage
        );

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('admin.applications._rows', compact('applications'))->render(),
                'next_url' => $this->nextBatchPageUrl($applications),
                'ids' => $applications->pluck('id')->values()->all(),
            ]);
        }

        $jobs = JobVacancy::orderByDesc('id')
            ->get(['id', 'school_id', 'title', 'company_name', 'hrd_token', 'hrd_token_enabled'])
            ->each(function (JobVacancy $j) use ($user): void {
                if (! $user->isSuperAdmin() && $j->school_id !== $user->school_id) {
                    $j->hrd_token = null;
                }
            });

        $selectedJob = $jobId > 0 ? $jobs->firstWhere('id', $jobId) : null;

        $countsRaw = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            '' => (int) $countsRaw->sum(),
            'pending' => (int) ($countsRaw['pending'] ?? 0),
            'reviewed' => (int) ($countsRaw['reviewed'] ?? 0),
            'forwarded' => (int) ($countsRaw['forwarded'] ?? 0),
            'accepted' => (int) ($countsRaw['accepted'] ?? 0),
            'rejected' => (int) ($countsRaw['rejected'] ?? 0),
        ];

        return view('admin.applications.index', compact(
            'applications',
            'status',
            'jobId',
            'schoolId',
            'search',
            'perPage',
            'schools',
            'schoolBreakdown',
            'jobs',
            'selectedJob',
            'statusCounts'
        ));
    }

    public function updateStatus(Request $request, JobApplication $application): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $application->school_id !== $user->school_id) {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:pending,reviewed,forwarded,accepted,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $application->update($data);

        return back()->with('success', 'Status lamaran berhasil diperbarui menjadi "'.$application->statusLabel().'".');
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1', 'max:500'],
            'application_ids.*' => ['integer'],
            'status' => ['required', 'in:pending,reviewed,forwarded,accepted,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'application_ids.required' => 'Pilih minimal satu lamaran untuk diperbarui secara massal.',
        ]);

        $targetQuery = JobApplication::whereIn('id', $data['application_ids']);

        if (! $user->isSuperAdmin()) {
            $hasForeign = (clone $targetQuery)
                ->where(fn ($q) => $q->whereNull('school_id')->orWhere('school_id', '!=', $user->school_id))
                ->exists();
            if ($hasForeign) {
                abort(403);
            }
        }

        $schoolIds = (clone $targetQuery)->distinct()->pluck('school_id')->filter()->values();

        $note = trim((string) ($data['admin_notes'] ?? ''));
        $payload = [
            'status' => $data['status'],
            'updated_at' => now(),
        ];
        if ($note !== '') {
            $payload['admin_notes'] = $note;
        }

        $updatedCount = $targetQuery->update($payload);

        if ($updatedCount === 0) {
            return back()->with('error', 'Data lamaran yang dipilih tidak ditemukan.');
        }

        if ($schoolIds->isEmpty()) {
            $this->dashboardCache->invalidateGlobal();
        } else {
            foreach ($schoolIds as $sid) {
                $this->dashboardCache->invalidateSchool((int) $sid);
            }
        }

        $label = JobApplication::statusLabels()[$data['status']] ?? $data['status'];

        return back()->with('success', $updatedCount.' lamaran berhasil diperbarui menjadi "'.$label.'".');
    }

    public function rejectRemaining(Request $request, JobVacancy $job): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $note = trim((string) ($data['admin_notes'] ?? ''));
        $note = $note !== '' ? $note : 'Seleksi perusahaan telah selesai.';

        $targetQuery = JobApplication::query()
            ->forUserSchool($user)
            ->where('job_vacancy_id', $job->id)
            ->where('status', 'forwarded');

        $schoolIds = (clone $targetQuery)->distinct()->pluck('school_id')->filter()->values();

        $updatedCount = $targetQuery->update([
            'status' => 'rejected',
            'admin_notes' => $note,
            'updated_at' => now(),
        ]);

        if ($updatedCount === 0) {
            return back()->with('error', 'Tidak ada pelamar berstatus "Diserahkan ke HRD" pada lowongan ini.');
        }

        if ($schoolIds->isEmpty()) {
            $this->dashboardCache->invalidateGlobal();
        } else {
            foreach ($schoolIds as $sid) {
                $this->dashboardCache->invalidateSchool((int) $sid);
            }
        }

        return back()->with('success', $updatedCount.' sisa pelamar pada lowongan "'.$job->title.'" ditandai "Tidak Lolos".');
    }

    public function destroy(Request $request, JobApplication $application): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $application->school_id !== $user->school_id) {
            abort(403);
        }

        $this->documentStorage->delete($application->cv_url);
        $application->delete();

        return back()->with('success', 'Data lamaran berhasil dihapus.');
    }
}
