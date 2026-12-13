<?php

namespace App\Providers;

use App\Mail\Transport\AppscriptTransport;
use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\News;
use App\Models\School;
use App\Models\SiteSetting;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use App\Observers\DashboardCacheObserver;
use App\Services\DashboardCacheService;
use App\Services\MailConfigService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $trustedProxies = config('app.trusted_proxies');
        $proxyList = [];
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $proxies = trim($trustedProxies) === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));
            TrustProxies::at($proxies);
            $proxyList = is_array($proxies) ? $proxies : ['*'];
        }

        if (! $this->app->runningInConsole()) {
            $req = request();
            $remoteAddr = (string) $req->server('REMOTE_ADDR', '');
            $fromTrustedProxy = $proxyList !== [] && ($proxyList === ['*'] || in_array($remoteAddr, $proxyList, true));
            $forwardedProto = $fromTrustedProxy ? strtolower((string) $req->header('X-Forwarded-Proto', '')) : '';
            $cfVisitor = $fromTrustedProxy ? (string) $req->header('CF-Visitor', '') : '';

            if ($req->isSecure() || $forwardedProto === 'https' || str_contains($cfVisitor, '"https"')) {
                URL::forceScheme('https');
            }
        }

        Mail::extend('appscript', function (array $config = []): AppscriptTransport {
            return new AppscriptTransport(
                (string) ($config['endpoint'] ?? config('mail.mailers.appscript.endpoint', '')),
                (string) ($config['token'] ?? config('mail.mailers.appscript.token', '')),
            );
        });

        Paginator::defaultView('vendor.pagination.corporate');
        Paginator::defaultSimpleView('vendor.pagination.corporate-simple');

        // Anti-flood HTTP L7 pada halaman publik (lebih ketat jika memakai query pencarian DB)
        // User yang sudah login dibatasi per User ID agar aman di 1 jaringan Wi-Fi bersama;
        // tamu dibatasi per IP (dengan kuota khusus jika IP terdaftar di RATE_LIMIT_TRUSTED_IPS).
        RateLimiter::for('public-web', function (Request $request): array {
            $ip = (string) $request->ip();
            $user = $request->user();
            $keyPrefix = $user ? 'user:'.$user->getAuthIdentifier() : 'ip:'.$ip;

            $trustedIps = (array) config('rate_limit.trusted_ips', []);
            $isTrustedIp = ! $user && $trustedIps !== [] && in_array($ip, $trustedIps, true);

            $publicLimit = $isTrustedIp
                ? (int) config('rate_limit.trusted_public_per_minute', 300)
                : (int) config('rate_limit.public_per_minute', 60);

            $searchLimit = $isTrustedIp
                ? (int) config('rate_limit.trusted_search_per_minute', 100)
                : (int) config('rate_limit.search_per_minute', 25);

            $tooManyResponse = static function (Request $req, array $headers) {
                if ($req->expectsJson()) {
                    return response()->json([
                        'message' => 'Terlalu banyak permintaan dalam waktu singkat. Coba lagi sebentar lagi.',
                    ], 429, $headers);
                }

                $retryAfter = (int) ($headers['Retry-After'] ?? 30);
                static $cached429Html = null;

                if ($cached429Html === null) {
                    try {
                        $cached429Html = view('errors.429')->render();
                    } catch (\Throwable) {
                        $cached429Html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>429 | Terlalu Banyak Permintaan | Lacak.app</title><style>body{margin:0;font-family:system-ui,-apple-system,sans-serif;background:#fafbfc;color:#0f172a;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:24px}.card{max-width:460px;background:#fff;border:1px solid #cbd5e1;padding:28px}.code{font-size:12px;font-weight:700;color:#b45309;letter-spacing:.08em}h1{margin:8px 0 10px;font-size:20px}p{margin:0 0 18px;font-size:14px;line-height:1.6;color:#475569}a{display:inline-block;background:#0f172a;color:#fff;text-decoration:none;padding:9px 16px;font-size:13px;font-weight:600}</style></head><body><div class="card"><div class="code">HTTP 429</div><h1>Terlalu Banyak Permintaan</h1><p>Sistem membatasi akses sementara demi keamanan. Silakan tunggu sekitar '.$retryAfter.' detik lalu coba muat ulang halaman.</p><a href="/">Kembali ke Beranda</a></div></body></html>';
                    }
                }

                return response($cached429Html, 429, array_merge($headers, [
                    'Content-Type' => 'text/html; charset=UTF-8',
                    'Cache-Control' => 'private, no-store, max-age=0',
                ]));
            };

            $limits = [
                Limit::perMinute($publicLimit)->by('pub-web:'.$keyPrefix)->response($tooManyResponse),
            ];

            if (trim((string) $request->query('search', '')) !== '') {
                $limits[] = Limit::perMinute($searchLimit)->by('pub-search:'.$keyPrefix)->response($tooManyResponse);
            }

            return $limits;
        });
        foreach ([
            School::class,
            MasterMajor::class,
            User::class,
            AlumniProfile::class,
            TracerSubmission::class,
            TracerWork::class,
            JobVacancy::class,
            JobApplication::class,
            Event::class,
            EventParticipant::class,
            News::class,
            SiteSetting::class,
        ] as $modelClass) {
            $modelClass::observe(DashboardCacheObserver::class);
        }

        View::composer('layouts.dashboard', function (): void {
            $user = Auth::user();
            if ($user && $user->school_id !== null) {
                $user->loadMissing('school');
            }
        });

        if (! $this->app->runningUnitTests()) {
            // Muat konfigurasi SMTP secara lazy hanya saat mail.manager benar-benar dipanggil
            $mailApplied = false;
            $this->app->beforeResolving('mail.manager', function () use (&$mailApplied): void {
                if ($mailApplied) {
                    return;
                }
                $mailApplied = true;

                try {
                    app(MailConfigService::class)->applyRuntimeConfig();
                } catch (\Throwable) {
                    // Abaikan jika tabel site_settings belum dimigrasi saat instalasi awal
                }
            });
        }
    }
}
