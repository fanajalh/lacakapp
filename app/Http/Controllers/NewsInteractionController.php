<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\NewsComment;
use App\Models\NewsLike;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class NewsInteractionController extends Controller
{
    public static function resolveVisitorKey(Request $request): string
    {
        if ($request->user()) {
            return 'u:'.$request->user()->id;
        }

        $cookieVal = (string) $request->cookie('lacak_visitor', '');
        if ($cookieVal !== '' && preg_match('/^[A-Za-z0-9]{24,48}$/', $cookieVal) === 1) {
            return 'c:'.$cookieVal;
        }

        return 'g:'.substr(hash_hmac('sha256', $request->ip().'|'.(string) $request->userAgent(), (string) config('app.key')), 0, 32);
    }

    public function toggleLike(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $article = News::published()->where('slug', $slug)->firstOrFail();
        $visitorKey = self::resolveVisitorKey($request);

        $existing = NewsLike::where('news_id', $article->id)
            ->where('visitor_key', $visitorKey)
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            try {
                NewsLike::create([
                    'news_id' => $article->id,
                    'user_id' => $request->user()?->id,
                    'visitor_key' => $visitorKey,
                ]);
                $liked = true;
            } catch (UniqueConstraintViolationException) {
                $liked = true;
            }
        }

        $likesCount = $article->likes()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'liked' => $liked,
                'likes_count' => $likesCount,
            ]);
        }

        return back()->with('success', $liked ? 'Anda menyukai berita ini.' : 'Tanda suka dibatalkan.');
    }

    public function storeComment(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $article = News::published()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        $rules = [
            'content' => ['required', 'string', 'min:2', 'max:1000'],
        ];
        if (! $user) {
            $rules['author_name'] = ['required', 'string', 'min:2', 'max:80'];
        }

        $data = $request->validate($rules, [
            'author_name.required' => 'Nama Anda wajib diisi.',
            'author_name.min' => 'Nama minimal 2 karakter.',
            'content.required' => 'Komentar tidak boleh kosong.',
            'content.min' => 'Komentar terlalu singkat.',
            'content.max' => 'Komentar maksimal 1.000 karakter.',
        ]);

        if ($user) {
            $user->loadMissing('school');
            $authorName = $user->name;
            $authorBadge = $user->isSuperAdmin()
                ? 'Super Admin'
                : ($user->roleLabel().($user->school ? ' · '.$user->school->code : ''));
        } else {
            $authorName = trim($data['author_name']);
            $authorBadge = 'Pengunjung';
        }

        $comment = NewsComment::create([
            'news_id' => $article->id,
            'user_id' => $user?->id,
            'author_name' => $authorName,
            'author_badge' => $authorBadge,
            'content' => trim($data['content']),
        ]);
        $comment->setRelation('replies', collect());

        $commentsCount = $article->comments()->whereNull('parent_id')->count();

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('public.news._comment_item', ['comment' => $comment, 'article' => $article])->render(),
                'comments_count' => $commentsCount,
                'message' => 'Komentar berhasil dikirim.',
            ]);
        }

        return back()->with('success', 'Komentar Anda berhasil dikirim.');
    }

    public function destroyComment(Request $request, NewsComment $comment): RedirectResponse
    {
        $user = $request->user();
        $comment->loadMissing('news');

        $allowed = $user->isSuperAdmin()
            || ($user->isAdminBkk() && $comment->news && $comment->news->school_id === $user->school_id)
            || ($comment->user_id !== null && $comment->user_id === $user->id);

        if (! $allowed) {
            abort(403, 'Anda tidak berhak menghapus komentar ini.');
        }

        $comment->delete();

        return back()->with('success', 'Komentar berhasil dihapus.');
    }
}
