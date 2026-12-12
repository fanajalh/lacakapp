<?php

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function applicationCv(Request $request, JobApplication $application): BinaryFileResponse
    {
        $user = $request->user();

        $allowed = $user->isSuperAdmin()
            || ($user->isAdminBkk() && $application->user?->school_id === $user->school_id)
            || ($application->user_id === $user->id);

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki akses ke berkas CV ini.');
        }

        $path = $application->cv_url;
        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas CV tidak ditemukan di server.');
        }

        $fullPath = Storage::disk('public')->path($path);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . basename($fullPath) . '"',
        ]);
    }

    public function alumniResume(Request $request, AlumniProfile $profile): BinaryFileResponse
    {
        $user = $request->user();

        $allowed = $user->isSuperAdmin()
            || ($user->isAdminBkk() && $profile->user?->school_id === $user->school_id)
            || ($profile->user_id === $user->id);

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki akses ke resume ini.');
        }

        $path = $profile->resume_url;
        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas resume tidak ditemukan di server.');
        }

        $fullPath = Storage::disk('public')->path($path);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . basename($fullPath) . '"',
        ]);
    }
}
