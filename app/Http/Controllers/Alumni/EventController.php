<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventParticipant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $type = $request->query('type', '');

        $events = Event::with('school')
            ->visibleTo($user)
            ->active()
            ->withCount('participants')
            ->withExists(['participants as is_registered' => fn ($q) => $q->where('user_id', $user->id)])
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$escapedSearch}%"))
            ->when($type !== '', fn ($q) => $q->where('event_type', $type))
            ->orderBy('start_date')
            ->simplePaginate(9)
            ->withQueryString();

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('alumni.events._items', compact('events'))->render(),
                'next_url' => $events->nextPageUrl(),
            ]);
        }

        return view('alumni.events.index', compact('events', 'search', 'type'));
    }

    public function show(Request $request, string $slug): View
    {
        $user = $request->user();

        $event = Event::with('school')
            ->withCount('participants')
            ->visibleTo($user)
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $participant = EventParticipant::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        return view('alumni.events.show', compact('event', 'participant'));
    }

    public function register(Request $request, string $slug): RedirectResponse
    {
        $user = $request->user();

        if (! $user->alumniProfile()->exists()) {
            return redirect()
                ->route('alumni.profile.edit')
                ->with('error', 'Silakan lengkapi profil alumni Anda terlebih dahulu sebelum mendaftar kegiatan.');
        }

        $event = Event::visibleTo($user)->active()->where('slug', $slug)->firstOrFail();

        $exists = EventParticipant::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($exists) {
            return back()->with('error', 'Anda sudah terdaftar pada kegiatan ini.');
        }

        try {
            EventParticipant::create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'school_id' => $user->school_id,
                'status' => 'registered',
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', 'Anda sudah terdaftar pada kegiatan ini.');
        }

        return redirect()
            ->route('alumni.events.mine')
            ->with('success', 'Berhasil mendaftar kegiatan "'.$event->title.'"!');
    }

    public function myEvents(Request $request): View
    {
        $participants = EventParticipant::with(['event.school'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('alumni.events.mine', compact('participants'));
    }

    public function ticket(Request $request, string $ticketCode): View
    {
        $participant = EventParticipant::with([
            'event.school',
            'user.school',
            'user.alumniProfile.major',
        ])
            ->where('user_id', $request->user()->id)
            ->where('ticket_code', $ticketCode)
            ->firstOrFail();

        return view('alumni.events.ticket', compact('participant'));
    }

    public function cancelRegistration(Request $request, int $id): RedirectResponse
    {
        $participant = EventParticipant::where('user_id', $request->user()->id)->findOrFail($id);

        if ($participant->status !== 'registered') {
            return back()->with('error', 'Pendaftaran yang sudah hadir atau dibatalkan tidak dapat dihapus.');
        }

        $participant->delete();

        return back()->with('success', 'Pendaftaran kegiatan berhasil dibatalkan.');
    }
}
