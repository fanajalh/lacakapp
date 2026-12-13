@extends('layouts.dashboard')

@section('title', 'Pusat Analitik & Ekspor Laporan | Lacak.app Admin')
@section('page_title', 'Pusat Analitik & Ekspor Laporan Resmi')

@section('content')
@php
    $kpis = $report['kpis'];
    $queryParams = array_filter([
        'school_id' => auth()->user()->isSuperAdmin() && $filters['school_id'] > 0 ? $filters['school_id'] : null,
        'graduation_year' => $filters['graduation_year'] > 0 ? $filters['graduation_year'] : null,
        'date_from' => $filters['date_from'] !== '' ? $filters['date_from'] : null,
        'date_to' => $filters['date_to'] !== '' ? $filters['date_to'] : null,
    ], fn ($v) => $v !== null);
@endphp

<div class="space-y-5">
    {{-- Filter Analitik --}}
    <div class="bg-white border border-slate-300 divide-y divide-slate-200">
        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Analitik &amp; Pelaporan BKK</p>
                <h2 class="text-sm font-bold text-[#0f172a]">Ringkasan Data, Ekspor Excel &amp; Cetak Laporan Berkepala Kop Resmi</h2>
            </div>
            <a href="{{ route('admin.analytics.print', $queryParams + ['type' => 'summary']) }}" target="_blank" data-no-spa
                class="inline-flex items-center gap-2 bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-bold transition">
                <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                <span>Cetak / PDF Kop Resmi</span>
            </a>
        </div>

        <form method="GET" action="{{ route('admin.analytics.index') }}" class="p-4 bg-[#fafbfc] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @if(auth()->user()->isSuperAdmin())
                <div>
                    <label class="block text-[11px] font-bold text-[#0f172a] mb-1">Sekolah</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="$filters['school_id'] > 0 ? (string) $filters['school_id'] : ''"
                        placeholder="Semua Sekolah Mitra"
                        :options="$schools->pluck('name', 'id')->all()"
                        :auto-submit="true"
                        size="sm"
                    />
                </div>
            @endif
            <div>
                <label class="block text-[11px] font-bold text-[#0f172a] mb-1">Tahun Lulus</label>
                <x-ui.dropdown-select
                    name="graduation_year"
                    :value="$filters['graduation_year'] > 0 ? (string) $filters['graduation_year'] : ''"
                    placeholder="Semua Angkatan"
                    :options="collect($years)->mapWithKeys(fn ($y) => [$y => 'Lulus ' . $y])->all()"
                    :auto-submit="true"
                    size="sm"
                />
            </div>
            <div>
                <label class="block text-[11px] font-bold text-[#0f172a] mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                    class="w-full border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-[#0f172a] mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                    class="w-full border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-1.5 text-xs font-bold transition cursor-pointer">
                    Terapkan Filter
                </button>
                @if(!empty($queryParams))
                    <a href="{{ route('admin.analytics.index') }}" class="border border-slate-300 bg-white hover:border-[#0f172a] px-3 py-1.5 text-xs font-semibold text-[#475569]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- KPI Ringkas --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 bg-slate-300 border border-slate-300 gap-px">
        <div class="bg-white p-4">
            <p class="text-[11px] text-[#64748b]">Total Alumni</p>
            <p class="text-xl font-extrabold text-[#0f172a] tabular-nums mt-1">{{ number_format($kpis['total_alumni']) }}</p>
        </div>
        <div class="bg-white p-4">
            <p class="text-[11px] text-[#64748b]">Isi Tracer</p>
            <p class="text-xl font-extrabold text-[#0084f4] tabular-nums mt-1">{{ number_format($kpis['total_tracers']) }}</p>
            <p class="text-[10px] text-[#64748b]">{{ $kpis['pct_filled'] }}% responden</p>
        </div>
        <div class="bg-white p-4">
            <p class="text-[11px] text-[#64748b]">Terserap</p>
            <p class="text-xl font-extrabold text-[#16a34a] tabular-nums mt-1">{{ number_format($kpis['terserap']) }}</p>
            <p class="text-[10px] text-[#64748b]">{{ $kpis['pct_absorbed'] }}% dari tracer</p>
        </div>
        <div class="bg-white p-4">
            <p class="text-[11px] text-[#64748b]">Linearitas</p>
            <p class="text-xl font-extrabold text-violet-700 tabular-nums mt-1">{{ $kpis['pct_linear'] }}%</p>
            <p class="text-[10px] text-[#64748b]">{{ number_format($kpis['linear_total']) }} sesuai jurusan</p>
        </div>
        <div class="bg-white p-4">
            <p class="text-[11px] text-[#64748b]">Lamaran Kerja</p>
            <p class="text-xl font-extrabold text-[#0f172a] tabular-nums mt-1">{{ number_format($kpis['apps_total']) }}</p>
            <p class="text-[10px] text-[#16a34a]">{{ number_format($kpis['apps_accepted']) }} diterima</p>
        </div>
        <div class="bg-white p-4">
            <p class="text-[11px] text-[#64748b]">Peserta Job Fair</p>
            <p class="text-xl font-extrabold text-[#0f172a] tabular-nums mt-1">{{ number_format($kpis['events_total']) }}</p>
            <p class="text-[10px] text-[#0084f4]">{{ number_format($kpis['events_attended']) }} hadir scan QR</p>
        </div>
    </div>

    {{-- Panel Ekspor Laporan Berkepala Kop --}}
    <div class="bg-white border border-slate-300">
        <div class="px-5 py-4 border-b border-slate-200 bg-[#fafbfc] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-[#0f172a]">Paket Ekspor &amp; Cetak Laporan Resmi (Kop BKK + Logo Jawa Tengah)</h3>
                <p class="text-xs text-[#64748b]">Semua unduhan Excel maupun halaman Cetak/PDF sudah dilengkapi kop resmi dengan Logo BKK di kiri dan Logo Jawa Tengah di kanan.</p>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 bg-slate-300 gap-px">
            @foreach([
                ['type' => 'summary', 'title' => 'Rekap Keterserapan', 'desc' => 'Ringkasan serapan per sekolah & jurusan.'],
                ['type' => 'tracer', 'title' => 'Laporan Tracer Study', 'desc' => 'Data lengkap bekerja, kuliah & wirausaha.'],
                ['type' => 'alumni', 'title' => 'Master Data Alumni', 'desc' => 'Biodata alumni, NISN, sekolah & jurusan.'],
                ['type' => 'applications', 'title' => 'Rekap Lamaran Kerja', 'desc' => 'Pelamar BKK, HRD & status penerimaan.'],
                ['type' => 'participants', 'title' => 'Peserta Job Fair & Event', 'desc' => 'Daftar peserta, tiket & absensi QR.'],
            ] as $exp)
                <div class="bg-white p-4 flex flex-col justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-[#0f172a]">{{ $exp['title'] }}</p>
                        <p class="text-[11px] text-[#64748b] mt-1 leading-relaxed">{{ $exp['desc'] }}</p>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs font-semibold">
                        <a href="{{ route('admin.analytics.export', $queryParams + ['type' => $exp['type']]) }}" download data-download data-no-spa
                            class="flex-1 inline-flex items-center justify-center gap-1 bg-[#16a34a] hover:bg-emerald-700 text-white px-2.5 py-2 transition">
                            <i data-lucide="download" class="h-3.5 w-3.5"></i>
                            <span>Excel</span>
                        </a>
                        <a href="{{ route('admin.analytics.print', $queryParams + ['type' => $exp['type']]) }}" target="_blank" data-no-spa
                            class="flex-1 inline-flex items-center justify-center gap-1 border border-slate-300 bg-[#fafbfc] hover:border-[#0084f4] hover:text-[#0084f4] text-[#0f172a] px-2.5 py-2 transition">
                            <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                            <span>Cetak/PDF</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Grafik & Top Perusahaan/Kampus --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-6 bg-white border border-slate-300">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-[#fafbfc]">
                <h3 class="text-sm font-bold text-[#0f172a]">Proporsi Status Lulusan (Hasil Filter)</h3>
            </div>
            <div class="p-5 h-64"><canvas id="analyticsStatusChart"></canvas></div>
        </div>
        <div class="lg:col-span-6 bg-white border border-slate-300">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-[#fafbfc]">
                <h3 class="text-sm font-bold text-[#0f172a]">Sebaran Gaji Alumni Bekerja</h3>
            </div>
            <div class="p-5 h-64"><canvas id="analyticsSalaryChart"></canvas></div>
        </div>
    </div>

    {{-- Tabel Rekap Sekolah & Jurusan --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        @if($report['schoolStats']->isNotEmpty())
            <div class="xl:col-span-6 bg-white border border-slate-300">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-[#fafbfc]">
                    <h3 class="text-sm font-bold text-[#0f172a]">Rekapitulasi per Sekolah Mitra</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-[#fafbfc] font-bold uppercase text-[#64748b]">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Sekolah</th>
                                <th class="px-4 py-2.5 text-right">Alumni</th>
                                <th class="px-4 py-2.5 text-right">Tracer</th>
                                <th class="px-4 py-2.5 text-right">Terserap</th>
                                <th class="px-4 py-2.5 text-right">% Serap</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($report['schoolStats'] as $s)
                                <tr class="hover:bg-[#fafbfc]">
                                    <td class="px-4 py-2.5">
                                        <span class="font-mono font-bold text-[#0084f4]">{{ $s['code'] }}</span>
                                        <span class="font-semibold text-[#0f172a] ml-1">{{ $s['name'] }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($s['alumni']) }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($s['tracers']) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-[#16a34a] tabular-nums">{{ number_format($s['terserap']) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold tabular-nums">{{ $s['pct_serapan'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="{{ $report['schoolStats']->isNotEmpty() ? 'xl:col-span-6' : 'xl:col-span-12' }} bg-white border border-slate-300">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-[#fafbfc]">
                <h3 class="text-sm font-bold text-[#0f172a]">Rekap Top Jurusan Terdaftar</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-[#fafbfc] font-bold uppercase text-[#64748b]">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Jurusan &amp; Sekolah</th>
                            <th class="px-4 py-2.5 text-right">Alumni</th>
                            <th class="px-4 py-2.5 text-right">Tracer</th>
                            <th class="px-4 py-2.5 text-right">Terserap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($report['majorStats'] as $m)
                            <tr class="hover:bg-[#fafbfc]">
                                <td class="px-4 py-2.5">
                                    <span class="font-mono font-bold text-[#0084f4]">{{ $m->school_code }}</span>
                                    <span class="font-semibold text-[#0f172a] ml-1">{{ $m->code }} &middot; {{ $m->name }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($m->alumni_count) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($m->tracer_count) }}</td>
                                <td class="px-4 py-2.5 text-right font-bold text-[#16a34a] tabular-nums">{{ number_format($m->terserap_count) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-[#64748b]">Belum ada data jurusan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const bootAnalyticsCharts = () => {
        if (typeof Chart === 'undefined') return;
        ['analyticsStatusChart', 'analyticsSalaryChart'].forEach((id) => {
            const c = document.getElementById(id);
            if (c) Chart.getChart(c)?.destroy();
        });

        const statusCtx = document.getElementById('analyticsStatusChart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Bekerja', 'Kuliah', 'Wirausaha', 'Belum Bekerja'],
                    datasets: [{
                        data: [{{ $kpis['bekerja'] }}, {{ $kpis['kuliah'] }}, {{ $kpis['wirausaha'] }}, {{ $kpis['belum_bekerja'] }}],
                        backgroundColor: ['#16a34a', '#0084f4', '#7c3aed', '#f59e0b'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, cutout: '65%' }
            });
        }

        const salaryCtx = document.getElementById('analyticsSalaryChart');
        if (salaryCtx) {
            const sal = @json($report['salaryStats']);
            new Chart(salaryCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(sal),
                    datasets: [{
                        label: 'Alumni Bekerja',
                        data: Object.values(sal),
                        backgroundColor: '#0f172a',
                        maxBarThickness: 38,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAnalyticsCharts, { once: true });
    } else {
        bootAnalyticsCharts();
    }
})();
</script>
@endsection
