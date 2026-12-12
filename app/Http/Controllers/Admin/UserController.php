<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $roleFilter = $request->query('role', '');

        $users = User::with('school')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('school_id', $user->school_id)->where('role', 'alumni'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            })
            ->when($user->isSuperAdmin() && $roleFilter !== '', fn ($q) => $q->where('role', $roleFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        return view('admin.users.index', compact('users', 'schools', 'search', 'roleFilter'));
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
            'password' => ['required', 'string', 'min:8'],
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
            'password' => ['nullable', 'string', 'min:8'],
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
        }

        $managedUser->update($payload);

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
