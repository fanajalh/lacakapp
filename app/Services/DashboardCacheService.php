<?php

namespace App\Services;

use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\School;
use App\Models\SiteSetting;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use Illuminate\Cache\FileStore;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardCacheService
{
    private const CACHE_TTL_SECONDS = 600;

    private const MASTER_TTL_SECONDS = 1800;

    private const VER_GLOBAL = 'lacak:ver:global';

    private const VER_SHARED_CONTENT = 'lacak:ver:shared';

    private const VER_SCHOOLS = 'lacak:ver:schools';

    /**
     * Ambil data dashboard admin (ter-cache & aman dari cache stampede).
     *
     * @return array<string, mixed>
     */
    public function getAdminDashboardData(User $user): array
    {
        $today = Carbon::now()->toDateString();

        if ($user->isSuperAdmin()) {
            $ver = $this->getVersion(self::VER_GLOBAL);
            $key = "lacak:dash:admin:global:{$today}:v{$ver}";

            return $this->rememberWithLock($key, self::CACHE_TTL_SECONDS, fn (): array => $this->buildSuperAdminDashboard());
        }

        $schoolId = (int) $user->school_id;
        $schoolVer = $this->getVersion($this->schoolVersionKey($schoolId));
        $sharedVer = $this->getVersion(self::VER_SHARED_CONTENT);
        $key = "lacak:dash:admin:school:{$schoolId}:{$today}:vs{$schoolVer}:vg{$sharedVer}";

        return $this->rememberWithLock($key, self::CACHE_TTL_SECONDS, fn (): array => $this->buildSchoolAdminDashboard($user, $schoolId));
    }

    /**
     * Ambil statistik ringkas halaman beranda publik.
     *
     * @return array<string, int>
     */
    public function getPublicHomeStats(): array
    {
        $today = Carbon::now()->toDateString();
        $ver = $this->getVersion(self::VER_GLOBAL);
        $key = "lacak:home:stats:{$today}:v{$ver}";

        return $this->rememberWithLock($key, self::CACHE_TTL_SECONDS, function (): array {
            $statusCounts = TracerSubmission::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $working = (int) ($statusCounts['bekerja'] ?? 0);
            $studying = (int) ($statusCounts['kuliah'] ?? 0);
            $entrepreneur = (int) ($statusCounts['wirausaha'] ?? 0);
            $seeking = (int) ($statusCounts['belum_bekerja'] ?? 0);

            return [
                'schools' => School::where('is_active', true)->count(),
                'alumni' => AlumniProfile::count(),
                'tracers' => $working + $studying + $entrepreneur + $seeking,
                'jobs' => JobVacancy::active()->count(),
                'events' => Event::active()->count(),
                'absorbed' => $working + $studying + $entrepreneur,
                'working' => $working,
                'studying' => $studying,
                'entrepreneur' => $entrepreneur,
                'seeking' => $seeking,
            ];
        });
    }

    /**
     * Ambil daftar sekolah aktif terurut nama (aman dengan serializable_classes = false).
     *
     * @return Collection<int, School>
     */
    public function getActiveSchools(): Collection
    {
        $ver = $this->getVersion(self::VER_SCHOOLS);
        $rows = $this->rememberWithLock("lacak:master:schools:active:v{$ver}", self::MASTER_TTL_SECONDS, function (): array {
            return School::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'email', 'address', 'is_active'])
                ->map(fn (School $school): array => $school->getAttributes())
                ->all();
        });

        return School::hydrate($rows);
    }

    /**
     * Ambil seluruh daftar sekolah terurut nama (aman dengan serializable_classes = false).
     *
     * @return Collection<int, School>
     */
    public function getAllSchools(): Collection
    {
        $ver = $this->getVersion(self::VER_SCHOOLS);
        $rows = $this->rememberWithLock("lacak:master:schools:all:v{$ver}", self::MASTER_TTL_SECONDS, function (): array {
            return School::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'email', 'address', 'is_active'])
                ->map(fn (School $school): array => $school->getAttributes())
                ->all();
        });

        return School::hydrate($rows);
    }

    /**
     * Ambil master jurusan per sekolah atau semua sekolah.
     *
     * @return Collection<int, MasterMajor>
     */
    public function getMajorsForSchool(?int $schoolId = null): Collection
    {
        $scope = $schoolId !== null ? "school:{$schoolId}" : 'all';
        $ver = $this->getVersion($this->majorVersionKey($schoolId));

        $rows = $this->rememberWithLock("lacak:master:majors:{$scope}:v{$ver}", self::MASTER_TTL_SECONDS, function () use ($schoolId): array {
            return MasterMajor::query()
                ->when($schoolId !== null, fn ($q) => $q->where('school_id', $schoolId))
                ->orderBy('name')
                ->get(['id', 'school_id', 'code', 'name'])
                ->map(fn (MasterMajor $major): array => $major->getAttributes())
                ->all();
        });

        return MasterMajor::hydrate($rows);
    }

    public function getPublicContentVersion(): string
    {
        $globalVer = $this->getVersion(self::VER_GLOBAL);
        $sharedVer = $this->getVersion(self::VER_SHARED_CONTENT);

        return "v{$globalVer}-{$sharedVer}";
    }

    /**
     * Cache hasil ringkasan analitik (plain array, aman serializable_classes = false).
     *
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @param  callable(): array<string, mixed>  $builder
     * @return array<string, mixed>
     */
    public function rememberAnalyticsSummary(User $user, array $filters, callable $builder): array
    {
        $effectiveSchoolId = $user->isSuperAdmin() ? (int) $filters['school_id'] : (int) $user->school_id;
        $ver = $effectiveSchoolId > 0 && ! $user->isSuperAdmin()
            ? $this->getVersion($this->schoolVersionKey($effectiveSchoolId))
            : $this->getVersion(self::VER_GLOBAL);
        $scope = $user->isSuperAdmin() ? 'super' : 'school_'.$effectiveSchoolId;
        $hash = md5(json_encode([$effectiveSchoolId, $filters['graduation_year'], $filters['date_from'], $filters['date_to']]));
        $key = "lacak:analytics:summary:{$scope}:{$hash}:v{$ver}";

        return $this->rememberWithLock($key, self::CACHE_TTL_SECONDS, $builder);
    }

    /**
     * Cache feed publik halaman beranda (lowongan, kegiatan, berita terbaru).
     *
     * @param  callable(): array<string, mixed>  $builder
     * @return array<string, mixed>
     */
    public function rememberPublicHomeFeed(callable $builder): array
    {
        $today = Carbon::now()->toDateString();
        $ver = $this->getPublicContentVersion();

        return $this->rememberWithLock("lacak:home:feed:{$today}:{$ver}", self::CACHE_TTL_SECONDS, $builder);
    }

    /**
     * Cache XML sitemap publik hingga ada konten baru/diubah.
     *
     * @param  callable(): string  $builder
     */
    public function rememberSitemapXml(callable $builder): string
    {
        $today = Carbon::now()->toDateString();
        $ver = $this->getPublicContentVersion();

        return (string) $this->rememberWithLock("lacak:public:sitemap:{$today}:{$ver}", self::CACHE_TTL_SECONDS, $builder);
    }

    /**
     * Cache ringkasan grup sekolah di halaman Manajemen Pengguna Super Admin.
     *
     * @param  callable(): array<int, array<string, mixed>>  $builder
     * @return array<int, array<string, mixed>>
     */
    public function rememberAdminUserGroups(callable $builder): array
    {
        $ver = $this->getVersion(self::VER_GLOBAL);
        $schoolVer = $this->getVersion(self::VER_SCHOOLS);

        return $this->rememberWithLock("lacak:admin:user_groups:v{$ver}:s{$schoolVer}", self::CACHE_TTL_SECONDS, $builder);
    }

    /**
     * Cache ringkasan jumlah alumni per sekolah di halaman Profil Alumni Super Admin.
     *
     * @param  callable(): array<int, array<string, mixed>>  $builder
     * @return array<int, array<string, mixed>>
     */
    public function rememberAdminAlumniBreakdown(callable $builder): array
    {
        $ver = $this->getVersion(self::VER_GLOBAL);
        $schoolVer = $this->getVersion(self::VER_SCHOOLS);

        return $this->rememberWithLock("lacak:admin:alumni_breakdown:v{$ver}:s{$schoolVer}", self::CACHE_TTL_SECONDS, $builder);
    }

    /**
     * Ambil dokumen legal (Kebijakan Privasi / Syarat & Ketentuan) dari cache.
     *
     * @return array{key: string, title: string, content: string, updated_at: string|null}
     */
    public function getLegalDocument(string $key): array
    {
        $ver = $this->getVersion(self::VER_GLOBAL);

        return $this->rememberWithLock("lacak:legal:{$key}:v{$ver}", self::MASTER_TTL_SECONDS, function () use ($key): array {
            $defaults = SiteSetting::defaults()[$key] ?? ['title' => 'Informasi', 'content' => ''];
            $row = SiteSetting::where('key', $key)->first(['key', 'title', 'content', 'updated_at']);

            return [
                'key' => $key,
                'title' => $row?->title ?: $defaults['title'],
                'content' => $row?->content ?: $defaults['content'],
                'updated_at' => $row?->updated_at?->toIso8601String(),
            ];
        });
    }

    /**
     * Ambil konfigurasi SMTP email dari cache agar tidak memicu query pada setiap request.
     *
     * @return array<string, mixed>
     */
    public function getSmtpConfig(): array
    {
        $ver = $this->getVersion(self::VER_GLOBAL);

        return $this->rememberWithLock("lacak:smtp:v{$ver}", self::MASTER_TTL_SECONDS, function (): array {
            $defaults = SiteSetting::smtpDefaults();
            $raw = SiteSetting::where('key', SiteSetting::KEY_SMTP)->value('content');

            if (! is_string($raw) || trim($raw) === '') {
                return $defaults;
            }

            $decoded = json_decode($raw, true);
            if (! is_array($decoded)) {
                return $defaults;
            }

            return array_merge($defaults, $decoded);
        });
    }

    public function invalidateGlobal(): void
    {
        $this->bumpVersion(self::VER_GLOBAL);
    }

    public function invalidateSharedContent(): void
    {
        $this->bumpVersion(self::VER_GLOBAL);
        $this->bumpVersion(self::VER_SHARED_CONTENT);
    }

    public function invalidateSchool(?int $schoolId): void
    {
        $this->bumpVersion(self::VER_GLOBAL);

        if ($schoolId !== null) {
            $this->bumpVersion($this->schoolVersionKey($schoolId));
        }
    }

    public function invalidateSchools(?int $schoolId = null): void
    {
        $this->bumpVersion(self::VER_SCHOOLS);
        $this->invalidateSchool($schoolId);
    }

    public function invalidateMajors(?int $schoolId = null): void
    {
        $this->bumpVersion($this->majorVersionKey(null));

        if ($schoolId !== null) {
            $this->bumpVersion($this->majorVersionKey($schoolId));
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSuperAdminDashboard(): array
    {
        $keterserapan = $this->countTracerByStatus();
        $dates = $this->buildDateWindow(14);
        $since = Carbon::now()->subDays(14)->startOfDay();

        $tracerDaily = TracerSubmission::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $kpis = [
            'total_schools' => School::count(),
            'total_users' => User::count(),
            'total_alumni' => AlumniProfile::count(),
            'tracer_masuk' => array_sum($keterserapan),
        ];

        $topSchools = DB::table('tracer_submissions')
            ->join('schools', 'tracer_submissions.school_id', '=', 'schools.id')
            ->selectRaw('schools.name, COUNT(*) as total')
            ->groupBy('schools.name')
            ->orderByDesc('total')
            ->limit(10)
            ->pluck('total', 'name')
            ->toArray();

        return [
            'isSuper' => true,
            'kpis' => $kpis,
            'keterserapan' => $keterserapan,
            'dates' => array_map(fn (string $d): string => Carbon::parse($d)->format('d M'), $dates),
            'trendTracer' => array_map(fn (string $d): int => (int) ($tracerDaily[$d] ?? 0), $dates),
            'topSchools' => $topSchools,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSchoolAdminDashboard(User $user, int $schoolId): array
    {
        $keterserapan = $this->countTracerByStatus($schoolId);
        $dates = $this->buildDateWindow(14);
        $since = Carbon::now()->subDays(14)->startOfDay();

        $tracerDaily = TracerSubmission::query()
            ->where('school_id', $schoolId)
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $kpis = [
            'total_alumni' => AlumniProfile::where('school_id', $schoolId)->count(),
            'tracer_masuk' => array_sum($keterserapan),
            'loker_aktif' => JobVacancy::visibleTo($user)->active()->count(),
            'event_aktif' => Event::visibleTo($user)->active()->count(),
        ];

        $lamaranDaily = JobApplication::where('school_id', $schoolId)
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $eventDaily = EventParticipant::where('school_id', $schoolId)
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $salaryRaw = TracerWork::query()
            ->join('tracer_submissions', 'tracer_works.tracer_submission_id', '=', 'tracer_submissions.id')
            ->where('tracer_submissions.school_id', $schoolId)
            ->selectRaw('tracer_works.salary_range, COUNT(*) as c')
            ->groupBy('tracer_works.salary_range')
            ->pluck('c', 'salary_range');

        $salaryChart = [];
        foreach (TracerWork::salaryLabels() as $key => $label) {
            $salaryChart[$label] = (int) ($salaryRaw[$key] ?? 0);
        }

        return [
            'isSuper' => false,
            'kpis' => $kpis,
            'keterserapan' => $keterserapan,
            'dates' => array_map(fn (string $d): string => Carbon::parse($d)->format('d M'), $dates),
            'trendTracer' => array_map(fn (string $d): int => (int) ($tracerDaily[$d] ?? 0), $dates),
            'trendLamaran' => array_map(fn (string $d): int => (int) ($lamaranDaily[$d] ?? 0), $dates),
            'trendEvent' => array_map(fn (string $d): int => (int) ($eventDaily[$d] ?? 0), $dates),
            'salaryChart' => $salaryChart,
        ];
    }

    /**
     * Gabungkan 4 query hitung status tracer menjadi 1 query GROUP BY.
     *
     * @return array<string, int>
     */
    protected function countTracerByStatus(?int $schoolId = null): array
    {
        $counts = TracerSubmission::query()
            ->when($schoolId !== null, fn ($q) => $q->where('school_id', $schoolId))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'Bekerja' => (int) ($counts['bekerja'] ?? 0),
            'Kuliah' => (int) ($counts['kuliah'] ?? 0),
            'Wirausaha' => (int) ($counts['wirausaha'] ?? 0),
            'Belum Bekerja' => (int) ($counts['belum_bekerja'] ?? 0),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function buildDateWindow(int $days): array
    {
        $dates = [];
        for ($i = $days; $i >= 0; $i--) {
            $dates[] = Carbon::now()->subDays($i)->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * Anti-stampede caching memakai atomic lock + double-checked read (aman di Windows NTFS).
     */
    protected function rememberWithLock(string $key, int $ttlSeconds, callable $callback): mixed
    {
        try {
            $cached = Cache::get($key);
            if ($cached !== null) {
                return $cached;
            }
        } catch (\Throwable) {
            // Abaikan kegagalan sementara file lock pada Windows NTFS
        }

        $store = Cache::getStore();
        // FileLock pada Windows NTFS memicu fopen Permission denied saat multi-thread Apache padat
        $canUseLock = $store instanceof LockProvider
            && ! (PHP_OS_FAMILY === 'Windows' && $store instanceof FileStore);

        if (! $canUseLock) {
            $value = $callback();
            try {
                Cache::put($key, $value, $ttlSeconds);
            } catch (\Throwable) {
                // Tetap kembalikan hasil tanpa error 500 jika terjadi kontensi file sementara
            }

            return $value;
        }

        try {
            return Cache::lock("lock:{$key}", 10)->block(5, function () use ($key, $ttlSeconds, $callback) {
                $existing = Cache::get($key);
                if ($existing !== null) {
                    return $existing;
                }

                $value = $callback();
                Cache::put($key, $value, $ttlSeconds);

                return $value;
            });
        } catch (LockTimeoutException|\Throwable) {
            try {
                $existing = Cache::get($key);
                if ($existing !== null) {
                    return $existing;
                }
            } catch (\Throwable) {
            }

            $value = $callback();
            try {
                Cache::put($key, $value, $ttlSeconds);
            } catch (\Throwable) {
            }

            return $value;
        }
    }

    protected function getVersion(string $versionKey): int
    {
        try {
            return (int) Cache::get($versionKey, 1);
        } catch (\Throwable) {
            return 1;
        }
    }

    protected function bumpVersion(string $versionKey): void
    {
        try {
            if (! Cache::add($versionKey, 2, now()->addDays(30))) {
                Cache::increment($versionKey);
            }
        } catch (\Throwable) {
            try {
                Cache::put($versionKey, $this->getVersion($versionKey) + 1, now()->addDays(30));
            } catch (\Throwable) {
            }
        }
    }

    protected function schoolVersionKey(int $schoolId): string
    {
        return "lacak:ver:school:{$schoolId}";
    }

    protected function majorVersionKey(?int $schoolId): string
    {
        return $schoolId !== null ? "lacak:ver:majors:{$schoolId}" : 'lacak:ver:majors:all';
    }
}
