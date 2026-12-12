<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Services\PrivateDocumentStorage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobController extends Controller
{
    public function __construct(protected PrivateDocumentStorage $documentStorage) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');

        $jobs = JobVacancy::with('school')
            ->active()
            ->withExists(['jobApplications as is_applied' => fn ($q) => $q->where('user_id', $user->id)])
            ->when($search !== '', function ($q) use ($escapedSearch) {
                $q->where(function ($sub) use ($escapedSearch) {
                    $sub->where('title', 'like', "%{$escapedSearch}%")
                        ->orWhere('company_name', 'like', "%{$escapedSearch}%")
                        ->orWhere('location', 'like', "%{$escapedSearch}%");
                });
            })
            ->latest()
            ->simplePaginate(9)
            ->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('alumni.jobs._items', compact('jobs'))->render(),
                'next_url' => $jobs->nextPageUrl(),
            ]);
        }

        return view('alumni.jobs.index', compact('jobs', 'search'));
    }

    public function show(Request $request, string $slug): View
    {
        $user = $request->user();

        $job = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $application = JobApplication::where('job_vacancy_id', $job->id)
            ->where('user_id', $user->id)
            ->first();

        $otherJobs = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->active()
            ->where('id', '!=', $job->id)
            ->latest()
            ->take(3)
            ->get();

        return view('alumni.jobs.show', compact('job', 'application', 'otherJobs'));
    }

    public function apply(Request $request, string $slug): RedirectResponse
    {
        $user = $request->user();

        $job = JobVacancy::active()->where('slug', $slug)->firstOrFail();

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

        $cvPath = $this->documentStorage->store($request->file('cv'), 'job_applications/cv');

        try {
            JobApplication::create([
                'job_vacancy_id' => $job->id,
                'user_id' => $user->id,
                'school_id' => $user->school_id,
                'cv_url' => $cvPath,
                'cover_letter' => $data['cover_letter'] ?? null,
                'status' => 'pending',
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->documentStorage->delete($cvPath);

            return back()->with('error', 'Anda sudah melamar pada lowongan ini sebelumnya.');
        }

        return redirect()
            ->route('alumni.applications')
            ->with('success', 'Lamaran berhasil dikirim! Anda dapat memantau status lamaran di halaman ini.');
    }

    public function myApplications(Request $request): View|JsonResponse
    {
        $applications = JobApplication::with(['jobVacancy.school'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->simplePaginate(10)
            ->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('alumni.jobs._application_items', compact('applications'))->render(),
                'next_url' => $applications->nextPageUrl(),
            ]);
        }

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
            $this->documentStorage->delete($application->cv_url);
            $payload['cv_url'] = $this->documentStorage->store($request->file('cv'), 'job_applications/cv');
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

        $this->documentStorage->delete($application->cv_url);
        $application->delete();

        return back()->with('success', 'Lamaran kerja berhasil dibatalkan.');
    }
}
