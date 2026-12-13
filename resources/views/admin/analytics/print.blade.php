<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-lacak.svg') }}">
    <title>Cetak Laporan Resmi BKK | Lacak.app</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: 1 }}">
    <style>
        body { font-family: 'Times New Roman', Times, serif; background: #f1f5f9; color: #0f172a; }
        .font-ui { font-family: Arial, Helvetica, sans-serif; }
        @media print {
            body { background: #ffffff !important; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none !important; border: none !important; margin: 0 !important; max-width: 100% !important; padding: 0 !important; }
        }
    </style>
</head>
@php
    $titles = [
        'summary' => 'LAPORAN REKAPITULASI KETERSERAPAN ALUMNI BKK',
        'tracer' => 'LAPORAN HASIL TRACER STUDY ALUMNI',
        'alumni' => 'LAPORAN DATA INDUK PROFIL ALUMNI',
        'applications' => 'LAPORAN PENYALURAN & LAMARAN KERJA BKK',
        'participants' => 'LAPORAN PESERTA & KEHADIRAN JOB FAIR / KEGIATAN BKK',
    ];
    $reportTitle = $titles[$type] ?? $titles['summary'];
    $kpis = $summary['kpis'];
@endphp
<body class="p-4 sm:p-8 antialiased">
    {{-- Toolbar Atas (Hilang saat cetak) --}}
    <div class="no-print font-ui max-w-5xl mx-auto mb-4 bg-white border border-slate-300 p-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('admin.analytics.index', array_filter($filters)) }}"
                class="border border-slate-300 bg-white hover:border-[#0f172a] px-3 py-1.5 font-semibold text-[#0f172a]">
                Kembali ke Analitik
            </a>
            <span class="text-[#64748b]">Jenis: <strong>{{ $reportTitle }}</strong></span>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            @if($type !== 'summary')
                @foreach([50 => '50 Baris', 100 => '100 Baris', 250 => '250 Baris', 500 => '500 Baris', 'all' => 'Semua Data'] as $lim => $limLabel)
                    <a href="{{ route('admin.analytics.print', array_merge(array_filter($filters), ['type' => $type, 'limit' => $lim])) }}"
                        class="border px-2.5 py-1.5 {{ (string) $limit === (string) $lim ? 'border-[#0f172a] bg-[#0f172a] text-white' : 'border-slate-300 bg-white text-[#475569] hover:border-[#0f172a]' }}">
                        {{ $limLabel }}
                    </a>
                @endforeach
            @endif
            <a href="{{ route('admin.analytics.export', array_merge(array_filter($filters), ['type' => $type])) }}"
                class="bg-[#16a34a] hover:bg-emerald-700 text-white px-3.5 py-1.5">
                Unduh Excel
            </a>
            <button type="button" onclick="window.print()"
                class="bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-1.5 cursor-pointer">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- Lembar Laporan Resmi Berkepala Kop --}}
    <main class="sheet max-w-5xl mx-auto bg-white border border-slate-300 shadow-lg p-8 sm:p-12 space-y-6">
        {{-- KOP SURAT RESMI: Kiri Logo BKK, Tengah Instansi, Kanan Logo Provinsi Jawa Tengah --}}
        <header class="border-b-4 border-double border-[#0f172a] pb-4">
            <div class="grid grid-cols-12 items-center gap-3">
                <div class="col-span-2 flex justify-start">
                    <img src="{{ asset('images/logo-lacak.svg') }}" alt="Logo BKK Lacak.app" class="h-20 w-20 object-contain border border-slate-200 p-1">
                </div>
                <div class="col-span-8 text-center space-y-0.5">
                    <p class="text-xs sm:text-sm font-bold uppercase tracking-wide">PEMERINTAH PROVINSI JAWA TENGAH</p>
                    <p class="text-xs sm:text-sm font-bold uppercase tracking-wide">DINAS PENDIDIKAN DAN KEBUDAYAAN</p>
                    <h1 class="text-base sm:text-lg font-extrabold uppercase tracking-tight">
                        {{ $selectedSchool ? 'BURSA KERJA KHUSUS (BKK) ' . strtoupper($selectedSchool->name) : 'BURSA KERJA KHUSUS (BKK) TERPADU | LACAK.APP' }}
                    </h1>
                    <p class="text-[11px] sm:text-xs text-slate-700">
                        {{ $selectedSchool?->address ?? 'Koordinasi Bursa Kerja Khusus SMK Wilayah Purwokerto & Jawa Tengah' }}
                        @if($selectedSchool?->email)
                            &middot; Email: {{ $selectedSchool->email }}
                        @endif
                    </p>
                </div>
                <div class="col-span-2 flex justify-end">
                    <img src="{{ asset('images/logo-jateng.png') }}" alt="Logo Provinsi Jawa Tengah" class="h-20 w-20 object-contain">
                </div>
            </div>
        </header>

        {{-- Judul Laporan & Info Filter --}}
        <section class="text-center space-y-1">
            <h2 class="text-sm sm:text-base font-bold uppercase underline underline-offset-4">{{ $reportTitle }}</h2>
            <p class="text-xs text-slate-700">
                Lingkup: {{ $selectedSchool?->name ?? 'Semua Sekolah Mitra' }}
                &middot; Angkatan: {{ $filters['graduation_year'] > 0 ? $filters['graduation_year'] : 'Semua Tahun Lulus' }}
                @if($filters['date_from'] !== '' || $filters['date_to'] !== '')
                    &middot; Periode: {{ $filters['date_from'] ?: 'Awal' }} s.d. {{ $filters['date_to'] ?: 'Sekarang' }}
                @endif
            </p>
        </section>

        {{-- Konten Laporan --}}
        @if($type === 'summary')
            <section class="space-y-5 font-ui text-xs">
                <table class="w-full border-collapse border border-slate-800">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="border border-slate-800 px-3 py-2 text-left">Indikator Kinerja BKK</th>
                            <th class="border border-slate-800 px-3 py-2 text-right">Jumlah / Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td class="border border-slate-800 px-3 py-1.5">Total Alumni Terdata</td><td class="border border-slate-800 px-3 py-1.5 text-right font-bold">{{ number_format($kpis['total_alumni']) }}</td></tr>
                        <tr><td class="border border-slate-800 px-3 py-1.5">Total Responden Tracer Study</td><td class="border border-slate-800 px-3 py-1.5 text-right font-bold">{{ number_format($kpis['total_tracers']) }} ({{ $kpis['pct_filled'] }}%)</td></tr>
                        <tr><td class="border border-slate-800 px-3 py-1.5">Alumni Bekerja / Kuliah / Wirausaha (Terserap)</td><td class="border border-slate-800 px-3 py-1.5 text-right font-bold">{{ number_format($kpis['terserap']) }} ({{ $kpis['pct_absorbed'] }}%)</td></tr>
                        <tr><td class="border border-slate-800 px-3 py-1.5">Rincian: Bekerja / Kuliah / Wirausaha / Belum Bekerja</td><td class="border border-slate-800 px-3 py-1.5 text-right">{{ number_format($kpis['bekerja']) }} / {{ number_format($kpis['kuliah']) }} / {{ number_format($kpis['wirausaha']) }} / {{ number_format($kpis['belum_bekerja']) }}</td></tr>
                        <tr><td class="border border-slate-800 px-3 py-1.5">Linearitas Bidang Kerja &amp; Studi dengan Jurusan</td><td class="border border-slate-800 px-3 py-1.5 text-right font-bold">{{ number_format($kpis['linear_total']) }} ({{ $kpis['pct_linear'] }}%)</td></tr>
                        <tr><td class="border border-slate-800 px-3 py-1.5">Total Lamaran Kerja Masuk / Diterima</td><td class="border border-slate-800 px-3 py-1.5 text-right">{{ number_format($kpis['apps_total']) }} / {{ number_format($kpis['apps_accepted']) }}</td></tr>
                        <tr><td class="border border-slate-800 px-3 py-1.5">Total Peserta Job Fair &amp; Kegiatan / Hadir Check-in</td><td class="border border-slate-800 px-3 py-1.5 text-right">{{ number_format($kpis['events_total']) }} / {{ number_format($kpis['events_attended']) }}</td></tr>
                    </tbody>
                </table>

                @if($summary['schoolStats']->isNotEmpty())
                    <div>
                        <p class="font-bold mb-1.5">Rekap Keterserapan per Sekolah:</p>
                        <table class="w-full border-collapse border border-slate-800">
                            <thead>
                                <tr class="bg-slate-100">
                                    <th class="border border-slate-800 px-2.5 py-1.5 text-left">Kode</th>
                                    <th class="border border-slate-800 px-2.5 py-1.5 text-left">Nama Sekolah</th>
                                    <th class="border border-slate-800 px-2.5 py-1.5 text-right">Alumni</th>
                                    <th class="border border-slate-800 px-2.5 py-1.5 text-right">Tracer</th>
                                    <th class="border border-slate-800 px-2.5 py-1.5 text-right">Terserap</th>
                                    <th class="border border-slate-800 px-2.5 py-1.5 text-right">% Serap</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($summary['schoolStats'] as $s)
                                    <tr>
                                        <td class="border border-slate-800 px-2.5 py-1.5 font-mono">{{ $s['code'] }}</td>
                                        <td class="border border-slate-800 px-2.5 py-1.5">{{ $s['name'] }}</td>
                                        <td class="border border-slate-800 px-2.5 py-1.5 text-right">{{ number_format($s['alumni']) }}</td>
                                        <td class="border border-slate-800 px-2.5 py-1.5 text-right">{{ number_format($s['tracers']) }}</td>
                                        <td class="border border-slate-800 px-2.5 py-1.5 text-right font-bold">{{ number_format($s['terserap']) }}</td>
                                        <td class="border border-slate-800 px-2.5 py-1.5 text-right font-bold">{{ $s['pct_serapan'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @else
            <section class="font-ui text-[11px] space-y-2">
                <p class="text-slate-600">
                    @if($limit === 'all')
                        Menampilkan seluruh data sesuai filter ({{ number_format($records->count()) }} baris tercetak).
                    @else
                        Menampilkan maksimal {{ $limit }} data terbaru sesuai filter (total {{ number_format($records->count()) }} baris tercetak).
                    @endif
                </p>
                <table class="w-full border-collapse border border-slate-800">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="border border-slate-800 px-2 py-1.5 text-center w-8">No</th>
                            @if($type === 'tracer')
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Nama &amp; Sekolah</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Jurusan / Lulus</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Status</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Rincian</th>
                            @elseif($type === 'alumni')
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Nama &amp; NISN</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Asal Sekolah</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Jurusan / Lulus</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Status Tracer</th>
                            @elseif($type === 'applications')
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Pelamar &amp; Sekolah</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Lowongan &amp; Mitra</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Status</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Tanggal</th>
                            @else
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Kode Tiket</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Peserta &amp; Sekolah</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Kegiatan</th>
                                <th class="border border-slate-800 px-2 py-1.5 text-left">Status Kehadiran</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $idx => $rec)
                            <tr>
                                <td class="border border-slate-800 px-2 py-1 text-center">{{ $idx + 1 }}</td>
                                @if($type === 'tracer')
                                    <td class="border border-slate-800 px-2 py-1"><strong>{{ $rec->alumniProfile?->user?->name }}</strong><br>{{ $rec->alumniProfile?->user?->school?->code }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->alumniProfile?->major?->code ?? '-' }} ({{ $rec->alumniProfile?->graduation_year }})</td>
                                    <td class="border border-slate-800 px-2 py-1 font-bold">{{ $rec->statusLabel() }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->work?->company_name ?? $rec->study?->university_name ?? $rec->entrepreneur?->business_type ?? ($rec->notes ?? '-') }}</td>
                                @elseif($type === 'alumni')
                                    <td class="border border-slate-800 px-2 py-1"><strong>{{ $rec->user?->name }}</strong><br>{{ $rec->user?->nisn ?? '-' }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->user?->school?->name ?? '-' }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->major?->name ?? '-' }} ({{ $rec->graduation_year }})</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->tracerSubmission?->statusLabel() ?? 'Belum Mengisi' }}</td>
                                @elseif($type === 'applications')
                                    <td class="border border-slate-800 px-2 py-1"><strong>{{ $rec->user?->name }}</strong><br>{{ $rec->user?->school?->code }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->jobVacancy?->title }}<br>{{ $rec->jobVacancy?->company_name }}</td>
                                    <td class="border border-slate-800 px-2 py-1 font-bold">{{ $rec->statusLabel() }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->created_at?->format('d/m/Y') }}</td>
                                @else
                                    <td class="border border-slate-800 px-2 py-1 font-mono font-bold">{{ $rec->ticket_code ?? '-' }}</td>
                                    <td class="border border-slate-800 px-2 py-1"><strong>{{ $rec->user?->name }}</strong><br>{{ $rec->user?->school?->code }}</td>
                                    <td class="border border-slate-800 px-2 py-1">{{ $rec->event?->title }}</td>
                                    <td class="border border-slate-800 px-2 py-1 font-bold">{{ $rec->statusLabel() }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="5" class="border border-slate-800 px-3 py-4 text-center">Tidak ada data untuk filter terpilih.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endif

        {{-- Tanda Tangan Pengesahan --}}
        <footer class="pt-6 grid grid-cols-2 gap-8 text-xs">
            <div></div>
            <div class="text-center space-y-16">
                <div>
                    <p>Purwokerto, {{ now()->translatedFormat('d F Y') }}</p>
                    <p class="font-bold mt-0.5">{{ $selectedSchool ? 'Ketua BKK ' . $selectedSchool->name : 'Koordinator BKK Pusat Lacak.app' }}</p>
                </div>
                <div>
                    <p class="font-bold underline underline-offset-4">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-slate-600">{{ auth()->user()->roleLabel() }}</p>
                </div>
            </div>
        </footer>
    </main>
</body>
</html>
