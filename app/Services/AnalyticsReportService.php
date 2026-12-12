<?php

namespace App\Services;

use App\Models\AlumniProfile;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\School;
use App\Models\TracerEntrepreneur;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AnalyticsReportService
{
    public function __construct(
        protected DashboardCacheService $dashboardCache,
        protected SimpleXlsxWriter $xlsxWriter,
    ) {}

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @return array<string, mixed>
     */
    public function buildSummary(User $user, array $filters): array
    {
        $raw = $this->dashboardCache->rememberAnalyticsSummary($user, $filters, fn (): array => $this->computeSummaryRaw($user, $filters));

        return [
            'kpis' => $raw['kpis'],
            'schoolStats' => collect($raw['schoolStats']),
            'majorStats' => collect($raw['majorStats'])->map(fn (array $row): object => (object) $row),
            'salaryStats' => $raw['salaryStats'],
            'topCompanies' => collect($raw['topCompanies'])->map(fn (array $row): object => (object) $row),
            'topUniversities' => collect($raw['topUniversities'])->map(fn (array $row): object => (object) $row),
        ];
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @return array<string, mixed>
     */
    protected function computeSummaryRaw(User $user, array $filters): array
    {
        $effectiveSchoolId = $user->isSuperAdmin() ? $filters['school_id'] : (int) $user->school_id;
        $gradYear = $filters['graduation_year'];
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];
        $fromTs = $dateFrom !== '' ? $dateFrom.' 00:00:00' : '';
        $toTs = $dateTo !== '' ? $dateTo.' 23:59:59' : '';

        $profileQuery = AlumniProfile::query()
            ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
            ->when($gradYear > 0, fn (Builder $q) => $q->where('graduation_year', $gradYear));

        $totalAlumni = (clone $profileQuery)->count();

        $tracerBase = $this->applyTracerFilters(TracerSubmission::query(), $user, $filters);

        $statusRaw = (clone $tracerBase)
            ->selectRaw('tracer_submissions.status, COUNT(*) as total')
            ->groupBy('tracer_submissions.status')
            ->pluck('total', 'status');

        $bekerja = (int) ($statusRaw['bekerja'] ?? 0);
        $kuliah = (int) ($statusRaw['kuliah'] ?? 0);
        $wirausaha = (int) ($statusRaw['wirausaha'] ?? 0);
        $belumBekerja = (int) ($statusRaw['belum_bekerja'] ?? 0);
        $totalTracers = $bekerja + $kuliah + $wirausaha + $belumBekerja;
        $terserap = $bekerja + $kuliah + $wirausaha;

        $linearWork = (clone $tracerBase)
            ->join('tracer_works', 'tracer_works.tracer_submission_id', '=', 'tracer_submissions.id')
            ->where('tracer_works.is_linear', true)
            ->count();

        $linearStudy = (clone $tracerBase)
            ->join('tracer_studies', 'tracer_studies.tracer_submission_id', '=', 'tracer_submissions.id')
            ->where('tracer_studies.is_linear', true)
            ->count();

        $linearTotal = $linearWork + $linearStudy;
        $linearDenom = max($bekerja + $kuliah, 1);

        $appBase = JobApplication::query()
            ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
            ->when($fromTs !== '', fn (Builder $q) => $q->where('created_at', '>=', $fromTs))
            ->when($toTs !== '', fn (Builder $q) => $q->where('created_at', '<=', $toTs));

        $appRaw = (clone $appBase)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $partBase = EventParticipant::query()
            ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
            ->when($fromTs !== '', fn (Builder $q) => $q->where('created_at', '>=', $fromTs))
            ->when($toTs !== '', fn (Builder $q) => $q->where('created_at', '<=', $toTs));

        $partRaw = (clone $partBase)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Rekap per Sekolah (untuk Super Admin)
        $schoolStats = [];
        if ($user->isSuperAdmin()) {
            $schools = $this->dashboardCache->getAllSchools();
            $alumniBySchool = (clone $profileQuery)
                ->selectRaw('school_id, COUNT(*) as total')
                ->groupBy('school_id')
                ->pluck('total', 'school_id');

            $tracerBySchool = (clone $tracerBase)
                ->selectRaw("tracer_submissions.school_id, COUNT(*) as total, SUM(CASE WHEN tracer_submissions.status IN ('bekerja','kuliah','wirausaha') THEN 1 ELSE 0 END) as terserap, SUM(CASE WHEN tracer_submissions.status = 'bekerja' THEN 1 ELSE 0 END) as bekerja, SUM(CASE WHEN tracer_submissions.status = 'kuliah' THEN 1 ELSE 0 END) as kuliah, SUM(CASE WHEN tracer_submissions.status = 'wirausaha' THEN 1 ELSE 0 END) as wirausaha")
                ->groupBy('tracer_submissions.school_id')
                ->get()
                ->keyBy('school_id');

            $schoolStats = $schools
                ->when($effectiveSchoolId > 0, fn ($c) => $c->where('id', $effectiveSchoolId))
                ->map(function (School $school) use ($alumniBySchool, $tracerBySchool): array {
                    $al = (int) ($alumniBySchool[$school->id] ?? 0);
                    $tr = $tracerBySchool->get($school->id);
                    $trTotal = (int) ($tr?->total ?? 0);
                    $terserapSch = (int) ($tr?->terserap ?? 0);

                    return [
                        'code' => $school->code,
                        'name' => $school->name,
                        'alumni' => $al,
                        'tracers' => $trTotal,
                        'bekerja' => (int) ($tr?->bekerja ?? 0),
                        'kuliah' => (int) ($tr?->kuliah ?? 0),
                        'wirausaha' => (int) ($tr?->wirausaha ?? 0),
                        'terserap' => $terserapSch,
                        'pct_serapan' => $trTotal > 0 ? round(($terserapSch / $trTotal) * 100, 1) : 0.0,
                    ];
                })->values()->all();
        }

        // Rekap per Jurusan
        $majorStats = DB::table('alumni_profiles')
            ->join('master_majors', 'alumni_profiles.major_id', '=', 'master_majors.id')
            ->join('schools', 'master_majors.school_id', '=', 'schools.id')
            ->leftJoin('tracer_submissions', function ($join) use ($fromTs, $toTs): void {
                $join->on('tracer_submissions.alumni_profile_id', '=', 'alumni_profiles.id');
                if ($fromTs !== '') {
                    $join->where('tracer_submissions.submitted_at', '>=', $fromTs);
                }
                if ($toTs !== '') {
                    $join->where('tracer_submissions.submitted_at', '<=', $toTs);
                }
            })
            ->when($effectiveSchoolId > 0, fn ($q) => $q->where('alumni_profiles.school_id', $effectiveSchoolId))
            ->when($gradYear > 0, fn ($q) => $q->where('alumni_profiles.graduation_year', $gradYear))
            ->selectRaw("master_majors.code, master_majors.name, schools.code as school_code, COUNT(DISTINCT alumni_profiles.id) as alumni_count, COUNT(tracer_submissions.id) as tracer_count, SUM(CASE WHEN tracer_submissions.status IN ('bekerja','kuliah','wirausaha') THEN 1 ELSE 0 END) as terserap_count")
            ->groupBy('master_majors.id', 'master_majors.code', 'master_majors.name', 'schools.code')
            ->orderByDesc('alumni_count')
            ->limit(15)
            ->get()
            ->map(fn (object $row): array => [
                'code' => (string) $row->code,
                'name' => (string) $row->name,
                'school_code' => (string) $row->school_code,
                'alumni_count' => (int) $row->alumni_count,
                'tracer_count' => (int) $row->tracer_count,
                'terserap_count' => (int) $row->terserap_count,
            ])
            ->all();

        // Rentang gaji bekerja
        $salaryRaw = (clone $tracerBase)
            ->join('tracer_works', 'tracer_works.tracer_submission_id', '=', 'tracer_submissions.id')
            ->selectRaw('tracer_works.salary_range, COUNT(*) as total')
            ->groupBy('tracer_works.salary_range')
            ->pluck('total', 'salary_range');

        $salaryStats = [];
        foreach (TracerWork::salaryLabels() as $key => $label) {
            $salaryStats[$label] = (int) ($salaryRaw[$key] ?? 0);
        }

        // Top Perusahaan & Top Kampus
        $topCompanies = (clone $tracerBase)
            ->join('tracer_works', 'tracer_works.tracer_submission_id', '=', 'tracer_submissions.id')
            ->selectRaw('tracer_works.company_name, COUNT(*) as total')
            ->groupBy('tracer_works.company_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => ['company_name' => (string) $row->company_name, 'total' => (int) $row->total])
            ->all();

        $topUniversities = (clone $tracerBase)
            ->join('tracer_studies', 'tracer_studies.tracer_submission_id', '=', 'tracer_submissions.id')
            ->selectRaw('tracer_studies.university_name, COUNT(*) as total')
            ->groupBy('tracer_studies.university_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => ['university_name' => (string) $row->university_name, 'total' => (int) $row->total])
            ->all();

        return [
            'kpis' => [
                'total_alumni' => $totalAlumni,
                'total_tracers' => $totalTracers,
                'pct_filled' => $totalAlumni > 0 ? round(($totalTracers / $totalAlumni) * 100, 1) : 0.0,
                'bekerja' => $bekerja,
                'kuliah' => $kuliah,
                'wirausaha' => $wirausaha,
                'belum_bekerja' => $belumBekerja,
                'terserap' => $terserap,
                'pct_absorbed' => $totalTracers > 0 ? round(($terserap / $totalTracers) * 100, 1) : 0.0,
                'linear_total' => $linearTotal,
                'pct_linear' => ($bekerja + $kuliah) > 0 ? round(($linearTotal / $linearDenom) * 100, 1) : 0.0,
                'apps_total' => (int) $appRaw->sum(),
                'apps_forwarded' => (int) ($appRaw['forwarded'] ?? 0),
                'apps_accepted' => (int) ($appRaw['accepted'] ?? 0),
                'events_total' => (int) $partRaw->sum(),
                'events_attended' => (int) ($partRaw['attended'] ?? 0),
            ],
            'schoolStats' => $schoolStats,
            'majorStats' => $majorStats,
            'salaryStats' => $salaryStats,
            'topCompanies' => $topCompanies,
            'topUniversities' => $topUniversities,
        ];
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     */
    public function downloadExcel(User $user, string $type, array $filters): Response
    {
        $effectiveSchoolId = $user->isSuperAdmin() ? $filters['school_id'] : (int) $user->school_id;
        $schoolScope = $effectiveSchoolId > 0
            ? (School::whereKey($effectiveSchoolId)->value('name') ?? 'Sekolah Terpilih')
            : 'Seluruh SMK Mitra Jawa Tengah';

        $kopRows = [
            ['PEMERINTAH PROVINSI JAWA TENGAH - DINAS PENDIDIKAN DAN KEBUDAYAAN'],
            ['BURSA KERJA KHUSUS (BKK) LACAK.APP | LAPORAN RESMI '.strtoupper($type)],
            ['Lingkup: '.$schoolScope.' | Dicetak: '.now()->format('d M Y H:i').' WIB'],
            [''],
        ];

        $dataRows = match ($type) {
            'summary' => $this->exportSummaryRows($user, $filters),
            'alumni' => $this->exportAlumniRows($user, $filters),
            'applications' => $this->exportApplicationRows($user, $filters),
            'participants' => $this->exportParticipantRows($user, $filters),
            default => $this->exportTracerRows($user, $filters),
        };

        $allRows = array_merge($kopRows, $dataRows);
        $baseName = 'lacakapp-laporan-'.$type.'-'.date('Ymd-His');
        $binary = $this->xlsxWriter->build($allRows, Str::title($type), count($kopRows));

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$baseName.'.xlsx"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     */
    public function applyTracerFilters(Builder $query, User $user, array $filters): Builder
    {
        $effectiveSchoolId = $user->isSuperAdmin() ? $filters['school_id'] : (int) $user->school_id;
        $gradYear = $filters['graduation_year'];
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];

        return $query
            ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('tracer_submissions.school_id', $effectiveSchoolId))
            ->when($gradYear > 0, fn (Builder $q) => $q->whereHas('alumniProfile', fn (Builder $aq) => $aq->where('graduation_year', $gradYear)))
            ->when($dateFrom !== '', fn (Builder $q) => $q->where('tracer_submissions.submitted_at', '>=', $dateFrom.' 00:00:00'))
            ->when($dateTo !== '', fn (Builder $q) => $q->where('tracer_submissions.submitted_at', '<=', $dateTo.' 23:59:59'));
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @return array<int, array<int, string|int>>
     */
    protected function exportSummaryRows(User $user, array $filters): array
    {
        $summary = $this->buildSummary($user, $filters);
        $rows = [['Asal Sekolah / Program Keahlian', 'Kode', 'Total Alumni', 'Isi Tracer', 'Terserap (Bekerja/Kuliah/Wirausaha)', '% Serapan']];

        if ($summary['schoolStats']->isNotEmpty()) {
            foreach ($summary['schoolStats'] as $s) {
                $rows[] = [$s['name'], $s['code'], $s['alumni'], $s['tracers'], $s['terserap'], $s['pct_serapan'].'%'];
            }
            $rows[] = ['--- REKAP PER JURUSAN ---', '', '', '', '', ''];
        }

        foreach ($summary['majorStats'] as $m) {
            $pct = $m->tracer_count > 0 ? round(($m->terserap_count / $m->tracer_count) * 100, 1) : 0;
            $rows[] = [$m->school_code.' | '.$m->name, $m->code, $m->alumni_count, $m->tracer_count, $m->terserap_count, $pct.'%'];
        }

        return $rows;
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @return array<int, array<int, string|int>>
     */
    protected function exportTracerRows(User $user, array $filters): array
    {
        $query = $this->applyTracerFilters(
            TracerSubmission::with(['alumniProfile.user.school', 'alumniProfile.major', 'work', 'study', 'entrepreneur'])
                ->latest('submitted_at')
                ->orderBy('id'),
            $user,
            $filters
        );

        $salaryLabels = TracerWork::salaryLabels();
        $omsetLabels = TracerEntrepreneur::omsetLabels();

        $rows = [[
            'ID', 'Asal Sekolah', 'Nama Alumni', 'NISN', 'Email', 'Jurusan', 'Tahun Lulus',
            'Status Tracer', 'Tanggal Lapor', 'Rincian Perusahaan/Kampus/Usaha', 'Gaji / Omset', 'Linearitas',
        ]];

        foreach ($query->lazy(500) as $row) {
            $profile = $row->alumniProfile;
            $alumni = $profile?->user;
            $detail = '-';
            $income = '-';
            $linear = '-';

            if ($row->status === 'bekerja' && $row->work) {
                $detail = $row->work->position.' di '.$row->work->company_name;
                $income = $salaryLabels[$row->work->salary_range] ?? $row->work->salary_range;
                $linear = $row->work->is_linear ? 'Linear' : 'Tidak Linear';
            } elseif ($row->status === 'kuliah' && $row->study) {
                $detail = $row->study->university_name.' ('.($row->study->study_program ?? '-').')';
                $linear = $row->study->is_linear ? 'Linear' : 'Tidak Linear';
            } elseif ($row->status === 'wirausaha' && $row->entrepreneur) {
                $detail = $row->entrepreneur->business_type;
                $income = $omsetLabels[$row->entrepreneur->monthly_omset_range] ?? $row->entrepreneur->monthly_omset_range;
            } else {
                $detail = $row->notes ?? 'Mencari kerja';
            }

            $rows[] = [
                (string) $row->id,
                $alumni?->school?->name ?? '-',
                $alumni?->name ?? '-',
                $alumni?->nisn ?? '-',
                $alumni?->email ?? '-',
                $profile?->major?->name ?? '-',
                (string) ($profile?->graduation_year ?? '-'),
                $row->statusLabel(),
                $row->submitted_at?->format('d M Y, H:i') ?? '-',
                $detail,
                $income,
                $linear,
            ];
        }

        return $rows;
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @return array<int, array<int, string|int>>
     */
    protected function exportAlumniRows(User $user, array $filters): array
    {
        $effectiveSchoolId = $user->isSuperAdmin() ? $filters['school_id'] : (int) $user->school_id;
        $gradYear = $filters['graduation_year'];

        $query = AlumniProfile::with(['user.school', 'major', 'tracerSubmission'])
            ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
            ->when($gradYear > 0, fn (Builder $q) => $q->where('graduation_year', $gradYear))
            ->orderBy('school_id')
            ->orderBy('id');

        $rows = [['ID', 'Asal Sekolah', 'Nama Alumni', 'NISN', 'Email', 'Jurusan', 'Tahun Lulus', 'No. HP', 'Status Tracer']];

        foreach ($query->lazy(500) as $p) {
            $rows[] = [
                (string) $p->id,
                $p->user?->school?->name ?? '-',
                $p->user?->name ?? '-',
                $p->user?->nisn ?? '-',
                $p->user?->email ?? '-',
                $p->major?->name ?? '-',
                (string) $p->graduation_year,
                $p->phone_number ?? '-',
                $p->tracerSubmission?->statusLabel() ?? 'Belum Mengisi',
            ];
        }

        return $rows;
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @return array<int, array<int, string|int>>
     */
    protected function exportApplicationRows(User $user, array $filters): array
    {
        $effectiveSchoolId = $user->isSuperAdmin() ? $filters['school_id'] : (int) $user->school_id;
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];

        $query = JobApplication::with(['user.school', 'user.alumniProfile.major', 'jobVacancy'])
            ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
            ->when($dateFrom !== '', fn (Builder $q) => $q->where('created_at', '>=', $dateFrom.' 00:00:00'))
            ->when($dateTo !== '', fn (Builder $q) => $q->where('created_at', '<=', $dateTo.' 23:59:59'))
            ->latest('created_at')
            ->orderBy('id');

        $rows = [['ID', 'Pelamar', 'Asal Sekolah', 'Jurusan', 'Lowongan', 'Perusahaan', 'Status Seleksi', 'Catatan', 'Tanggal Lamar']];

        foreach ($query->lazy(500) as $app) {
            $rows[] = [
                (string) $app->id,
                $app->user?->name ?? '-',
                $app->user?->school?->name ?? '-',
                $app->user?->alumniProfile?->major?->name ?? '-',
                $app->jobVacancy?->title ?? '-',
                $app->jobVacancy?->company_name ?? '-',
                $app->statusLabel(),
                $app->admin_notes ?? '-',
                $app->created_at?->format('d M Y, H:i') ?? '-',
            ];
        }

        return $rows;
    }

    /**
     * @param  array{school_id: int, graduation_year: int, date_from: string, date_to: string}  $filters
     * @return array<int, array<int, string|int>>
     */
    protected function exportParticipantRows(User $user, array $filters): array
    {
        $effectiveSchoolId = $user->isSuperAdmin() ? $filters['school_id'] : (int) $user->school_id;
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];

        $query = EventParticipant::with(['user.school', 'user.alumniProfile.major', 'event'])
            ->when($effectiveSchoolId > 0, fn (Builder $q) => $q->where('school_id', $effectiveSchoolId))
            ->when($dateFrom !== '', fn (Builder $q) => $q->where('created_at', '>=', $dateFrom.' 00:00:00'))
            ->when($dateTo !== '', fn (Builder $q) => $q->where('created_at', '<=', $dateTo.' 23:59:59'))
            ->latest('created_at')
            ->orderBy('id');

        $rows = [['Kode Tiket', 'Peserta', 'Asal Sekolah', 'Jurusan', 'Kegiatan / Job Fair', 'Status Kehadiran', 'Waktu Check-in', 'Waktu Daftar']];

        foreach ($query->lazy(500) as $part) {
            $rows[] = [
                $part->ticket_code ?? '-',
                $part->user?->name ?? '-',
                $part->user?->school?->name ?? '-',
                $part->user?->alumniProfile?->major?->name ?? '-',
                $part->event?->title ?? '-',
                $part->statusLabel(),
                $part->checked_in_at?->format('d M Y, H:i') ?? '-',
                $part->created_at?->format('d M Y, H:i') ?? '-',
            ];
        }

        return $rows;
    }
}
