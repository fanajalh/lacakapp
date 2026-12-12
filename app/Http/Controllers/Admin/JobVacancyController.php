<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobVacancy;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JobVacancyController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $jobs = JobVacancy::with('school')
            ->withCount('jobApplications')
            ->visibleTo($user)
            ->latest()
            ->paginate(12);

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        return view('admin.jobs.index', compact('jobs', 'schools'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'title' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'requirements' => ['required', 'string'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ]);

        $images = [];
        if ($request->hasFile('banner')) {
            $images[] = $request->file('banner')->store('job_vacancies', 'public');
        }

        JobVacancy::create([
            'school_id' => $user->isSuperAdmin() ? (($data['school_id'] ?? null) ?: null) : $user->school_id,
            'created_by' => $user->id,
            'title' => $data['title'],
            'company_name' => $data['company_name'],
            'location' => $data['location'] ?? null,
            'images' => $images ?: null,
            'description' => $data['description'],
            'requirements' => $data['requirements'],
            'expires_at' => ($data['expires_at'] ?? null) ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Lowongan kerja berhasil dipublikasikan.');
    }

    public function update(Request $request, JobVacancy $job): RedirectResponse
    {
        $this->authorizeOwner($request, $job);
        $user = $request->user();

        $data = $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'title' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'requirements' => ['required', 'string'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ]);

        $images = $job->images ?? [];
        if ($request->hasFile('banner')) {
            foreach ($images as $oldImg) {
                Storage::disk('public')->delete($oldImg);
            }
            $images = [$request->file('banner')->store('job_vacancies', 'public')];
        }

        $job->update([
            'school_id' => $user->isSuperAdmin() ? (($data['school_id'] ?? null) ?: null) : $user->school_id,
            'title' => $data['title'],
            'company_name' => $data['company_name'],
            'location' => $data['location'] ?? null,
            'images' => $images ?: null,
            'description' => $data['description'],
            'requirements' => $data['requirements'],
            'expires_at' => ($data['expires_at'] ?? null) ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Lowongan kerja berhasil diperbarui.');
    }

    public function toggle(Request $request, JobVacancy $job): RedirectResponse
    {
        $this->authorizeOwner($request, $job);
        $job->update(['is_active' => ! $job->is_active]);

        return back()->with('success', 'Status lowongan diperbarui.');
    }

    public function toggleHrdLink(Request $request, JobVacancy $job): RedirectResponse
    {
        $this->authorizeOwner($request, $job);

        if ($request->boolean('regenerate')) {
            $job->hrd_token = Str::random(40);
            $job->hrd_token_enabled = true;
            $job->save();

            return back()->with('success', 'Link review HRD baru berhasil dibuat & diaktifkan.');
        }

        $job->ensureHrdToken();
        $job->hrd_token_enabled = ! $job->hrd_token_enabled;
        $job->save();

        return back()->with('success', $job->hrd_token_enabled
            ? 'Link review HRD diaktifkan. Bagikan tautan ke HRD perusahaan.'
            : 'Link review HRD dinonaktifkan.');
    }

    public function destroy(Request $request, JobVacancy $job): RedirectResponse
    {
        $this->authorizeOwner($request, $job);

        foreach ($job->images ?? [] as $img) {
            Storage::disk('public')->delete($img);
        }

        $job->delete();

        return back()->with('success', 'Lowongan kerja berhasil dihapus.');
    }

    protected function authorizeOwner(Request $request, JobVacancy $job): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $job->school_id !== $user->school_id) {
            abort(403, 'Anda tidak dapat mengubah lowongan milik sekolah lain atau BKK Pusat.');
        }
    }
}
