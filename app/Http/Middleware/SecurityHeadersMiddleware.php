<?php

namespace App\Http\Middleware;

use App\Services\DashboardCacheService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function __construct(protected DashboardCacheService $cacheService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        }

        $isHrdRoute = $request->is('hrd/lowongan/*');
        $isSensitiveRoute = $isHrdRoute
            || $request->user() !== null
            || $request->is(
                'admin',
                'admin/*',
                'dashboard',
                'profil*',
                'tracer*',
                'lamaran*',
                'kegiatan-saya*',
                'dokumen/*',
                'login',
                'register',
                'verify-otp',
                'forgot-password',
                'reset-password'
            );

        if ($isHrdRoute) {
            // Lindungi token rahasia HRD agar tidak bocor di Referer atau terindeks mesin pencari
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } else {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        if ($isSensitiveRoute && ! $response->headers->has('Cache-Control')) {
            // Mencegah kebocoran data PII dari tombol Back browser pada komputer lab sekolah bersama
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        } elseif ($isSensitiveRoute && ! str_contains((string) $response->headers->get('Cache-Control'), 'no-store')) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Cookie versi cache publik ringan (6 byte) untuk mempercepat load ulang di sisi browser
        if (
            $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && ($request->is('/', 'lowongan-kerja*', 'job-fair*', 'berita*', 'kebijakan-privasi', 'syarat-ketentuan'))
        ) {
            $feedVersion = $this->cacheService->getPublicContentVersion();
            $response->headers->setCookie(
                Cookie::create(
                    'lacak_feed_v',
                    $feedVersion,
                    now()->addHours(12),
                    '/',
                    null,
                    $request->isSecure(),
                    false,
                    false,
                    Cookie::SAMESITE_LAX
                )
            );

            $hasFlash = $request->hasSession()
                && ($request->session()->has('success') || $request->session()->has('error') || $request->session()->has('warning'));

            if ($hasFlash || $request->user() !== null) {
                $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            } else {
                // Gunakan private agar proxy jaringan sekolah tidak men-cache HTML yang memuat token CSRF per sesi
                $response->headers->set('Cache-Control', 'private, max-age=60, must-revalidate');
            }
        }

        return $response;
    }
}
