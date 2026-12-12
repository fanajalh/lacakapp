@extends('layouts.app')

@section('title', $job->title . ' | ' . $job->company_name . ' | Lowongan Kerja Lacak.app')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($job->description), 155))
@section('og_type', 'article')
@section('og_image', !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg'))

@push('head')
    @php
        $jobSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $job->title,
            'description' => $job->description,
            'datePosted' => $job->created_at?->toIso8601String(),
            'validThrough' => $job->expires_at?->endOfDay()->toIso8601String(),
            'hiringOrganization' => [
                '@type' => 'Organization',
                'name' => $job->company_name,
            ],
            'jobLocation' => [
                '@type' => 'Place',
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $job->location ?: 'Indonesia',
                    'addressCountry' => 'ID',
                ],
            ],
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($jobSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@php
    $reqLines = collect(preg_split('/\r\n|\r|\n/', (string) $job->requirements))
        ->map(fn ($line) => ltrim(trim($line), "-•* "))
        ->filter()
        ->values();
    $makeInitials = static function (string $name): string {
        $clean = trim(preg_replace('/^(PT|CV|UD|PD|Yayasan)\s+/i', '', $name));
        $words = preg_split('/\s+/', $clean, -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        return strtoupper(substr($clean ?: $name, 0, 2));
    };
    $companyInitials = $makeInitials($job->company_name);
    $cleanLoc = trim(preg_replace('/\s*(&\s*Sekitarnya|\/\s*(Hybrid|Remote|WFO|WFH))/i', '', (string) ($job->location ?? '')));
    $mapQuery = urlencode($cleanLoc !== '' ? $cleanLoc . ', Indonesia' : ($job->school?->address ?: 'Purwokerto, Jawa Tengah'));
@endphp

<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8" x-data="{ copied: false, openGuide: true }">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300 bg-white">
        {{-- 6-Color Segmented Bar --}}
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        {{-- 1. Top Header Band (Breadcrumb + Identity + Share + Quick-Meta Strip) --}}
        <div class="border-b border-slate-300 bg-white">
            <div class="px-6 sm:px-10 pt-6 pb-6">
                {{-- Breadcrumb --}}
                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs text-[#64748b] mb-5">
                    <a href="{{ route('home') }}" class="hover:text-[#0084f4] transition">Beranda</a>
                    <span>&rsaquo;</span>
                    <a href="{{ route('public.jobs.index') }}" class="hover:text-[#0084f4] transition">Lowongan Kerja</a>
                    <span>&rsaquo;</span>
                    <span class="font-bold text-[#0f172a]">Detail Lowongan</span>
                </nav>

                {{-- Title Row --}}
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-block border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-[#16a34a]">
                            {{ $job->school?->code ?? 'BKK PUSAT' }} &middot; {{ $job->created_at->format('Y') }}
                        </span>

                        <div class="relative shrink-0">
                            <button type="button"
                                @click="navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                                title="Bagikan tautan lowongan"
                                class="inline-flex h-9 items-center gap-1.5 border border-slate-300 bg-white px-3 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                <i data-lucide="share-2" class="h-3.5 w-3.5"></i>
                                <span>Bagikan</span>
                            </button>
                            <span x-show="copied" x-cloak class="absolute right-0 mt-1.5 whitespace-nowrap bg-[#0f172a] text-white text-[11px] font-semibold px-2.5 py-1 z-10">
                                Link disalin!
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 min-w-0">
                        <div class="h-14 w-14 sm:h-16 sm:w-16 shrink-0 border border-slate-300 bg-[#fafbfc] flex items-center justify-center text-base sm:text-lg font-extrabold tracking-tight text-[#0084f4]">
                            {{ $companyInitials }}
                        </div>
                        <div class="min-w-0 space-y-1">
                            <h1 class="text-xl sm:text-3xl font-bold tracking-tight text-[#0f172a] leading-snug">
                                {{ $job->title }}
                            </h1>
                            <p class="text-sm sm:text-base font-medium text-[#64748b]">{{ $job->company_name }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick-Meta Strip --}}
            <div class="border-t border-slate-300 bg-[#fafbfc] px-6 sm:px-10 py-3.5 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-[#475569]">
                <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="map-pin" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                    <span>{{ $job->location ?? 'Indonesia' }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="graduation-cap" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                    <span>Lulusan SMK</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="users" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                    <span class="tabular-nums">{{ $job->job_applications_count }} pelamar</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="calendar" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                    <span>Batas: {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span>
                </span>
            </div>
        </div>

        {{-- 2. Main 2-Column Kotak-Kotak Grid (Left 8 Cols | Right 4 Cols) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
            {{-- Left Column --}}
            <div class="order-2 lg:order-1 lg:col-span-8 divide-y divide-slate-300">
                {{-- Banner Lowongan (selalu tampil: banner upload atau default) --}}
                <div class="p-6 sm:p-10 bg-[#fafbfc]">
                    <div class="border border-slate-300 overflow-hidden bg-white">
                        <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                            alt="Banner {{ $job->title }}" class="w-full max-h-96 object-cover">
                    </div>
                </div>

                {{-- Deskripsi Lowongan --}}
                <section class="p-6 sm:p-10 space-y-3">
                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0f172a]">
                        <i data-lucide="file-text" class="h-4 w-4 text-[#0084f4]"></i>
                        <span>Deskripsi Lowongan</span>
                    </h2>
                    <div class="text-sm text-[#475569] leading-relaxed text-justify whitespace-pre-line">{{ $job->description }}</div>
                </section>

                {{-- Kualifikasi --}}
                <section class="p-6 sm:p-10 space-y-3">
                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0f172a]">
                        <i data-lucide="target" class="h-4 w-4 text-[#0084f4]"></i>
                        <span>Kualifikasi &amp; Persyaratan</span>
                    </h2>
                    <ul class="space-y-2.5 text-sm text-[#475569]">
                        @forelse($reqLines as $line)
                            <li class="flex items-start gap-2.5">
                                <i data-lucide="check-circle-2" class="h-4 w-4 text-[#0084f4] mt-0.5 shrink-0"></i>
                                <span>{{ $line }}</span>
                            </li>
                        @empty
                            <li class="flex items-start gap-2.5">
                                <i data-lucide="check-circle-2" class="h-4 w-4 text-[#0084f4] mt-0.5 shrink-0"></i>
                                <span>{{ $job->requirements }}</span>
                            </li>
                        @endforelse
                    </ul>
                </section>

                {{-- Persiapan Berkas & Tahapan (Accordion Kotak-Kotak) --}}
                <section class="p-6 sm:p-10 space-y-4">
                    <h2 class="flex items-center gap-2 text-base font-bold text-[#0f172a]">
                        <i data-lucide="lightbulb" class="h-4 w-4 text-[#0084f4]"></i>
                        <span>Persiapan Berkas &amp; Tahapan Seleksi</span>
                    </h2>

                    <div class="border border-slate-300 bg-white">
                        <button type="button" @click="openGuide = !openGuide"
                            class="w-full px-5 py-4 bg-[#fafbfc] flex items-center justify-between gap-3 text-left hover:bg-[#f2f6fb] transition cursor-pointer">
                            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-bold text-[#0f172a]">
                                <i data-lucide="book-open" class="h-4 w-4 text-[#0084f4]"></i>
                                <span>Kelengkapan Lamaran BKK SMK (3 poin utama)</span>
                            </div>
                            <i data-lucide="chevron-down" class="h-4 w-4 text-[#64748b] transition-transform" :class="openGuide ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="openGuide" x-transition class="divide-y divide-slate-300 border-t border-slate-300">
                            <div class="p-5 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-2 min-w-0">
                                        <i data-lucide="zap" class="h-4 w-4 text-amber-500 mt-0.5 shrink-0"></i>
                                        <p class="text-sm font-bold text-[#0f172a] leading-snug">Curriculum Vitae (CV) Terbaru</p>
                                    </div>
                                    <span class="border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-800 shrink-0">Wajib</span>
                                </div>
                                <p class="text-xs text-[#64748b] pl-6 leading-relaxed text-justify">Unggah dalam format PDF, DOC, atau DOCX (maks. 5 MB). Cantumkan pengalaman PKL, proyek UKK, dan keahlian teknis Anda.</p>
                            </div>

                            <div class="p-5 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-2 min-w-0">
                                        <i data-lucide="zap" class="h-4 w-4 text-[#16a34a] mt-0.5 shrink-0"></i>
                                        <p class="text-sm font-bold text-[#0f172a] leading-snug">Profil Alumni &amp; Tracer Study</p>
                                    </div>
                                    <span class="border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase text-[#16a34a] shrink-0">Disarankan</span>
                                </div>
                                <p class="text-xs text-[#64748b] pl-6 leading-relaxed text-justify">Pastikan nomor WhatsApp aktif dan jurusan di Profil Alumni sudah terisi agar Admin BKK mudah menghubungi Anda.</p>
                            </div>

                            <div class="p-5 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-2 min-w-0">
                                        <i data-lucide="zap" class="h-4 w-4 text-[#0084f4] mt-0.5 shrink-0"></i>
                                        <p class="text-sm font-bold text-[#0f172a] leading-snug">Pantau Status di Tracking Lamaran</p>
                                    </div>
                                    <span class="border border-sky-300 bg-[#f2f6fb] px-2 py-0.5 text-[10px] font-bold uppercase text-[#0084f4] shrink-0">Transparan</span>
                                </div>
                                <p class="text-xs text-[#64748b] pl-6 leading-relaxed text-justify">Setiap perubahan status (Menunggu, Ditinjau, Diterima, atau Ditolak) beserta catatan dari BKK langsung muncul di dashboard Anda.</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Lokasi Penempatan --}}
                <section class="p-6 sm:p-10 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="flex items-center gap-2 text-base font-bold text-[#0f172a]">
                            <i data-lucide="map-pin" class="h-4 w-4 text-[#0084f4]"></i>
                            <span>Lokasi Penempatan</span>
                        </h2>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#0084f4] hover:border-[#0084f4] transition">
                            <span>Buka di Google Maps</span>
                            <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                        </a>
                    </div>
                    <div class="border border-slate-300 bg-white">
                        <x-ui.location-map
                            :location="$job->location ?? ($job->school?->address ?? 'Purwokerto, Jawa Tengah')"
                            :title="$job->company_name"
                            :height="280"
                        />
                        <div class="border-t border-slate-300 bg-[#fafbfc] px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-[#0f172a]">{{ $job->location ?? ($job->school?->address ?? 'Indonesia') }}</p>
                                <p class="text-xs text-[#64748b] mt-0.5 text-justify">Alamat lengkap lokasi wawancara atau penempatan diinformasikan oleh Admin BKK setelah lamaran ditinjau.</p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right Sidebar Column --}}
            <aside class="order-1 lg:order-2 lg:col-span-4 bg-[#fafbfc] divide-y divide-slate-300">
                {{-- Card 1: Summary & Apply --}}
                <div class="p-6 sm:p-8 bg-white space-y-5">
                    <div>
                        <span class="inline-flex items-center gap-2 border border-sky-300 bg-[#f2f6fb] px-3 py-1 text-xs font-bold text-[#0084f4]">
                            <span class="h-2 w-2 bg-[#0084f4]"></span>
                            <span>Lowongan Aktif</span>
                        </span>
                    </div>

                    <div class="divide-y divide-slate-200 border-y border-slate-200 text-xs sm:text-sm">
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b]">Sumber BKK</span>
                            <span class="font-bold text-[#0f172a] text-right">{{ $job->school?->code ?? 'BKK Pusat' }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b]">Lokasi Kerja</span>
                            <span class="font-bold text-[#0f172a] text-right">{{ $job->location ?? 'Indonesia' }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b]">Target Pelamar</span>
                            <span class="font-bold text-[#0f172a]">Lulusan SMK</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b]">Total Pelamar</span>
                            <span class="font-bold text-[#0f172a] tabular-nums">{{ $job->job_applications_count }} orang</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b]">Batas Lamaran</span>
                            <span class="font-bold text-[#0f172a]">{{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b]">Biaya Daftar</span>
                            <span class="font-bold text-[#0084f4]">Gratis (Resmi BKK)</span>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        @auth
                            @if(auth()->user()->isAlumni())
                                <a href="{{ route('alumni.jobs.show', $job->slug) }}"
                                    class="w-full inline-flex items-center justify-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white py-3 text-xs sm:text-sm font-bold transition">
                                    <span>Lamar Sekarang</span>
                                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                                </a>
                            @else
                                <a href="{{ route('admin.jobs.index') }}"
                                    class="w-full inline-flex items-center justify-center gap-2 bg-[#0f172a] hover:bg-[#0084f4] text-white py-3 text-xs sm:text-sm font-bold transition">
                                    <span>Kelola di Panel Admin</span>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}"
                                class="w-full inline-flex items-center justify-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white py-3 text-xs sm:text-sm font-bold transition">
                                <span>Lamar Sekarang</span>
                                <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            </a>
                        @endauth
                        <p class="text-center text-[11px] text-[#64748b]">Gratis, tidak dipungut biaya pendaftaran.</p>
                    </div>
                </div>

                {{-- Card 2: Alur Lamaran --}}
                <div class="p-6 sm:p-8 space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#0084f4]">Alur Lamaran</h3>
                    <ol class="space-y-4 text-xs">
                        @foreach([
                            ['01', 'Submit Lamaran', 'Unggah CV terbaru & lengkapi surat lamaran'],
                            ['02', 'Seleksi Berkas BKK', 'Admin BKK meninjau kesesuaian CV pelamar'],
                            ['03', 'Diserahkan ke HRD', 'Berkas lolos diteruskan ke HRD perusahaan mitra'],
                            ['04', 'Pengumuman Hasil', 'Pantau keputusan HRD di menu Tracking Lamaran'],
                        ] as [$num, $title, $desc])
                            <li class="flex items-start gap-3">
                                <span class="h-6 w-6 border border-slate-300 bg-white text-[#0084f4] font-bold text-[11px] flex items-center justify-center shrink-0">{{ $num }}</span>
                                <div>
                                    <p class="font-bold text-[#0f172a]">{{ $title }}</p>
                                    <p class="text-[#64748b] mt-0.5">{{ $desc }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                {{-- Card 3: Penyelenggara / Perusahaan --}}
                <div class="p-6 sm:p-8 bg-white space-y-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-11 w-11 border border-slate-300 bg-[#fafbfc] flex items-center justify-center text-sm font-extrabold text-[#0084f4] shrink-0">
                            {{ $companyInitials }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-[#0f172a] truncate">{{ $job->company_name }}</h3>
                            <p class="text-xs text-[#64748b] truncate">{{ $job->school?->name ?? 'Mitra Industri BKK Pusat' }}</p>
                        </div>
                    </div>
                    <p class="text-xs text-[#64748b] leading-relaxed">
                        Lowongan kerja resmi yang dipublikasikan melalui {{ $job->school?->name ?? 'BKK Pusat Lacak.app' }} untuk menyalurkan lulusan SMK siap kerja ke dunia industri.
                    </p>
                    <p class="pt-3 border-t border-slate-200 flex items-center gap-1.5 text-xs text-[#64748b]">
                        <i data-lucide="map-pin" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                        <span>{{ $job->location ?? 'Indonesia' }}</span>
                    </p>
                </div>
            </aside>
        </div>

        {{-- 3. Bottom Section: Lowongan Serupa (Kotak-Kotak 3-Column Grid) --}}
        @if($otherJobs->isNotEmpty())
            <section class="border-t border-slate-300">
                <div class="px-6 sm:px-10 py-5 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-[#0f172a]">Lowongan Serupa</h2>
                    <x-ui.arrow-link :href="route('public.jobs.index')">Lihat Semua</x-ui.arrow-link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
                    @foreach($otherJobs as $oj)
                        @php $ojInit = $makeInitials($oj->company_name); @endphp
                        <a href="{{ route('public.jobs.show', $oj->slug) }}" class="group bg-white hover:bg-[#fafbfc] transition flex flex-col justify-between">
                            <div class="relative h-40 bg-slate-100 border-b border-slate-300 overflow-hidden">
                                <img src="{{ !empty($oj->images) && isset($oj->images[0]) ? asset('storage/' . $oj->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                                    alt="{{ $oj->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <span class="absolute top-3 left-3 border border-slate-300 bg-white/95 px-2 py-0.5 text-[10px] font-bold text-[#0084f4]">
                                    {{ $oj->school?->code ?? 'BKK PUSAT' }}
                                </span>
                            </div>
                            <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                                <div class="flex items-start gap-3">
                                    <div class="h-10 w-10 border border-slate-300 bg-[#fafbfc] flex items-center justify-center text-xs font-extrabold text-[#0084f4] shrink-0">
                                        {{ $ojInit }}
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-[#0f172a] group-hover:text-[#0084f4] transition line-clamp-2">{{ $oj->title }}</h3>
                                        <p class="text-xs text-[#64748b] truncate mt-0.5">{{ $oj->company_name }}</p>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs text-[#64748b]">
                                    <span>{{ $oj->location ?? 'Indonesia' }} &middot; {{ $oj->job_applications_count }} pelamar</span>
                                    <x-ui.arrow-link>Detail</x-ui.arrow-link>
                                </div>
                            </div>
                        </a>
                    @endforeach

                    @php $remOther = $otherJobs->count() % 3; @endphp
                    @if($remOther > 0)
                        @for($i = 0; $i < (3 - $remOther); $i++)
                            <div class="hidden md:block bg-[#fafbfc]"></div>
                        @endfor
                    @endif
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
