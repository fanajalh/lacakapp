@extends('layouts.dashboard')

@section('title', 'Dashboard Admin — Lacak.app')
@section('page_title', $isSuper ? 'Analitik Global BKK Pusat' : 'Analitik BKK ' . (auth()->user()->school?->name ?? ''))

@section('content')
@php
    $tracerRawTotal = array_sum($keterserapan);
    $tracerTotal = max($tracerRawTotal, 1);
    $terserapCount = ($keterserapan['Bekerja'] ?? 0) + ($keterserapan['Kuliah'] ?? 0) + ($keterserapan['Wirausaha'] ?? 0);
    $terserapPct = $tracerRawTotal > 0 ? (int) round(($terserapCount / $tracerRawTotal) * 100) : 0;
    $trendTotal14d = array_sum($trendTracer);
@endphp

<div class="space-y-6">
    {{-- Row 1: 8 Col Kotak Header + Serapan Bar | 4 Col KPI Cells --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <div class="lg:col-span-8 bg-white border border-slate-300 flex flex-col justify-between">
            <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
                <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
            </div>

            <div class="p-6 space-y-5 flex-1 flex flex-col justify-between">
                <div class="space-y-2">
                    <span class="inline-block bg-[#f2f6fb] border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">
                        {{ $isSuper ? 'Super Admin Pusat' : 'Admin BKK Sekolah' }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0f172a]">
                        {{ $isSuper ? 'Analitik Global BKK Multi-Sekolah' : 'Panel BKK ' . (auth()->user()->school?->name ?? '') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#64748b]">
                        {{ $isSuper ? 'Pantau performa seluruh SMK mitra, sebaran Tracer Study, dan publikasikan lowongan kerja tingkat pusat.' : 'Kelola alumni, lowongan kerja, lamaran CV, kegiatan, dan laporan Tracer Study sekolah Anda.' }}
                    </p>
                </div>

                <div class="space-y-2.5 border border-slate-300 bg-[#fafbfc] p-4">
                    <p class="text-xs font-bold text-[#0f172a]">Sebaran Keterserapan Tracer Study</p>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach($keterserapan as $lbl => $cnt)
                            @php
                                $pct = (int) round(($cnt / $tracerTotal) * 100);
                                $barColor = match($lbl) {
                                    'Bekerja' => 'bg-[#16a34a]',
                                    'Kuliah' => 'bg-[#0084f4]',
                                    'Wirausaha' => 'bg-violet-500',
                                    default => 'bg-amber-400',
                                };
                            @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-[#0f172a]">{{ $lbl }}</span>
                                    <span class="text-[#64748b] tabular-nums">{{ $cnt }} ({{ $pct }}%)</span>
                                </div>
                                <div class="h-1.5 w-full bg-slate-200 overflow-hidden">
                                    <div class="h-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-300 grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-slate-300">
                <a href="{{ route('admin.tracers.index') }}" class="p-4 hover:bg-[#fafbfc] flex items-center justify-between gap-3 transition group">
                    <div>
                        <p class="text-xs font-bold text-[#0f172a] group-hover:text-[#0084f4] transition">Laporan Tracer Study</p>
                        <p class="text-[11px] text-[#64748b] mt-0.5">Filter &amp; unduh Excel (.xlsx)</p>
                    </div>
                    <span class="h-8 w-8 border border-slate-300 bg-white text-[#16a34a] flex items-center justify-center shrink-0">
                        <i data-lucide="download" class="h-3.5 w-3.5"></i>
                    </span>
                </a>
                <a href="{{ route('admin.applications.index') }}" class="p-4 hover:bg-[#fafbfc] flex items-center justify-between gap-3 transition group">
                    <div>
                        <p class="text-xs font-bold text-[#0f172a] group-hover:text-[#0084f4] transition">Review Lamaran Masuk</p>
                        <p class="text-[11px] text-[#64748b] mt-0.5">Periksa CV &amp; update status tracking</p>
                    </div>
                    <span class="h-8 w-8 border border-slate-300 bg-white text-[#0084f4] flex items-center justify-center shrink-0">
                        <i data-lucide="file-check-2" class="h-3.5 w-3.5"></i>
                    </span>
                </a>
            </div>
        </div>

        <div class="lg:col-span-4 bg-white border border-slate-300 divide-y divide-slate-300 flex flex-col">
            @if($isSuper)
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Sekolah Terdaftar</p>
                        <p class="text-2xl font-bold text-[#0f172a] tabular-nums mt-0.5">{{ number_format($kpis['total_schools']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#0084f4] flex items-center justify-center"><i data-lucide="building-2" class="h-4 w-4"></i></span>
                </div>
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Total Pengguna</p>
                        <p class="text-2xl font-bold text-[#0f172a] tabular-nums mt-0.5">{{ number_format($kpis['total_users']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#0f172a] flex items-center justify-center"><i data-lucide="users" class="h-4 w-4"></i></span>
                </div>
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Total Alumni (Global)</p>
                        <p class="text-2xl font-bold text-[#0f172a] tabular-nums mt-0.5">{{ number_format($kpis['total_alumni']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#16a34a] flex items-center justify-center"><i data-lucide="graduation-cap" class="h-4 w-4"></i></span>
                </div>
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Tracer Masuk (Global)</p>
                        <p class="text-2xl font-bold text-[#0084f4] tabular-nums mt-0.5">{{ number_format($kpis['tracer_masuk']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#0084f4] flex items-center justify-center"><i data-lucide="bar-chart-3" class="h-4 w-4"></i></span>
                </div>
            @else
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Alumni Terdaftar</p>
                        <p class="text-2xl font-bold text-[#0f172a] tabular-nums mt-0.5">{{ number_format($kpis['total_alumni']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#0f172a] flex items-center justify-center"><i data-lucide="graduation-cap" class="h-4 w-4"></i></span>
                </div>
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Tracer Study Masuk</p>
                        <p class="text-2xl font-bold text-[#0084f4] tabular-nums mt-0.5">{{ number_format($kpis['tracer_masuk']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#0084f4] flex items-center justify-center"><i data-lucide="bar-chart-3" class="h-4 w-4"></i></span>
                </div>
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Loker BKK Aktif</p>
                        <p class="text-2xl font-bold text-[#16a34a] tabular-nums mt-0.5">{{ number_format($kpis['loker_aktif']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#16a34a] flex items-center justify-center"><i data-lucide="briefcase" class="h-4 w-4"></i></span>
                </div>
                <div class="flex-1 p-5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-[#64748b]">Event &amp; Pelatihan Aktif</p>
                        <p class="text-2xl font-bold text-[#0f172a] tabular-nums mt-0.5">{{ number_format($kpis['event_aktif']) }}</p>
                    </div>
                    <span class="h-9 w-9 border border-slate-300 bg-[#fafbfc] text-[#0f172a] flex items-center justify-center"><i data-lucide="calendar" class="h-4 w-4"></i></span>
                </div>
            @endif
        </div>
    </div>

    {{-- Row 2: Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        @if($isSuper)
            <div class="lg:col-span-12 bg-white border border-slate-300">
                <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#0f172a]">Top 10 Performa Sekolah</h2>
                        <p class="text-[11px] text-[#64748b] mt-0.5">Jumlah pengisian Tracer Study terbanyak lintas SMK mitra</p>
                    </div>
                    <span class="border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-bold text-[#0084f4]">Agregat Lintas SMK</span>
                </div>
                <div class="p-6 h-64"><canvas id="topSchoolsChart"></canvas></div>
            </div>
        @endif

        <div class="lg:col-span-8 bg-white border border-slate-300 flex flex-col">
            <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-[#0f172a]">
                        {{ $isSuper ? 'Tren Pengisian Tracer Global' : 'Tren Aktivitas Alumni Sekolah' }}
                    </h2>
                    <p class="text-[11px] text-[#64748b] mt-0.5">Rekap harian 14 hari terakhir</p>
                </div>
                @if($isSuper)
                    <div class="inline-flex items-center gap-2 border border-slate-300 bg-white px-3 py-1.5 text-xs">
                        <span class="h-2.5 w-2.5 bg-[#0084f4]"></span>
                        <span class="text-[#64748b]">Tracer Masuk:</span>
                        <span class="font-extrabold text-[#0f172a] tabular-nums">{{ number_format($trendTotal14d) }}</span>
                    </div>
                @else
                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-[#475569]">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 bg-[#0084f4]"></span>Tracer</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 bg-[#0f172a]"></span>Lamaran</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 bg-[#16a34a]"></span>Event</span>
                    </div>
                @endif
            </div>
            <div class="p-6 flex-1 min-h-[280px]"><canvas id="trendChart"></canvas></div>
        </div>

        <div class="lg:col-span-4 bg-white border border-slate-300 flex flex-col justify-between">
            <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#0f172a]">Proporsi Keterserapan</h2>
                    <p class="text-[11px] text-[#64748b] mt-0.5">Distribusi status alumni</p>
                </div>
                <span class="border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-bold text-[#0f172a] tabular-nums">
                    {{ number_format($tracerRawTotal) }} data
                </span>
            </div>

            <div class="p-6 flex items-center justify-center">
                <div class="relative h-52 w-52">
                    <canvas id="donutChart"></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-2xl font-extrabold text-[#0f172a] tabular-nums leading-none">{{ $terserapPct }}%</span>
                        <span class="mt-1 text-[10px] font-bold uppercase tracking-wider text-[#64748b]">Terserap</span>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-300 grid grid-cols-2 bg-slate-300 gap-px">
                @foreach($keterserapan as $lbl => $cnt)
                    @php
                        $pct = $tracerRawTotal > 0 ? (int) round(($cnt / $tracerRawTotal) * 100) : 0;
                        $dotColor = match($lbl) {
                            'Bekerja' => 'bg-[#16a34a]',
                            'Kuliah' => 'bg-[#0084f4]',
                            'Wirausaha' => 'bg-[#7c3aed]',
                            default => 'bg-[#f59e0b]',
                        };
                    @endphp
                    <div class="bg-white px-4 py-3 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="h-2.5 w-2.5 shrink-0 {{ $dotColor }}"></span>
                            <span class="text-xs font-semibold text-[#0f172a] truncate">{{ $lbl }}</span>
                        </div>
                        <div class="text-right shrink-0 tabular-nums">
                            <span class="text-xs font-bold text-[#0f172a]">{{ $cnt }}</span>
                            <span class="text-[10px] text-[#64748b] ml-0.5">({{ $pct }}%)</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if(!$isSuper)
            <div class="lg:col-span-12 bg-white border border-slate-300">
                <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#0f172a]">Distribusi Rentang Gaji Alumni</h2>
                        <p class="text-[11px] text-[#64748b] mt-0.5">Khusus responden berstatus Bekerja</p>
                    </div>
                    <span class="border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-bold text-[#16a34a]">Status Bekerja</span>
                </div>
                <div class="p-6 h-60"><canvas id="salaryChart"></canvas></div>
            </div>
        @endif
    </div>
</div>

<script>
(function () {
    const initDashboardCharts = () => {
        if (typeof Chart === 'undefined') {
            return;
        }

        ['donutChart', 'topSchoolsChart', 'trendChart', 'salaryChart'].forEach((id) => {
            const canvas = document.getElementById(id);
            if (canvas) {
                Chart.getChart(canvas)?.destroy();
            }
        });

        Chart.defaults.font.family = '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
        Chart.defaults.color = '#64748b';

    const tooltipStyle = {
        backgroundColor: '#0f172a',
        titleColor: '#ffffff',
        bodyColor: '#e2e8f0',
        borderColor: '#334155',
        borderWidth: 1,
        padding: 10,
        cornerRadius: 0,
        displayColors: true,
        boxPadding: 4,
    };

    const dates = @json($dates);
    const keterserapan = @json($keterserapan);

    new Chart(document.getElementById('donutChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(keterserapan),
            datasets: [{
                data: Object.values(keterserapan),
                backgroundColor: ['#16a34a', '#0084f4', '#7c3aed', '#f59e0b'],
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...tooltipStyle,
                    callbacks: {
                        label: (ctx) => {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0) || 1;
                            const pct = Math.round((ctx.parsed / total) * 100);
                            return ` ${ctx.label}: ${ctx.parsed} alumni (${pct}%)`;
                        }
                    }
                }
            }
        }
    });

    @if($isSuper)
        const topSchools = @json($topSchools);
        new Chart(document.getElementById('topSchoolsChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(topSchools),
                datasets: [{
                    label: 'Tracer Masuk',
                    data: Object.values(topSchools),
                    backgroundColor: '#0084f4',
                    hoverBackgroundColor: '#0267c1',
                    maxBarThickness: 26,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: tooltipStyle,
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#e2e8f0', tickLength: 0 },
                        ticks: { precision: 0, font: { size: 11 } }
                    },
                    y: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: { color: '#0f172a', font: { size: 11, weight: '600' } }
                    }
                }
            }
        });

        const trendCtx = document.getElementById('trendChart').getContext('2d');
        const trendGradient = trendCtx.createLinearGradient(0, 0, 0, 260);
        trendGradient.addColorStop(0, 'rgba(0, 132, 244, 0.24)');
        trendGradient.addColorStop(1, 'rgba(0, 132, 244, 0.0)');
        const trendData = @json($trendTracer);
        const maxVal = Math.max(...trendData, 1);

        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Tracer Masuk',
                    data: trendData,
                    borderColor: '#0084f4',
                    borderWidth: 2.5,
                    backgroundColor: trendGradient,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3.5,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#0084f4',
                    pointBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: tooltipStyle,
                },
                scales: {
                    x: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 7,
                            font: { size: 11 },
                            padding: 6,
                        }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: maxVal + 1,
                        border: { display: false },
                        grid: { color: '#e2e8f0', tickLength: 0 },
                        ticks: { precision: 0, font: { size: 11 }, padding: 8 }
                    }
                }
            }
        });
    @else
        const trendCtx = document.getElementById('trendChart').getContext('2d');
        const trendGradient = trendCtx.createLinearGradient(0, 0, 0, 260);
        trendGradient.addColorStop(0, 'rgba(0, 132, 244, 0.16)');
        trendGradient.addColorStop(1, 'rgba(0, 132, 244, 0.0)');
        const tTracer = @json($trendTracer);
        const tLamaran = @json($trendLamaran);
        const tEvent = @json($trendEvent);
        const maxVal = Math.max(...tTracer, ...tLamaran, ...tEvent, 1);

        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Tracer Study',
                        data: tTracer,
                        borderColor: '#0084f4',
                        backgroundColor: trendGradient,
                        fill: true,
                        borderWidth: 2.5,
                        tension: 0.4,
                        pointRadius: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#0084f4',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Lamaran Kerja',
                        data: tLamaran,
                        borderColor: '#0f172a',
                        borderWidth: 2,
                        tension: 0.4,
                        pointRadius: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#0f172a',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Pendaftaran Event',
                        data: tEvent,
                        borderColor: '#16a34a',
                        borderWidth: 2,
                        tension: 0.4,
                        pointRadius: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#16a34a',
                        pointBorderWidth: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: tooltipStyle,
                },
                scales: {
                    x: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 7, font: { size: 11 }, padding: 6 }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: maxVal + 1,
                        border: { display: false },
                        grid: { color: '#e2e8f0', tickLength: 0 },
                        ticks: { precision: 0, font: { size: 11 }, padding: 8 }
                    }
                }
            }
        });

        const salary = @json($salaryChart);
        new Chart(document.getElementById('salaryChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(salary),
                datasets: [{
                    label: 'Jumlah Alumni',
                    data: Object.values(salary),
                    backgroundColor: '#0f172a',
                    hoverBackgroundColor: '#0084f4',
                    maxBarThickness: 42,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: tooltipStyle,
                },
                scales: {
                    x: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: { color: '#0f172a', font: { size: 11, weight: '600' } }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#e2e8f0', tickLength: 0 },
                        ticks: { precision: 0, font: { size: 11 }, padding: 8 }
                    }
                }
            }
        });
    @endif
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboardCharts, { once: true });
    } else {
        initDashboardCharts();
    }
})();
</script>
@endsection
