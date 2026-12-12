<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));

        $jobs = JobVacancy::with('school')
            ->visibleTo($user)
            ->active()
            ->withExists(['jobApplications as is_applied' => fn ($q) => $q->where('user_id', $user->id)])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('alumni.jobs.index', compact('jobs', 'search'));
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();

        $job = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->visibleTo($user)
            ->active()
            ->findOrFail($id);

        $application = JobApplication::where('job_vacancy_id', $job->id)
            ->where('user_id', $user->id)
            ->first();

        $otherJobs = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->visibleTo($user)
            ->active()
            ->where('id', '!=', $job->id)
            ->latest()
            ->take(3)
            ->get();

        return view('alumni.jobs.show', compact('job', 'application', 'otherJobs'));
    }

    public function apply(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $job = JobVacancy::visibleTo($user)->active()->findOrFail($id);

        $alreadyApplied = JobApplication::where('job_vacancy_id', $job->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return back()->with('error', 'Anda sudah melamar pada lowongan ini sebelumnya.');
        }

        $data = $request->validate([
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'cover_letter' => ['nullable', 'string', 'max:1000'],
        ], [
            'cv.required' => 'Berkas CV wajib diunggah.',
            'cv.mimes' => 'Format CV harus PDF, DOC, atau DOCX.',
            'cv.max' => 'Ukuran berkas CV maksimal 5 MB.',
        ]);

        $cvPath = $request->file('cv')->store('job_applications/cv', 'public');

        JobApplication::create([
            'job_vacancy_id' => $job->id,
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'cv_url' => $cvPath,
            'cover_letter' => $data['cover_letter'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('alumni.applications')
            ->with('success', 'Lamaran berhasil dikirim! Anda dapat memantau status lamaran di halaman ini.');
    }

    public function myApplications(Request $request): View
    {
        $applications = JobApplication::with(['jobVacancy.school'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('alumni.jobs.applications', compact('applications'));
    }

    public function updateApplication(Request $request, int $id): RedirectResponse
    {
        $application = JobApplication::where('user_id', $request->user()->id)->findOrFail($id);

        if ($application->status !== 'pending') {
            return back()->with('error', 'Lamaran yang sudah ditinjau atau diputus oleh BKK tidak dapat diubah lagi.');
        }

        $data = $request->validate([
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'cover_letter' => ['nullable', 'string', 'max:1000'],
        ], [
            'cv.mimes' => 'Format CV harus PDF, DOC, atau DOCX.',
            'cv.max' => 'Ukuran berkas CV maksimal 5 MB.',
        ]);

        $payload = [
            'cover_letter' => $data['cover_letter'] ?? null,
        ];

        if ($request->hasFile('cv')) {
            if ($application->cv_url) {
                Storage::disk('public')->delete($application->cv_url);
            }
            $payload['cv_url'] = $request->file('cv')->store('job_applications/cv', 'public');
        }

        $application->update($payload);

        return back()->with('success', 'Berkas & surat lamaran berhasil diperbarui.');
    }

    public function destroyApplication(Request $request, int $id): RedirectResponse
    {
        $application = JobApplication::where('user_id', $request->user()->id)->findOrFail($id);

        if ($application->status !== 'pending') {
            return back()->with('error', 'Lamaran yang sudah ditinjau atau diputus oleh BKK tidak dapat dibatalkan.');
        }

        if ($application->cv_url) {
            Storage::disk('public')->delete($application->cv_url);
        }

        $application->delete();

        return back()->with('success', 'Lamaran kerja berhasil dibatalkan.');
    }
}
