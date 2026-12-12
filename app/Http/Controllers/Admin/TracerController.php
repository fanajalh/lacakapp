<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Services\TracerExcelExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TracerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status', '');
        $schoolId = $request->query('school_id', '');

        $submissions = TracerSubmission::with(['alumniProfile.user.school', 'alumniProfile.major', 'work', 'study', 'entrepreneur'])
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->whereHas('alumniProfile.user', fn ($u) => $u->where('school_id', $user->school_id)))
            ->when($user->isSuperAdmin() && $schoolId !== '', fn ($q) => $q->whereHas('alumniProfile.user', fn ($u) => $u->where('school_id', $schoolId)))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        $schools = $user->isSuperAdmin() ? School::orderBy('name')->get() : collect();

        return view('admin.tracers.index', compact('submissions', 'schools', 'status', 'schoolId'));
    }

    public function destroy(Request $request, TracerSubmission $submission): RedirectResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $submission->alumniProfile?->user?->school_id !== $user->school_id) {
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
