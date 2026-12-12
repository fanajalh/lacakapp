<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\TracerSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TracerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['school', 'alumniProfile.major', 'alumniProfile.tracerSubmission.work', 'alumniProfile.tracerSubmission.study', 'alumniProfile.tracerSubmission.entrepreneur']);
        $profile = $user->alumniProfile;
        $submission = $profile?->tracerSubmission;

        return view('alumni.tracer', compact('user', 'profile', 'submission'));
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $request->user()->alumniProfile()->first();

        if (! $profile) {
            return redirect()
                ->route('alumni.profile.edit')
                ->with('error', 'Silakan lengkapi profil alumni Anda terlebih dahulu sebelum mengisi Tracer Study.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:bekerja,kuliah,wirausaha,belum_bekerja'],
            'notes' => ['nullable', 'string', 'max:1000'],

            // Bekerja
            'location_scale' => ['exclude_unless:status,bekerja', 'required', 'in:dalam_kota,luar_kota'],
            'location_country' => ['exclude_unless:status,bekerja', 'required', 'in:dalam_negeri,luar_negeri'],
            'field_of_work' => ['exclude_unless:status,bekerja', 'required', 'string', 'max:255'],
            'salary_range' => ['exclude_unless:status,bekerja', 'required', 'in:<_umr,umr_-_5_juta,5_-_10_juta,>_10_juta'],
            'company_name' => ['exclude_unless:status,bekerja', 'required', 'string', 'max:255'],
            'position' => ['exclude_unless:status,bekerja', 'required', 'string', 'max:255'],
            'start_date' => ['exclude_unless:status,bekerja', 'required', 'date'],

            // Kuliah
            'university_name' => ['exclude_unless:status,kuliah', 'required', 'string', 'max:255'],
            'study_program' => ['exclude_unless:status,kuliah', 'nullable', 'string', 'max:255'],
            'enrollment_date' => ['exclude_unless:status,kuliah', 'required', 'date'],

            // Linearitas (bekerja / kuliah)
            'is_linear' => [
                'exclude_unless:status,bekerja,kuliah',
                'required',
                'boolean',
            ],

            // Wirausaha
            'ownership_type' => ['exclude_unless:status,wirausaha', 'required', 'in:sendiri,orang_tua'],
            'employee_count' => ['exclude_unless:status,wirausaha', 'required', 'integer', 'min:0'],
            'monthly_omset_range' => ['exclude_unless:status,wirausaha', 'required', 'in:<_5_juta,5_-_15_juta,>_15_juta'],
            'business_type' => ['exclude_unless:status,wirausaha', 'required', 'string', 'max:255'],
        ]);

        $schoolId = $profile->school_id ?? $request->user()->school_id;

        DB::transaction(function () use ($profile, $data, $schoolId) {
            $submission = TracerSubmission::updateOrCreate(
                ['alumni_profile_id' => $profile->id],
                [
                    'school_id' => $schoolId,
                    'status' => $data['status'],
                    'notes' => $data['status'] === 'belum_bekerja' ? ($data['notes'] ?? null) : null,
                    'submitted_at' => now(),
                ]
            );

            $submission->work()->delete();
            $submission->study()->delete();
            $submission->entrepreneur()->delete();

            if ($data['status'] === 'bekerja') {
                $submission->work()->create([
                    'location_scale' => $data['location_scale'],
                    'location_country' => $data['location_country'],
                    'field_of_work' => $data['field_of_work'],
                    'salary_range' => $data['salary_range'],
                    'company_name' => $data['company_name'],
                    'position' => $data['position'],
                    'start_date' => $data['start_date'],
                    'is_linear' => (bool) $data['is_linear'],
                ]);
            } elseif ($data['status'] === 'kuliah') {
                $submission->study()->create([
                    'university_name' => $data['university_name'],
                    'study_program' => $data['study_program'] ?? null,
                    'enrollment_date' => $data['enrollment_date'],
                    'is_linear' => (bool) $data['is_linear'],
                ]);
            } elseif ($data['status'] === 'wirausaha') {
                $submission->entrepreneur()->create([
                    'ownership_type' => $data['ownership_type'],
                    'employee_count' => (int) $data['employee_count'],
                    'monthly_omset_range' => $data['monthly_omset_range'],
                    'business_type' => $data['business_type'],
                ]);
            }
        });

        return back()->with('success', 'Data Tracer Study Anda berhasil disimpan! Terima kasih atas partisipasinya.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $profile = $request->user()->alumniProfile()->first();

        if (! $profile || ! $profile->tracerSubmission) {
            return back()->with('error', 'Data Tracer Study tidak ditemukan.');
        }

        $profile->tracerSubmission->delete();

        return back()->with('success', 'Data Tracer Study Anda telah dihapus. Anda dapat mengisi ulang kapan saja.');
    }
}
