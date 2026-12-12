<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Services\DashboardCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventParticipantController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $eventId = (int) $request->query('event_id', 0);
        $schoolId = $user->isSuperAdmin() ? (int) $request->query('school_id', 0) : 0;
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $perPage = $this->resolveBatchPerPage($request);

        $events = Event::visibleTo($user)
            ->orderByDesc('start_date')
            ->get(['id', 'school_id', 'title', 'start_date', 'event_type']);

        $selectedEvent = $eventId > 0 ? $events->firstWhere('id', $eventId) : null;
        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        $eventScopedQuery = EventParticipant::query()
            ->forUserSchool($user)
            ->when($eventId > 0, fn ($q) => $q->where('event_id', $eventId));

        $schoolBreakdown = collect();
        if ($user->isSuperAdmin()) {
            $schoolMap = $schools->keyBy('id');
            $schoolBreakdown = (clone $eventScopedQuery)
                ->selectRaw("school_id, COUNT(*) as total, SUM(CASE WHEN status = 'attended' THEN 1 ELSE 0 END) as attended_count, SUM(CASE WHEN status = 'registered' THEN 1 ELSE 0 END) as registered_count")
                ->groupBy('school_id')
                ->get()
                ->map(function ($row) use ($schoolMap): array {
                    $school = $row->school_id !== null ? $schoolMap->get((int) $row->school_id) : null;

                    return [
                        'school_id' => $row->school_id !== null ? (int) $row->school_id : 0,
                        'code' => $school?->code ?? 'UMUM',
                        'name' => $school?->name ?? 'Sekolah Tidak Tercatat',
                        'total' => (int) $row->total,
                        'attended' => (int) $row->attended_count,
                        'registered' => (int) $row->registered_count,
                    ];
                })
                ->sortByDesc('total')
                ->values();
        }

        $baseQuery = (clone $eventScopedQuery)
            ->when($user->isSuperAdmin() && $schoolId > 0, fn ($q) => $q->where('school_id', $schoolId));

        $countsRaw = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            '' => (int) $countsRaw->sum(),
            'registered' => (int) ($countsRaw['registered'] ?? 0),
            'attended' => (int) ($countsRaw['attended'] ?? 0),
            'cancelled' => (int) ($countsRaw['cancelled'] ?? 0),
        ];

        $participants = $this->paginateOrFetchAll(
            (clone $baseQuery)
                ->with(['user.school', 'user.alumniProfile.major', 'event'])
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($q) use ($escapedSearch) {
                    $q->where(function ($sub) use ($escapedSearch) {
                        $sub->where('ticket_code', 'like', "%{$escapedSearch}%")
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$escapedSearch}%")
                                ->orWhere('nisn', 'like', "%{$escapedSearch}%")
                                ->orWhere('email', 'like', "%{$escapedSearch}%"));
                    });
                })
                ->latest(),
            $perPage
        );

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('admin.participants._rows', compact('participants'))->render(),
                'next_url' => $this->nextBatchPageUrl($participants),
                'ids' => $participants->pluck('id')->values()->all(),
            ]);
        }

        return view('admin.participants.index', compact(
            'participants',
            'events',
            'selectedEvent',
            'schools',
            'schoolBreakdown',
            'eventId',
            'schoolId',
            'status',
            'search',
            'perPage',
            'statusCounts'
        ));
    }

    public function updateStatus(Request $request, EventParticipant $participant): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $participant->school_id !== $user->school_id) {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:registered,attended,cancelled'],
        ]);

        $participant->update($data);

        return back()->with('success', 'Status kehadiran peserta berhasil diperbarui.');
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'participant_ids' => ['required', 'array', 'min:1', 'max:500'],
            'participant_ids.*' => ['integer'],
            'status' => ['required', 'in:registered,attended,cancelled'],
        ], [
            'participant_ids.required' => 'Pilih minimal satu peserta terlebih dahulu.',
        ]);

        $targetQuery = EventParticipant::whereIn('id', $data['participant_ids']);

        if (! $user->isSuperAdmin()) {
            $hasForeign = (clone $targetQuery)
                ->where(fn ($q) => $q->whereNull('school_id')->orWhere('school_id', '!=', $user->school_id))
                ->exists();
            if ($hasForeign) {
                abort(403);
            }
        }

        $schoolIds = (clone $targetQuery)->distinct()->pluck('school_id')->filter()->values();
        $now = now();

        $updatedCount = DB::transaction(function () use ($targetQuery, $data, $now): int {
            if ($data['status'] === 'attended') {
                (clone $targetQuery)
                    ->whereNull('checked_in_at')
                    ->update(['checked_in_at' => $now, 'updated_at' => $now]);

                return $targetQuery->update([
                    'status' => 'attended',
                    'updated_at' => $now,
                ]);
            }

            return $targetQuery->update([
                'status' => $data['status'],
                'checked_in_at' => null,
                'updated_at' => $now,
            ]);
        });

        if ($updatedCount === 0) {
            return back()->with('error', 'Data peserta tidak ditemukan.');
        }

        if ($schoolIds->isEmpty()) {
            $this->dashboardCache->invalidateGlobal();
        } else {
            foreach ($schoolIds as $sid) {
                $this->dashboardCache->invalidateSchool((int) $sid);
            }
        }

        $label = EventParticipant::statusLabels()[$data['status']] ?? $data['status'];

        return back()->with('success', $updatedCount.' peserta berhasil diperbarui menjadi "'.$label.'".');
    }

    public function scanForm(Request $request): View
    {
        $user = $request->user();
        $selectedEventId = (int) $request->query('event_id', 0);

        $events = Event::visibleTo($user)
            ->orderByDesc('start_date')
            ->get(['id', 'school_id', 'title', 'start_date', 'event_type']);

        $recentCheckins = EventParticipant::with(['user.school', 'user.alumniProfile.major', 'event'])
            ->forUserSchool($user)
            ->where('status', 'attended')
            ->when($selectedEventId > 0, fn ($q) => $q->where('event_id', $selectedEventId))
            ->orderByDesc('checked_in_at')
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get();

        return view('admin.participants.scan', compact('events', 'selectedEventId', 'recentCheckins'));
    }

    public function scanCheckIn(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'ticket_code' => ['required', 'string', 'max:100'],
            'event_id' => ['nullable', 'integer'],
        ]);

        $rawCode = strtoupper(trim($data['ticket_code']));
        if (preg_match('/LCK-[A-Z0-9]+/', $rawCode, $matches)) {
            $rawCode = $matches[0];
        }

        $participant = EventParticipant::with(['user.school', 'user.alumniProfile.major', 'event'])
            ->where('ticket_code', $rawCode)
            ->first();

        if (! $participant) {
            return $this->scanResponse($request, 'error', 'Tiket dengan kode "'.$rawCode.'" tidak ditemukan.', 404);
        }

        if (! $user->isSuperAdmin() && $participant->school_id !== $user->school_id) {
            return $this->scanResponse($request, 'error', 'Akses ditolak: tiket ini milik alumni dari sekolah lain.', 403);
        }

        $filterEventId = (int) ($data['event_id'] ?? 0);
        if ($filterEventId > 0 && $participant->event_id !== $filterEventId) {
            return $this->scanResponse(
                $request,
                'error',
                'Tiket ini terdaftar untuk kegiatan lain ('.($participant->event?->title ?? '-').').',
                422
            );
        }

        if ($participant->status === 'cancelled') {
            return $this->scanResponse($request, 'error', 'Pendaftaran peserta ini sudah dibatalkan.', 422, $participant);
        }

        if ($participant->status === 'attended') {
            return $this->scanResponse(
                $request,
                'already_attended',
                'Peserta '.$participant->user?->name.' sudah absen sebelumnya pada '.($participant->checked_in_at?->format('d M Y, H:i') ?? '-').'.',
                200,
                $participant
            );
        }

        $participant->update([
            'status' => 'attended',
            'checked_in_at' => now(),
        ]);
        $participant->refresh();

        return $this->scanResponse(
            $request,
            'checked_in',
            'Absensi berhasil! '.$participant->user?->name.' tercatat HADIR.',
            200,
            $participant
        );
    }

    public function destroy(Request $request, EventParticipant $participant): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $participant->school_id !== $user->school_id) {
            abort(403);
        }

        $participant->delete();

        return back()->with('success', 'Peserta kegiatan berhasil dihapus.');
    }

    protected function scanResponse(
        Request $request,
        string $status,
        string $message,
        int $httpCode,
        ?EventParticipant $participant = null
    ): JsonResponse|RedirectResponse {
        $payload = [
            'status' => $status,
            'message' => $message,
            'participant' => $participant ? [
                'id' => $participant->id,
                'ticket_code' => $participant->ticket_code,
                'name' => $participant->user?->name,
                'school' => $participant->user?->school?->name ?? '-',
                'major' => $participant->user?->alumniProfile?->major?->name ?? '-',
                'event_title' => $participant->event?->title ?? '-',
                'checked_in_at' => $participant->checked_in_at?->format('d M Y, H:i:s'),
                'status_label' => $participant->statusLabel(),
            ] : null,
        ];

        if ($request->expectsJson()) {
            return response()->json($payload, $httpCode);
        }

        $flashType = $status === 'error' ? 'error' : 'success';

        return back()->with($flashType, $message);
    }
}
