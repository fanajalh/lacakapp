<?php

namespace App\Http\Middleware;

use App\Services\DashboardCacheService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class GuestPageCacheMiddleware
{
    private const CSRF_PLACEHOLDER = '__LACAK_CSRF_TOKEN__';

    private const TTL_SECONDS = 300;

    public function __construct(protected DashboardCacheService $cacheService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isCacheableRequest($request)) {
            return $next($request);
        }

        $cacheKey = $this->cacheKey($request);
        $cachedHtml = null;
        try {
            $cachedHtml = Cache::get($cacheKey);
        } catch (\Throwable) {
            $cachedHtml = null;
        }

        if (is_string($cachedHtml) && $cachedHtml !== '') {
            $token = $request->hasSession() ? (string) $request->session()->token() : '';
            $html = str_replace(self::CSRF_PLACEHOLDER, e($token), $cachedHtml);

            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Page-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);

        if (
            $response->getStatusCode() === 200
            && str_starts_with(strtolower((string) $response->headers->get('Content-Type', '')), 'text/html')
            && ! $this->hasFlashMessages($request)
            && $request->user() === null
        ) {
            $body = $response->getContent();
            if (is_string($body) && $body !== '') {
                $token = $request->hasSession() ? (string) $request->session()->token() : '';
                $storable = $token !== '' ? str_replace($token, self::CSRF_PLACEHOLDER, $body) : $body;
                try {
                    Cache::put($cacheKey, $storable, self::TTL_SECONDS);
                } catch (\Throwable) {
                    // Abaikan kontensi file sementara pada Windows NTFS
                }
                $response->headers->set('X-Page-Cache', 'MISS');
            }
        }

        return $response;
    }

    protected function isCacheableRequest(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        if ($request->user() !== null) {
            return false;
        }

        if ($request->expectsJson() || $request->boolean('partial') || $request->header('X-Feed-Partial') === '1') {
            return false;
        }

        // Hanya cache URL bersih tanpa query string agar penyerang tidak bisa membanjiri cache key (?rand=123)
        if ($request->query->count() > 0) {
            return false;
        }

        return ! $this->hasFlashMessages($request);
    }

    protected function hasFlashMessages(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        return $request->session()->has('success')
            || $request->session()->has('error')
            || $request->session()->has('warning')
            || $request->session()->has('errors');
    }

    protected function cacheKey(Request $request): string
    {
        $ver = $this->cacheService->getPublicContentVersion();
        $today = now()->toDateString();

        return 'lacak:guest_html:'.md5($request->getSchemeAndHttpHost().'|'.$request->getPathInfo()."|{$today}|{$ver}");
    }
}
