<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class JobApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status', '');

        $applications = JobApplication::with(['user.school', 'user.alumniProfile.major', 'jobVacancy'])
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('school_id', $user->school_id)))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.applications.index', compact('applications', 'status'));
    }

    public function updateStatus(Request $request, JobApplication $application): RedirectResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $application->user?->school_id !== $user->school_id) {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:pending,reviewed,accepted,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $application->update($data);

        return back()->with('success', 'Status lamaran berhasil diperbarui menjadi "' . $application->statusLabel() . '".');
    }

    public function destroy(Request $request, JobApplication $application): RedirectResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $application->user?->school_id !== $user->school_id) {
            abort(403);
        }

        if ($application->cv_url) {
            Storage::disk('public')->delete($application->cv_url);
        }

        $application->delete();

        return back()->with('success', 'Data lamaran berhasil dihapus.');
    }
}
