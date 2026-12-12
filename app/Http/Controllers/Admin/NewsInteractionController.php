<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NewsComment;
use App\Models\NewsLike;
use App\Services\DashboardCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsInteractionController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $schoolFilter = $user->isSuperAdmin() ? (string) $request->query('school_id', '') : '';
        $newsId = (int) $request->query('news_id', 0);
        $replyStatus = (string) $request->query('reply_status', '');
        $search = trim((string) $request->query('search', ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $perPage = $this->resolveBatchPerPage($request);

        $applyNewsScope = function (Builder $query) use ($user, $schoolFilter): void {
            $query->manageableBy($user);

            if ($user->isSuperAdmin()) {
                if ($schoolFilter === 'pusat') {
                    $query->whereNull('school_id');
                } elseif (is_numeric($schoolFilter) && (int) $schoolFilter > 0) {
                    $query->where('school_id', (int) $schoolFilter);
                }
            }
        };

        $newsBaseQuery = News::query()->tap($applyNewsScope);

        $articleOptions = (clone $newsBaseQuery)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get(['id', 'title', 'school_id'])
            ->pluck('title', 'id')
            ->all();

        $managedArticles = (clone $newsBaseQuery)
            ->with([
                'school:id,code,name',
                'likes' => fn ($q) => $q->with('user:id,name')->latest()->take(12),
            ])
            ->withCount([
                'likes',
                'comments as root_comments_count' => fn ($q) => $q->whereNull('parent_id'),
                'comments as total_comments_count',
            ])
            ->withExists([
                'likes as liked_by_me' => fn ($q) => $q->where('visitor_key', 'u:'.$user->id),
            ])
            ->when($newsId > 0, fn ($q) => $q->where('id', $newsId))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->take(24)
            ->get();

        $commentsQuery = NewsComment::query()
            ->whereNull('parent_id')
            ->whereHas('news', $applyNewsScope)
            ->with([
                'news:id,school_id,title,slug,published_at',
                'news.school:id,code,name',
                'user:id,name,role',
                'replies' => fn ($q) => $q->with('user:id,name,role')->oldest(),
            ])
            ->when($newsId > 0, fn ($q) => $q->where('news_id', $newsId))
            ->when($replyStatus === 'unanswered', fn ($q) => $q->whereDoesntHave('replies'))
            ->when($replyStatus === 'answered', fn ($q) => $q->whereHas('replies'))
            ->when($search !== '', function (Builder $q) use ($escapedSearch): void {
                $q->where(function (Builder $sub) use ($escapedSearch): void {
                    $sub->where('content', 'like', "%{$escapedSearch}%")
                        ->orWhere('author_name', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('news', fn ($nq) => $nq->where('title', 'like', "%{$escapedSearch}%"));
                });
            })
            ->latest();

        $comments = $this->paginateOrFetchAll($commentsQuery, $perPage);

        if ($request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return response()->json([
                'html' => view('admin.news._comment_rows', compact('comments'))->render(),
                'next_url' => $this->nextBatchPageUrl($comments),
            ]);
        }

        $stats = [
            'news_count' => (clone $newsBaseQuery)->count(),
            'likes_count' => NewsLike::whereHas('news', $applyNewsScope)->count(),
            'comments_count' => NewsComment::whereNull('parent_id')->whereHas('news', $applyNewsScope)->count(),
            'unanswered_count' => NewsComment::whereNull('parent_id')->whereHas('news', $applyNewsScope)->whereDoesntHave('replies')->count(),
        ];

        $schools = $user->isSuperAdmin() ? $this->dashboardCache->getAllSchools() : collect();

        return view('admin.news.interactions', compact(
            'comments',
            'managedArticles',
            'articleOptions',
            'stats',
            'schools',
            'schoolFilter',
            'newsId',
            'replyStatus',
            'search',
            'perPage',
        ));
    }

    public function toggleLike(Request $request, News $news): JsonResponse|RedirectResponse
    {
        $this->authorizeManage($request, $news);

        $user = $request->user();
        $visitorKey = 'u:'.$user->id;

        $existing = NewsLike::where('news_id', $news->id)
            ->where('visitor_key', $visitorKey)
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            try {
                NewsLike::create([
                    'news_id' => $news->id,
                    'user_id' => $user->id,
                    'visitor_key' => $visitorKey,
                ]);
                $liked = true;
            } catch (UniqueConstraintViolationException) {
                $liked = true;
            }
        }

        $likesCount = $news->likes()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'liked' => $liked,
                'likes_count' => $likesCount,
            ]);
        }

        return back()->with('success', $liked ? 'Tanda suka ditambahkan pada berita.' : 'Tanda suka dibatalkan.');
    }

    public function reply(Request $request, NewsComment $comment): JsonResponse|RedirectResponse
    {
        $comment->loadMissing('news');
        $this->authorizeManage($request, $comment->news);

        $data = $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:1000'],
        ], [
            'content.required' => 'Isi balasan komentar wajib diisi.',
            'content.min' => 'Balasan komentar minimal 2 karakter.',
            'content.max' => 'Balasan komentar maksimal 1.000 karakter.',
        ]);

        $user = $request->user();
        $user->loadMissing('school');

        $authorBadge = $user->isSuperAdmin()
            ? 'Super Admin'
            : ($user->roleLabel().($user->school ? ' · '.$user->school->code : ''));

        $reply = NewsComment::create([
            'news_id' => $comment->news_id,
            'parent_id' => $comment->parent_id ?? $comment->id,
            'user_id' => $user->id,
            'author_name' => $user->name,
            'author_badge' => $authorBadge,
            'content' => trim($data['content']),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('admin.news._reply_item', ['reply' => $reply])->render(),
                'message' => 'Balasan komentar berhasil dikirim.',
            ]);
        }

        return back()->with('success', 'Balasan komentar berhasil dikirim.');
    }

    public function destroyComment(Request $request, NewsComment $comment): JsonResponse|RedirectResponse
    {
        $comment->loadMissing('news');
        $this->authorizeManage($request, $comment->news);

        $comment->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'message' => 'Komentar berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Komentar berhasil dihapus.');
    }

    protected function authorizeManage(Request $request, ?News $news): void
    {
        $user = $request->user();

        if (! $news || ! $news->isManageableBy($user)) {
            abort(403, 'Anda hanya dapat mengelola like dan membalas komentar berita milik sekolah Anda sendiri.');
        }
    }
}
