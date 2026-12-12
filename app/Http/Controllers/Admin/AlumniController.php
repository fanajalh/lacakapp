<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Models\MasterMajor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlumniController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));

        $profiles = AlumniProfile::with(['user.school', 'major', 'tracerSubmission', 'experiences'])
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('school_id', $user->school_id)))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('nisn', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $majors = MasterMajor::with('school')
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->where('school_id', $user->school_id))
            ->orderBy('name')
            ->get();

        return view('admin.alumni.index', compact('profiles', 'search', 'majors'));
    }

    public function update(Request $request, AlumniProfile $profile): RedirectResponse
    {
        $actor = $request->user();
        $schoolId = $profile->user?->school_id;

        if (!$actor->isSuperAdmin() && $schoolId !== $actor->school_id) {
            abort(403);
        }

        $data = $request->validate([
            'major_id' => [
                'required',
                'integer',
                Rule::exists('master_majors', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'graduation_year' => ['required', 'integer', 'min:2000', 'max:' . (date('Y') + 1)],
            'phone_number' => ['required', 'string', 'min:10', 'max:15'],
            'about_me' => ['nullable', 'string', 'max:1000'],
        ]);

        $profile->update($data);

        return back()->with('success', 'Data profil alumni berhasil diperbarui.');
    }

    public function destroy(Request $request, AlumniProfile $profile): RedirectResponse
    {
        $actor = $request->user();

        if (!$actor->isSuperAdmin() && $profile->user?->school_id !== $actor->school_id) {
            abort(403);
        }

        if ($profile->avatar_url) {
            Storage::disk('public')->delete($profile->avatar_url);
        }
        if ($profile->resume_url) {
            Storage::disk('public')->delete($profile->resume_url);
        }

        $profile->delete();

        return back()->with('success', 'Profil alumni berhasil dihapus.');
    }
}
