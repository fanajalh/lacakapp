<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Services\DashboardCacheService;
use App\Services\PrivateDocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        protected DashboardCacheService $dashboardCache,
        protected PrivateDocumentStorage $documentStorage,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user()->load(['school', 'alumniProfile.experiences', 'alumniProfile.major']);
        $profile = $user->alumniProfile;
        $majors = $this->dashboardCache->getMajorsForSchool($user->school_id !== null ? (int) $user->school_id : null);

        return view('alumni.profile', compact('user', 'profile', 'majors'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nisn' => ['nullable', 'string', 'digits:10', Rule::unique('users', 'nisn')->ignore($user->id)],
            'major_id' => [
                'required',
                'integer',
                Rule::exists('master_majors', 'id')->where(fn ($q) => $q->where('school_id', $user->school_id)),
            ],
            'graduation_year' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'phone_number' => ['required', 'string', 'min:10', 'max:15', 'regex:/^[0-9+\-\s()]{10,15}$/'],
            'about_me' => ['nullable', 'string', 'max:1000'],
            'skills_text' => ['nullable', 'string', 'max:500'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'resume' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $skills = collect(explode(',', (string) ($data['skills_text'] ?? '')))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $existing = $user->alumniProfile;

        DB::transaction(function () use ($user, $data, $skills, $existing, $request) {
            $user->update([
                'name' => $data['name'],
                'nisn' => ($data['nisn'] ?? null) ?: null,
            ]);

            $profileData = [
                'school_id' => $user->school_id,
                'major_id' => $data['major_id'],
                'graduation_year' => $data['graduation_year'],
                'phone_number' => $data['phone_number'],
                'about_me' => $data['about_me'] ?? null,
                'skills' => $skills,
                'linkedin_url' => $data['linkedin_url'] ?? null,
                'portfolio_url' => $data['portfolio_url'] ?? null,
            ];

            if ($request->hasFile('avatar')) {
                if ($existing?->avatar_url) {
                    Storage::disk('public')->delete($existing->avatar_url);
                }
                $profileData['avatar_url'] = $request->file('avatar')->store('alumni_avatars', 'public');
            }

            if ($request->hasFile('resume')) {
                $this->documentStorage->delete($existing?->resume_url);
                $profileData['resume_url'] = $this->documentStorage->store($request->file('resume'), 'alumni_resumes');
            }

            AlumniProfile::updateOrCreate(['user_id' => $user->id], $profileData);
        });

        $user->unsetRelation('alumniProfile');

        return back()->with('success', 'Profil alumni berhasil disimpan.');
    }

    public function storeExperience(Request $request): RedirectResponse
    {
        $profile = $request->user()->alumniProfile;

        if (! $profile) {
            return back()->with('error', 'Silakan lengkapi profil utama terlebih dahulu sebelum menambah pengalaman.');
        }

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date'],
            'is_current' => ['nullable', 'boolean'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
                Rule::prohibitedIf(fn () => $request->boolean('is_current')),
            ],
        ], [
            'end_date.prohibited' => 'Tanggal selesai dikosongkan jika pekerjaan/organisasi masih berlangsung.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $profile->experiences()->create([
            'company_name' => $data['company_name'],
            'position' => $data['position'],
            'description' => $data['description'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $request->boolean('is_current') ? null : ($data['end_date'] ?? null),
            'is_current' => $request->boolean('is_current'),
        ]);

        return back()->with('success', 'Pengalaman berhasil ditambahkan.');
    }

    public function updateExperience(Request $request, int $id): RedirectResponse
    {
        $profile = $request->user()->alumniProfile;

        if (! $profile) {
            return back()->with('error', 'Profil alumni tidak ditemukan.');
        }

        $experience = $profile->experiences()->findOrFail($id);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date'],
            'is_current' => ['nullable', 'boolean'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
                Rule::prohibitedIf(fn () => $request->boolean('is_current')),
            ],
        ], [
            'end_date.prohibited' => 'Tanggal selesai dikosongkan jika pekerjaan/organisasi masih berlangsung.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $experience->update([
            'company_name' => $data['company_name'],
            'position' => $data['position'],
            'description' => $data['description'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $request->boolean('is_current') ? null : ($data['end_date'] ?? null),
            'is_current' => $request->boolean('is_current'),
        ]);

        return back()->with('success', 'Pengalaman berhasil diperbarui.');
    }

    public function destroyExperience(Request $request, int $id): RedirectResponse
    {
        $profile = $request->user()->alumniProfile;

        if (! $profile) {
            return back()->with('error', 'Profil alumni tidak ditemukan.');
        }

        $experience = $profile->experiences()->findOrFail($id);
        $experience->delete();

        return back()->with('success', 'Pengalaman berhasil dihapus.');
    }
}
