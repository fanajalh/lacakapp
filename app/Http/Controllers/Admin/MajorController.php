<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterMajor;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MajorController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();
        $schoolId = $user->isSuperAdmin() ? (int) $request->query('school_id', 0) : 0;
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');

        $majors = MasterMajor::with('school')
            ->withCount('alumniProfiles')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('school_id', $user->school_id))
            ->when($user->isSuperAdmin() && $schoolId > 0, fn ($q) => $q->where('school_id', $schoolId))
            ->when($search !== '', function ($q) use ($escapedSearch) {
                $q->where(function ($sub) use ($escapedSearch) {
                    $sub->where('code', 'like', "%{$escapedSearch}%")
                        ->orWhere('name', 'like', "%{$escapedSearch}%");
                });
            })
            ->orderBy('school_id')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $schoolBreakdown = collect();
        if ($user->isSuperAdmin()) {
            $schoolMap = $schools->keyBy('id');
            $schoolBreakdown = MasterMajor::query()
                ->selectRaw('school_id, COUNT(*) as total')
                ->groupBy('school_id')
                ->get()
                ->map(function ($row) use ($schoolMap): array {
                    $school = $schoolMap->get((int) $row->school_id);

                    return [
                        'school_id' => (int) $row->school_id,
                        'code' => $school?->code ?? 'SMK',
                        'name' => $school?->name ?? 'Sekolah',
                        'total' => (int) $row->total,
                    ];
                })
                ->sortBy('name')
                ->values();
        }

        return view('admin.majors.index', compact('majors', 'schools', 'schoolBreakdown', 'schoolId', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $schoolId = $user->isSuperAdmin() ? (int) $request->input('school_id') : $user->school_id;

        $data = $request->validate([
            'school_id' => $user->isSuperAdmin() ? ['required', 'exists:schools,id'] : ['nullable'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('master_majors', 'code')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'name' => ['required', 'string', 'max:255'],
        ]);

        MasterMajor::create([
            'school_id' => $schoolId,
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
        ]);

        return back()->with('success', 'Master jurusan berhasil ditambahkan.');
    }

    public function update(Request $request, MasterMajor $major): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $major->school_id !== $user->school_id) {
            abort(403);
        }

        $schoolId = $user->isSuperAdmin() ? (int) $request->input('school_id', $major->school_id) : $user->school_id;

        $data = $request->validate([
            'school_id' => $user->isSuperAdmin() ? ['required', 'exists:schools,id'] : ['nullable'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('master_majors', 'code')
                    ->where(fn ($q) => $q->where('school_id', $schoolId))
                    ->ignore($major->id),
            ],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $major->update([
            'school_id' => $schoolId,
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
        ]);

        return back()->with('success', 'Master jurusan berhasil diperbarui.');
    }

    public function destroy(Request $request, MasterMajor $major): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $major->school_id !== $user->school_id) {
            abort(403);
        }

        $major->delete();

        return back()->with('success', 'Jurusan berhasil dihapus.');
    }
}
