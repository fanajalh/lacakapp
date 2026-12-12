<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $roleFilter = (string) $request->query('role', '');
        $schoolFilter = (string) $request->query('school_id', '');
        $perPage = $this->resolveBatchPerPage($request);

        $baseQuery = User::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('school_id', $user->school_id)->where('role', 'alumni'))
            ->when($search !== '', function ($q) use ($escapedSearch) {
                $q->where(function ($sub) use ($escapedSearch) {
                    $sub->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('email', 'like', "%{$escapedSearch}%")
                        ->orWhere('nisn', 'like', "%{$escapedSearch}%");
                });
            });

        $roleCountsRaw = (clone $baseQuery)
            ->when($user->isSuperAdmin() && $schoolFilter === 'pusat', fn ($q) => $q->whereNull('school_id'))
            ->when($user->isSuperAdmin() && is_numeric($schoolFilter), fn ($q) => $q->where('school_id', (int) $schoolFilter))
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $roleCounts = [
            '' => (int) $roleCountsRaw->sum(),
            'super_admin' => (int) ($roleCountsRaw['super_admin'] ?? 0),
            'admin_bkk' => (int) ($roleCountsRaw['admin_bkk'] ?? 0),
            'alumni' => (int) ($roleCountsRaw['alumni'] ?? 0),
        ];

        $users = $this->paginateOrFetchAll(
            (clone $baseQuery)
                ->with('school')
                ->when($user->isSuperAdmin() && $roleFilter !== '', fn ($q) => $q->where('role', $roleFilter))
                ->when($user->isSuperAdmin() && $schoolFilter === 'pusat', fn ($q) => $q->whereNull('school_id'))
                ->when($user->isSuperAdmin() && is_numeric($schoolFilter), fn ($q) => $q->where('school_id', (int) $schoolFilter))
                ->orderByRaw('CASE WHEN school_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('school_id')
                ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin_bkk' THEN 2 ELSE 3 END")
                ->orderBy('name'),
            $perPage
        );

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('admin.users._rows', compact('users', 'schools'))->render(),
                'next_url' => $this->nextBatchPageUrl($users),
            ]);
        }
        $schoolGroups = collect();

        if ($user->isSuperAdmin()) {
            $schoolGroups = collect($this->dashboardCache->rememberAdminUserGroups(function () use ($schools): array {
                $groupedRaw = User::query()
                    ->selectRaw("school_id, COUNT(*) as total, SUM(CASE WHEN role = 'admin_bkk' THEN 1 ELSE 0 END) as admin_count, SUM(CASE WHEN role = 'alumni' THEN 1 ELSE 0 END) as alumni_count, SUM(CASE WHEN role = 'super_admin' THEN 1 ELSE 0 END) as super_count")
                    ->groupBy('school_id')
                    ->get();

                $schoolMap = $schools->keyBy('id');

                return $groupedRaw->map(function ($row) use ($schoolMap): array {
                    $school = $row->school_id !== null ? $schoolMap->get((int) $row->school_id) : null;

                    return [
                        'key' => $row->school_id !== null ? (string) $row->school_id : 'pusat',
                        'code' => $school?->code ?? 'PUSAT',
                        'name' => $school?->name ?? 'Pusat (Super Admin)',
                        'total' => (int) $row->total,
                        'super_count' => (int) $row->super_count,
                        'admin_count' => (int) $row->admin_count,
                        'alumni_count' => (int) $row->alumni_count,
                    ];
                })->sortBy(fn (array $g): string => ($g['key'] === 'pusat' ? '0_' : '1_').$g['name'])->values()->all();
            }));
        }

        return view('admin.users.index', compact(
            'users',
            'schools',
            'schoolGroups',
            'roleCounts',
            'search',
            'roleFilter',
            'schoolFilter',
            'perPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $allowedRoles = $actor->isSuperAdmin() ? ['super_admin', 'admin_bkk', 'alumni'] : ['alumni'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nisn' => ['nullable', 'string', 'digits:10', 'unique:users,nisn'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', $allowedRoles)],
            'school_id' => ['nullable', 'exists:schools,id'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        $schoolId = match (true) {
            $data['role'] === 'super_admin' => null,
            $actor->isSuperAdmin() => ($data['school_id'] ?? null) ?: null,
            default => $actor->school_id,
        };

        if ($data['role'] !== 'super_admin' && ! $schoolId) {
            return back()->with('error', 'Sekolah wajib dipilih untuk Admin BKK atau Alumni.');
        }

        User::create([
            'name' => $data['name'],
            'nisn' => ($data['nisn'] ?? null) ?: null,
            'email' => $data['email'],
            'role' => $data['role'],
            'school_id' => $schoolId,
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);

        return back()->with('success', 'Pengguna baru berhasil dibuat dan langsung aktif.');
    }

    public function update(Request $request, User $managedUser): RedirectResponse
    {
        $actor = $request->user();

        if (! $actor->isSuperAdmin() && ($managedUser->school_id !== $actor->school_id || $managedUser->role !== 'alumni')) {
            abort(403);
        }

        $allowedRoles = $actor->isSuperAdmin() ? ['super_admin', 'admin_bkk', 'alumni'] : ['alumni'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nisn' => ['nullable', 'string', 'digits:10', Rule::unique('users', 'nisn')->ignore($managedUser->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($managedUser->id)],
            'role' => ['required', 'in:'.implode(',', $allowedRoles)],
            'school_id' => ['nullable', 'exists:schools,id'],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
        ]);

        if ($managedUser->id === $actor->id && $data['role'] !== $actor->role) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $schoolId = match (true) {
            $data['role'] === 'super_admin' => null,
            $actor->isSuperAdmin() => ($data['school_id'] ?? null) ?: null,
            default => $actor->school_id,
        };

        if ($data['role'] !== 'super_admin' && ! $schoolId) {
            return back()->with('error', 'Sekolah wajib dipilih untuk Admin BKK atau Alumni.');
        }

        $payload = [
            'name' => $data['name'],
            'nisn' => ($data['nisn'] ?? null) ?: null,
            'email' => $data['email'],
            'role' => $data['role'],
            'school_id' => $schoolId,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
            $managedUser->forceFill(['remember_token' => Str::random(60)]);
        }

        $managedUser->update($payload);

        if (! empty($data['password']) && config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                ->where('user_id', $managedUser->id)
                ->delete();
        }

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $managedUser): RedirectResponse
    {
        $actor = $request->user();

        if ($managedUser->id === $actor->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if (! $actor->isSuperAdmin() && ($managedUser->school_id !== $actor->school_id || $managedUser->role !== 'alumni')) {
            abort(403);
        }

        $managedUser->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
