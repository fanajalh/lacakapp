<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Services\DashboardCacheService;
use App\Services\PrivateDocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HrdReviewController extends Controller
{
    private const HRD_STAGES = ['forwarded', 'accepted', 'rejected'];

    public function __construct(
        protected PrivateDocumentStorage $documentStorage,
        protected DashboardCacheService $dashboardCache,
    ) {}

    public function show(Request $request, string $token): View
    {
        $job = $this->resolveActiveJob($token);
        $status = (string) $request->query('status', '');

        $baseQuery = JobApplication::query()
            ->where('job_vacancy_id', $job->id)
            ->whereIn('status', self::HRD_STAGES);

        $countsRaw = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'all' => (int) $countsRaw->sum(),
            'forwarded' => (int) ($countsRaw['forwarded'] ?? 0),
            'accepted' => (int) ($countsRaw['accepted'] ?? 0),
            'rejected' => (int) ($countsRaw['rejected'] ?? 0),
        ];

        $applications = (clone $baseQuery)
            ->with(['user.school', 'user.alumniProfile.major'])
            ->when(in_array($status, self::HRD_STAGES, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('hrd.review', compact('job', 'applications', 'status', 'counts', 'token'));
    }

    public function updateStatus(Request $request, string $token, JobApplication $application): RedirectResponse
    {
        $job = $this->resolveActiveJob($token);

        if ($application->job_vacancy_id !== $job->id || ! in_array($application->status, self::HRD_STAGES, true)) {
            abort(404);
        }

        $data = $request->validate([
            'status' => ['required', 'in:forwarded,accepted,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $application->update($data);

        return back()->with('success', 'Keputusan HRD untuk '.$application->user?->name.' berhasil disimpan ("'.$application->statusLabel().'").');
    }

    public function bulkUpdateStatus(Request $request, string $token): RedirectResponse
    {
        $job = $this->resolveActiveJob($token);

        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1', 'max:500'],
            'application_ids.*' => ['integer'],
            'status' => ['required', 'in:forwarded,accepted,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'application_ids.required' => 'Pilih minimal satu pelamar terlebih dahulu.',
        ]);

        $targetQuery = JobApplication::query()
            ->where('job_vacancy_id', $job->id)
            ->whereIn('id', $data['application_ids'])
            ->whereIn('status', self::HRD_STAGES);

        $schoolIds = (clone $targetQuery)->distinct()->pluck('school_id')->filter()->values();

        $payload = [
            'status' => $data['status'],
            'updated_at' => now(),
        ];
        if (array_key_exists('admin_notes', $data) && $data['admin_notes'] !== null && trim($data['admin_notes']) !== '') {
            $payload['admin_notes'] = trim($data['admin_notes']);
        }

        $updatedCount = $targetQuery->update($payload);

        if ($updatedCount === 0) {
            return back()->with('error', 'Tidak ada pelamar yang valid untuk diperbarui.');
        }

        $this->invalidateSchoolsCache($schoolIds->all());

        $label = JobApplication::statusLabels()[$data['status']] ?? $data['status'];

        return back()->with('success', $updatedCount.' pelamar berhasil diperbarui menjadi "'.$label.'".');
    }

    public function rejectRemaining(Request $request, string $token): RedirectResponse
    {
        $job = $this->resolveActiveJob($token);

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $note = trim((string) ($data['admin_notes'] ?? ''));
        $note = $note !== '' ? $note : 'Tidak lolos seleksi perusahaan.';

        $targetQuery = JobApplication::query()
            ->where('job_vacancy_id', $job->id)
            ->where('status', 'forwarded');

        $schoolIds = (clone $targetQuery)->distinct()->pluck('school_id')->filter()->values();

        $updatedCount = $targetQuery->update([
            'status' => 'rejected',
            'admin_notes' => $note,
            'updated_at' => now(),
        ]);

        if ($updatedCount === 0) {
            return back()->with('error', 'Tidak ada pelamar berstatus "Diserahkan ke HRD" yang tersisa.');
        }

        $this->invalidateSchoolsCache($schoolIds->all());

        return back()->with('success', $updatedCount.' sisa pelamar yang belum lolos telah ditandai "Tidak Lolos".');
    }

    public function viewCv(string $token, JobApplication $application): BinaryFileResponse
    {
        $job = $this->resolveActiveJob($token);

        if ($application->job_vacancy_id !== $job->id || ! in_array($application->status, self::HRD_STAGES, true)) {
            abort(404);
        }

        return $this->documentStorage->inlineResponse(
            $application->cv_url,
            'Berkas CV tidak ditemukan di server.'
        );
    }

    protected function resolveActiveJob(string $token): JobVacancy
    {
        if (preg_match('/^[A-Za-z0-9_-]{16,80}$/', $token) !== 1) {
            abort(404);
        }

        $job = JobVacancy::with('school')
            ->where('hrd_token', $token)
            ->where('hrd_token_enabled', true)
            ->firstOrFail();

        // Bandingkan secara case-sensitive & constant-time (mengatasi collation MySQL case-insensitive)
        if (! hash_equals((string) $job->hrd_token, $token)) {
            abort(404);
        }

        return $job;
    }

    /**
     * @param  array<int, int|string>  $schoolIds
     */
    protected function invalidateSchoolsCache(array $schoolIds): void
    {
        if ($schoolIds === []) {
            $this->dashboardCache->invalidateGlobal();

            return;
        }

        foreach ($schoolIds as $sid) {
            $this->dashboardCache->invalidateSchool((int) $sid);
        }
    }
}
