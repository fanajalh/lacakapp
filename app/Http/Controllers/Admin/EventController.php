<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $events = Event::with('school')
            ->withCount('participants')
            ->visibleTo($user)
            ->orderByDesc('start_date')
            ->paginate(12);

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        return view('admin.events.index', compact('events', 'schools'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'event_type' => ['required', 'in:webinar,bootcamp,training,job_fair,other'],
            'location_type' => ['required', 'in:online,offline,hybrid'],
            'location_details' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ]);

        $bannerUrl = $request->hasFile('banner')
            ? $request->file('banner')->store('event_banners', 'public')
            : null;

        Event::create([
            'school_id' => $user->isSuperAdmin() ? (($data['school_id'] ?? null) ?: null) : $user->school_id,
            'created_by' => $user->id,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(5)),
            'description' => $data['description'],
            'event_type' => $data['event_type'],
            'location_type' => $data['location_type'],
            'location_details' => $data['location_details'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] ?? null) ?: null,
            'banner_url' => $bannerUrl,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Kegiatan BKK berhasil ditambahkan.');
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeOwner($request, $event);
        $user = $request->user();

        $data = $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'event_type' => ['required', 'in:webinar,bootcamp,training,job_fair,other'],
            'location_type' => ['required', 'in:online,offline,hybrid'],
            'location_details' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ]);

        $bannerUrl = $event->banner_url;
        if ($request->hasFile('banner')) {
            if ($bannerUrl) {
                Storage::disk('public')->delete($bannerUrl);
            }
            $bannerUrl = $request->file('banner')->store('event_banners', 'public');
        }

        $event->update([
            'school_id' => $user->isSuperAdmin() ? (($data['school_id'] ?? null) ?: null) : $user->school_id,
            'title' => $data['title'],
            'description' => $data['description'],
            'event_type' => $data['event_type'],
            'location_type' => $data['location_type'],
            'location_details' => $data['location_details'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] ?? null) ?: null,
            'banner_url' => $bannerUrl,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Kegiatan BKK berhasil diperbarui.');
    }

    public function toggle(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeOwner($request, $event);
        $event->update(['is_active' => ! $event->is_active]);

        return back()->with('success', 'Status kegiatan diperbarui.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeOwner($request, $event);

        if ($event->banner_url) {
            Storage::disk('public')->delete($event->banner_url);
        }

        $event->delete();

        return back()->with('success', 'Kegiatan berhasil dihapus.');
    }

    protected function authorizeOwner(Request $request, Event $event): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $event->school_id !== $user->school_id) {
            abort(403, 'Anda tidak dapat mengubah kegiatan milik sekolah lain atau BKK Pusat.');
        }
    }
}
