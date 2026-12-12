<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $participants = EventParticipant::with(['user.school', 'event'])
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('school_id', $user->school_id)))
            ->latest()
            ->paginate(15);

        return view('admin.participants.index', compact('participants'));
    }

    public function updateStatus(Request $request, EventParticipant $participant): RedirectResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $participant->user?->school_id !== $user->school_id) {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:registered,attended,cancelled'],
        ]);

        $participant->update($data);

        return back()->with('success', 'Status kehadiran peserta berhasil diperbarui.');
    }

    public function destroy(Request $request, EventParticipant $participant): RedirectResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $participant->user?->school_id !== $user->school_id) {
            abort(403);
        }

        $participant->delete();

        return back()->with('success', 'Peserta kegiatan berhasil dihapus.');
    }
}
