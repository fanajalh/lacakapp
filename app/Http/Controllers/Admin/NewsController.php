<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $articles = News::with('school')
            ->withCount([
                'likes',
                'comments as root_comments_count' => fn ($q) => $q->whereNull('parent_id'),
            ])
            ->visibleTo($user)
            ->latest('published_at')
            ->latest()
            ->paginate(12);

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        return view('admin.news.index', compact('articles', 'schools'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:berita,pengumuman,tips_karier,prestasi'],
            'summary' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $thumbPath = $request->hasFile('thumbnail')
            ? $request->file('thumbnail')->store('news_thumbnails', 'public')
            : null;

        $isPublished = $request->boolean('is_published', true);

        News::create([
            'school_id' => $user->isSuperAdmin() ? (($data['school_id'] ?? null) ?: null) : $user->school_id,
            'created_by' => $user->id,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(5)),
            'category' => $data['category'],
            'summary' => $data['summary'],
            'content' => $data['content'],
            'thumbnail_url' => $thumbPath,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        return back()->with('success', 'Berita BKK berhasil disimpan.');
    }

    public function update(Request $request, News $news): RedirectResponse
    {
        $this->authorizeOwner($request, $news);
        $user = $request->user();

        $data = $request->validate([
            'school_id' => ['nullable', 'exists:schools,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:berita,pengumuman,tips_karier,prestasi'],
            'summary' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $thumbPath = $news->thumbnail_url;
        if ($request->hasFile('thumbnail')) {
            if ($thumbPath) {
                Storage::disk('public')->delete($thumbPath);
            }
            $thumbPath = $request->file('thumbnail')->store('news_thumbnails', 'public');
        }

        $isPublished = $request->boolean('is_published');

        $news->update([
            'school_id' => $user->isSuperAdmin() ? (($data['school_id'] ?? null) ?: null) : $user->school_id,
            'title' => $data['title'],
            'category' => $data['category'],
            'summary' => $data['summary'],
            'content' => $data['content'],
            'thumbnail_url' => $thumbPath,
            'is_published' => $isPublished,
            'published_at' => $isPublished && ! $news->published_at ? now() : $news->published_at,
        ]);

        return back()->with('success', 'Berita BKK berhasil diperbarui.');
    }

    public function toggle(Request $request, News $news): RedirectResponse
    {
        $this->authorizeOwner($request, $news);

        $next = ! $news->is_published;
        $news->update([
            'is_published' => $next,
            'published_at' => $next && ! $news->published_at ? now() : $news->published_at,
        ]);

        return back()->with('success', 'Status publikasi berita diperbarui.');
    }

    public function destroy(Request $request, News $news): RedirectResponse
    {
        $this->authorizeOwner($request, $news);

        if ($news->thumbnail_url) {
            Storage::disk('public')->delete($news->thumbnail_url);
        }

        $news->delete();

        return back()->with('success', 'Berita berhasil dihapus.');
    }

    protected function authorizeOwner(Request $request, News $news): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $news->school_id !== $user->school_id) {
            abort(403, 'Anda tidak dapat mengubah berita milik sekolah lain atau BKK Pusat.');
        }
    }
}
