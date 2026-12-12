<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Services\DashboardCacheService;
use App\Services\PrivateDocumentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlumniController extends Controller
{
    public function __construct(
        protected DashboardCacheService $dashboardCache,
        protected PrivateDocumentStorage $documentStorage,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $schoolId = $user->isSuperAdmin() ? (int) $request->query('school_id', 0) : 0;
        $majorId = (int) $request->query('major_id', 0);
        $tracerStatus = (string) $request->query('tracer_status', '');
        $perPage = $this->resolveBatchPerPage($request);

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();
        $majors = $this->dashboardCache->getMajorsForSchool($user->isSuperAdmin() ? ($schoolId > 0 ? $schoolId : null) : (int) $user->school_id);

        $profiles = $this->paginateOrFetchAll(
            AlumniProfile::with(['user.school', 'major', 'tracerSubmission'])
                ->forUserSchool($user)
                ->when($user->isSuperAdmin() && $schoolId > 0, fn ($q) => $q->where('school_id', $schoolId))
                ->when($majorId > 0, fn ($q) => $q->where('major_id', $majorId))
                ->when($tracerStatus === 'none', fn ($q) => $q->whereDoesntHave('tracerSubmission'))
                ->when($tracerStatus !== '' && $tracerStatus !== 'none', fn ($q) => $q->whereHas('tracerSubmission', fn ($tq) => $tq->where('status', $tracerStatus)))
                ->when($search !== '', function ($q) use ($escapedSearch) {
                    $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('nisn', 'like', "%{$escapedSearch}%")
                        ->orWhere('email', 'like', "%{$escapedSearch}%"));
                })
                ->latest(),
            $perPage
        );

        $allMajors = $user->isSuperAdmin() && $schoolId > 0
            ? $this->dashboardCache->getMajorsForSchool(null)
            : $majors;

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('admin.alumni._rows', compact('profiles', 'allMajors'))->render(),
                'next_url' => $this->nextBatchPageUrl($profiles),
            ]);
        }

        $schoolBreakdown = collect();
        if ($user->isSuperAdmin()) {
            $schoolBreakdown = collect($this->dashboardCache->rememberAdminAlumniBreakdown(function () use ($schools): array {
                $schoolMap = $schools->keyBy('id');

                return AlumniProfile::query()
                    ->selectRaw('school_id, COUNT(*) as total')
                    ->groupBy('school_id')
                    ->get()
                    ->map(function ($row) use ($schoolMap): array {
                        $school = $row->school_id !== null ? $schoolMap->get((int) $row->school_id) : null;

                        return [
                            'school_id' => $row->school_id !== null ? (int) $row->school_id : 0,
                            'code' => $school?->code ?? 'SMK',
                            'name' => $school?->name ?? 'Sekolah',
                            'total' => (int) $row->total,
                        ];
                    })
                    ->sortByDesc('total')
                    ->values()
                    ->all();
            }));
        }

        return view('admin.alumni.index', compact(
            'profiles',
            'search',
            'majors',
            'allMajors',
            'schools',
            'schoolBreakdown',
            'schoolId',
            'majorId',
            'tracerStatus',
            'perPage'
        ));
    }

    public function update(Request $request, AlumniProfile $profile): RedirectResponse
    {
        $actor = $request->user();
        $schoolId = $profile->school_id;

        if (! $actor->isSuperAdmin() && $schoolId !== $actor->school_id) {
            abort(403);
        }

        $data = $request->validate([
            'major_id' => [
                'required',
                'integer',
                Rule::exists('master_majors', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'graduation_year' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'phone_number' => ['required', 'string', 'min:10', 'max:15', 'regex:/^[0-9+\-\s()]{10,15}$/'],
            'about_me' => ['nullable', 'string', 'max:1000'],
        ]);

        $profile->update($data);

        return back()->with('success', 'Data profil alumni berhasil diperbarui.');
    }

    public function destroy(Request $request, AlumniProfile $profile): RedirectResponse
    {
        $actor = $request->user();

        if (! $actor->isSuperAdmin() && $profile->school_id !== $actor->school_id) {
            abort(403);
        }

        if ($profile->avatar_url) {
            Storage::disk('public')->delete($profile->avatar_url);
        }
        $this->documentStorage->delete($profile->resume_url);

        $profile->delete();

        return back()->with('success', 'Profil alumni berhasil dihapus.');
    }
}
