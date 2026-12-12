<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TracerSubmission;
use App\Services\DashboardCacheService;
use App\Services\TracerExcelExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TracerController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $status = (string) $request->query('status', '');
        $schoolId = (string) $request->query('school_id', '');
        $perPage = $this->resolveBatchPerPage($request);

        $submissions = $this->paginateOrFetchAll(
            TracerSubmission::with(['alumniProfile.user.school', 'alumniProfile.major', 'work', 'study', 'entrepreneur'])
                ->forUserSchool($user)
                ->when($user->isSuperAdmin() && $schoolId !== '', fn ($q) => $q->where('school_id', (int) $schoolId))
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->latest('submitted_at'),
            $perPage
        );

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('admin.tracers._rows', compact('submissions'))->render(),
                'next_url' => $this->nextBatchPageUrl($submissions),
            ]);
        }

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        return view('admin.tracers.index', compact('submissions', 'schools', 'status', 'schoolId', 'perPage'));
    }

    public function destroy(Request $request, TracerSubmission $submission): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $submission->school_id !== $user->school_id) {
            abort(403);
        }

        $submission->delete();

        return back()->with('success', 'Data laporan Tracer Study berhasil dihapus.');
    }

    public function export(Request $request, TracerExcelExporter $exporter): Response
    {
        return $exporter->download($request->user());
    }
}
