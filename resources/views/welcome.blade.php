@extends('layouts.app')

@section('title', 'Lacak.app | Portal BKK & Tracer Study SMK')
@section('meta_description', 'Portal resmi BKK SMK untuk pendataan Tracer Study, lowongan kerja mitra industri, dan jadwal Job Fair sekolah.')

@section('content')
@php
    $faqs = [
        [
            'q' => 'Apakah aplikasi ini bisa dipakai banyak SMK sekaligus?',
            'a' => 'Ya. Setiap SMK memiliki akun Admin BKK dan data alumni sendiri, sedangkan Super Admin Pusat dapat memantau laporan seluruh sekolah.',
        ],
        [
            'q' => 'Status apa saja yang bisa dipilih di Tracer Study?',
            'a' => 'Tersedia 4 pilihan: Bekerja, Melanjutkan/Kuliah, Wirausaha/Jualan, dan Belum Bekerja (Mencari Kerja). Alumni dapat memperbarui statusnya kapan saja.',
        ],
        [
            'q' => 'Bagaimana cara melamar loker dan melacak statusnya?',
            'a' => 'Daftar atau masuk sebagai alumni, buka menu Lowongan Kerja, unggah CV (PDF/DOC/DOCX maks 5 MB), lalu pantau status lamaran di menu Tracking Lamaran.',
        ],
        [
            'q' => 'Apakah Admin BKK bisa unduh rekap Tracer Study ke Excel?',
            'a' => 'Ya. Di halaman Laporan Tracer Study tersedia tombol Export Excel (.xlsx) yang otomatis menyesuaikan sekolah masing-masing Admin BKK.',
        ],
    ];
@endphp

<div class="bg-white">
    {{-- HERO (100vh dikurangi tinggi sticky navbar 4rem) --}}
    <div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
        <section class="max-w-[1360px] mx-auto border-x border-slate-300 bg-white lg:min-h-[calc(100vh-4rem)] flex flex-col justify-between">
            <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
                <div class="lg:col-span-6 p-6 sm:p-10 lg:p-16 flex flex-col justify-center space-y-6">
                    <span class="inline-block w-fit bg-[#f2f6fb] border border-slate-300 px-3 py-1 text-xs font-bold text-[#0084f4]">
                        Portal BKK &amp; Tracer Study SMK
                    </span>

                    <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-bold tracking-[-0.035em] leading-[1.06] text-[#0f172a]">
                        Lacak Karier Alumni &amp; Cari Kerja Resmi BKK SMK.
                    </h1>

                    <p class="text-sm sm:text-base text-[#64748b] leading-relaxed max-w-xl text-justify">
                        Portal resmi BKK SMK untuk pendataan Tracer Study, melamar lowongan kerja mitra industri, dan daftar Job Fair sekolah tanpa biaya.
                    </p>

                    <div class="max-w-xl space-y-3 pt-2">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white px-5 py-3.5 text-xs sm:text-sm font-bold transition">
                                <i data-lucide="user-plus" class="h-4 w-4 shrink-0"></i>
                                <span>Daftar Sebagai Alumni</span>
                            </a>
                            <a href="{{ route('public.jobs.index') }}" class="inline-flex items-center justify-center gap-2 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] text-[#0f172a] px-5 py-3.5 text-xs sm:text-sm font-bold transition">
                                <i data-lucide="briefcase" class="h-4 w-4 shrink-0"></i>
                                <span>Lihat Lowongan Kerja</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-3 border border-slate-300 bg-slate-300 gap-px">
                            <div class="bg-[#fafbfc] p-3 sm:p-4">
                                <p class="text-xl sm:text-2xl font-bold text-[#0f172a] tabular-nums">{{ $stats['schools'] }}</p>
                                <p class="text-[10px] sm:text-[11px] text-[#64748b] mt-0.5 whitespace-nowrap">Sekolah Mitra</p>
                            </div>
                            <div class="bg-[#fafbfc] p-3 sm:p-4">
                                <p class="text-xl sm:text-2xl font-bold text-[#16a34a] tabular-nums">{{ $stats['alumni'] }}</p>
                                <p class="text-[10px] sm:text-[11px] text-[#64748b] mt-0.5 whitespace-nowrap">Alumni Terdata</p>
                            </div>
                            <div class="bg-[#fafbfc] p-3 sm:p-4">
                                <p class="text-xl sm:text-2xl font-bold text-[#0084f4] tabular-nums">{{ $stats['jobs'] }}</p>
                                <p class="text-[10px] sm:text-[11px] text-[#64748b] mt-0.5 whitespace-nowrap">Loker Aktif</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6 relative bg-slate-100 min-h-[340px] lg:min-h-full flex flex-col justify-end overflow-hidden">
                    <img src="{{ asset('images/hero-smk-alumni.jpg') }}" alt="Alumni SMK berkolaborasi di dunia kerja"
                        class="absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#0f172a]/85 via-[#0f172a]/20 to-transparent"></div>
                    <div class="relative z-10 p-8 sm:p-10 text-white flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-sky-300">Keterserapan Lulusan Tercatat</p>
                            <p class="text-2xl sm:text-3xl font-bold mt-1">{{ $stats['absorbed'] }} dari {{ max($stats['tracers'], 1) }} Alumni Terserap</p>
                            <p class="text-xs sm:text-sm text-slate-200 mt-1">{{ $stats['working'] }} bekerja &middot; {{ $stats['studying'] }} kuliah &middot; {{ $stats['entrepreneur'] }} wirausaha</p>
                        </div>
                        <x-ui.arrow-link :href="route('public.jobfair.index')" variant="button-glass">Jadwal Job Fair</x-ui.arrow-link>
                    </div>
                </div>
            </div>

            <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full shrink-0">
                <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
            </div>
        </section>
    </div>

    {{-- SECTION 01 (100vh): Cara Kerja + Berita BKK --}}
    <div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
        <section id="cara-kerja" class="max-w-[1360px] mx-auto border-x border-slate-300 lg:min-h-screen flex flex-col justify-between">
            <div class="px-6 sm:px-12 py-4 sm:py-5 border-b border-slate-300 bg-[#fafbfc] flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-4 shrink-0">
                <span class="text-xs font-bold text-[#0084f4]">01 / CARA KERJA &amp; BERITA TERBARU BKK</span>
                <x-ui.arrow-link :href="route('public.news.index')" class="shrink-0 whitespace-nowrap self-start sm:self-auto">Semua Berita</x-ui.arrow-link>
            </div>

            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
                @forelse($latestNews as $article)
                    <article class="group bg-white p-8 sm:p-10 flex flex-col justify-between gap-6 hover:bg-[#fafbfc] transition">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-[#0084f4]">{{ $article->categoryLabel() }}</span>
                                <span class="text-[#64748b]">{{ $article->published_at?->format('d M Y') }}</span>
                            </div>
                            <h2 class="text-xl font-bold text-[#0f172a] leading-snug group-hover:text-[#0084f4] transition">
                                <a href="{{ route('public.news.show', $article->slug) }}">{{ $article->title }}</a>
                            </h2>
                            <p class="text-xs sm:text-sm text-[#64748b] leading-relaxed line-clamp-4 text-justify">{{ $article->summary }}</p>
                        </div>
                        <div class="pt-4 border-t border-slate-300 flex items-center justify-between">
                            <a href="{{ route('public.news.show', $article->slug) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-300 text-[#0084f4] group-hover:bg-[#0084f4] group-hover:text-white transition">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </a>
                            <span class="text-xs font-semibold text-[#64748b]">{{ $article->school?->code ?? 'BKK PUSAT' }}</span>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white p-12 flex items-center justify-center text-sm text-[#64748b]">Belum ada berita dipublikasikan.</div>
                @endforelse
                @php $remHomeNews = $latestNews->count() % 3; @endphp
                @if($latestNews->isNotEmpty() && $remHomeNews > 0)
                    @for($i = 0; $i < (3 - $remHomeNews); $i++)
                        <div class="hidden md:block bg-[#fafbfc]"></div>
                    @endfor
                @endif
            </div>

            <div class="border-t border-slate-300 grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-slate-300 shrink-0 bg-[#fafbfc]">
                <div class="p-8 space-y-2">
                    <span class="text-xs font-bold text-[#0084f4]">LANGKAH 01</span>
                    <h3 class="text-base font-bold text-[#0f172a]">Daftar &amp; Pilih Sekolah</h3>
                    <p class="text-xs text-[#64748b] leading-relaxed">Buat akun alumni sesuai asal SMK, verifikasi OTP, lalu lengkapi profil.</p>
                </div>
                <div class="p-8 space-y-2">
                    <span class="text-xs font-bold text-[#16a34a]">LANGKAH 02</span>
                    <h3 class="text-base font-bold text-[#0f172a]">Isi Tracer Study</h3>
                    <p class="text-xs text-[#64748b] leading-relaxed">Laporkan status Bekerja, Kuliah, Wirausaha, atau Belum Bekerja.</p>
                </div>
                <div class="p-8 space-y-2">
                    <span class="text-xs font-bold text-[#0f172a]">LANGKAH 03</span>
                    <h3 class="text-base font-bold text-[#0f172a]">Lamar Loker &amp; Lacak</h3>
                    <p class="text-xs text-[#64748b] leading-relaxed">Unggah CV pada lowongan BKK dan pantau status seleksi Anda.</p>
                </div>
            </div>
        </section>
    </div>

    {{-- SECTION 02 (100vh): Lowongan Kerja Terbaru --}}
    <div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
        <section id="lowongan" class="max-w-[1360px] mx-auto border-x border-slate-300 lg:min-h-screen flex flex-col justify-between">
            <div class="shrink-0">
                <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
                    <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
                </div>

                <div class="px-6 sm:px-12 py-6 sm:py-7 border-b border-slate-300 bg-[#fafbfc] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-[#0084f4]">02 / BURSA KERJA KHUSUS</p>
                        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0f172a] mt-1">Lowongan Kerja Terbaru</h2>
                    </div>
                    <x-ui.arrow-link :href="route('public.jobs.index')" variant="button-dark" class="w-full sm:w-fit justify-center px-5 py-2.5 shrink-0">
                        Semua Lowongan Kerja ({{ $stats['jobs'] }})
                    </x-ui.arrow-link>
                </div>
            </div>

            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
                @forelse($latestJobs as $job)
                    <article class="group bg-white flex flex-col justify-between hover:bg-[#fafbfc] transition">
                        <div class="relative h-56 bg-slate-100 border-b border-slate-300 overflow-hidden shrink-0">
                            <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                                alt="{{ $job->title }}" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            <span class="absolute top-4 left-4 bg-white/95 border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">
                                {{ $job->school?->code ?? 'BKK PUSAT' }}
                            </span>
                        </div>
                        <div class="p-8 flex-1 flex flex-col justify-between gap-6">
                            <div class="space-y-2.5">
                                <p class="text-xs font-bold text-[#0084f4]">{{ $job->company_name }}</p>
                                <h3 class="text-xl font-bold text-[#0f172a] leading-snug group-hover:text-[#0084f4] transition">
                                    <a href="{{ route('public.jobs.show', $job->slug) }}">{{ $job->title }}</a>
                                </h3>
                                <p class="text-xs sm:text-sm text-[#64748b] leading-relaxed line-clamp-4 text-justify">{{ $job->description }}</p>
                            </div>
                            <div class="pt-4 border-t border-slate-300 flex items-center justify-between gap-3">
                                <a href="{{ route('public.jobs.show', $job->slug) }}" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-300 text-[#0084f4] group-hover:bg-[#0084f4] group-hover:text-white transition">
                                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                                </a>
                                <span class="text-xs font-semibold text-[#64748b]">{{ $job->location ?? 'Indonesia' }} &middot; Batas {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white p-12 flex items-center justify-center text-sm text-[#64748b]">Belum ada lowongan kerja aktif.</div>
                @endforelse
                @php $remHomeJobs = $latestJobs->count() % 3; @endphp
                @if($latestJobs->isNotEmpty() && $remHomeJobs > 0)
                    @for($i = 0; $i < (3 - $remHomeJobs); $i++)
                        <div class="hidden md:block bg-[#fafbfc]"></div>
                    @endfor
                @endif
            </div>
        </section>
    </div>

    {{-- SECTION 03 (100vh): Sekolah Mitra & Job Fair --}}
    <div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
        <section id="kegiatan" class="max-w-[1360px] mx-auto border-x border-slate-300 lg:min-h-screen flex flex-col">
            <div class="px-6 sm:px-12 py-4 sm:py-5 border-b border-slate-300 bg-[#fafbfc] flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-4 shrink-0">
                <span class="text-xs font-bold text-[#0084f4]">03 / SEKOLAH MITRA &amp; AGENDA JOB FAIR</span>
                <x-ui.arrow-link :href="route('public.jobfair.index')" class="shrink-0 whitespace-nowrap self-start sm:self-auto">Semua Job Fair &amp; Kegiatan</x-ui.arrow-link>
            </div>

            <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
                <div class="lg:col-span-5 bg-[#fafbfc] flex flex-col justify-between">
                    <div class="p-8 sm:p-12 space-y-3">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Jaringan Sekolah</span>
                        <h2 class="text-2xl sm:text-3xl font-bold text-[#0f172a]">SMK yang Tergabung</h2>
                        <p class="text-xs sm:text-sm text-[#64748b] leading-relaxed">
                            Dipakai bersama oleh beberapa SMK dengan data alumni dan Admin BKK terpisah untuk tiap sekolah.
                        </p>
                    </div>
                    <div class="border-t border-slate-300 divide-y divide-slate-300 bg-white">
                        @foreach($schools as $school)
                            <div class="px-8 sm:px-12 py-5 flex items-center justify-between gap-3 hover:bg-[#fafbfc] transition">
                                <div>
                                    <p class="text-sm font-bold text-[#0f172a]">{{ $school->name }}</p>
                                    <p class="text-xs text-[#64748b] mt-0.5">{{ $school->address ?? $school->email }}</p>
                                </div>
                                <span class="font-mono text-xs font-bold text-[#0084f4] shrink-0">{{ $school->code }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-7 divide-y divide-slate-300 flex flex-col justify-between">
                    @forelse($latestEvents as $event)
                        <article class="group flex-1 px-8 sm:px-12 py-8 flex items-center justify-between gap-4 hover:bg-[#fafbfc] transition">
                            <div class="min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-[#0084f4]">{{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }}</span>
                                    <span class="text-[#94a3b8]">&middot; {{ $event->start_date->format('d M Y, H:i') }} WIB</span>
                                    <span class="text-[#64748b]">&middot; {{ $event->school?->name ?? 'BKK Pusat' }}</span>
                                </div>
                                <h3 class="text-lg font-bold text-[#0f172a] group-hover:text-[#0084f4] transition">
                                    <a href="{{ route('public.jobfair.show', $event->slug) }}">{{ $event->title }}</a>
                                </h3>
                                <p class="text-xs sm:text-sm text-[#64748b] line-clamp-2">{{ $event->description }}</p>
                            </div>
                            <a href="{{ route('public.jobfair.show', $event->slug) }}" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-300 text-[#0084f4] group-hover:bg-[#0084f4] group-hover:text-white transition shrink-0">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </a>
                        </article>
                    @empty
                        <div class="p-12 flex-1 flex items-center justify-center text-sm text-[#64748b]">Belum ada agenda kegiatan mendatang.</div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- SECTION 04 (100vh): FAQ --}}
    <div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
        <section id="faq" class="max-w-[1360px] mx-auto border-x border-slate-300 lg:min-h-screen flex flex-col justify-center" x-data="{ openFaq: 0 }">
            <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
                <div class="lg:col-span-5 p-8 sm:p-12 lg:p-14 flex flex-col justify-between gap-8 bg-[#fafbfc]">
                    <div class="space-y-3">
                        <span class="text-xs font-bold text-[#0084f4]">04 / FAQ</span>
                        <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-[#0f172a] leading-tight">Pertanyaan Umum</h2>
                        <p class="text-sm text-[#64748b] leading-relaxed">Informasi singkat seputar pendaftaran alumni, pengisian Tracer Study, dan layanan BKK sekolah.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <x-ui.arrow-link :href="route('register')" variant="button-primary" class="px-5 py-3">Daftar Sebagai Alumni</x-ui.arrow-link>
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-5 py-3 text-xs font-bold text-[#0f172a] transition">
                            <span>Masuk Portal</span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7 divide-y divide-slate-300 flex flex-col justify-center">
                    @foreach($faqs as $idx => $faq)
                        <div class="bg-white">
                            <button type="button" @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}"
                                class="w-full px-8 py-6 flex items-center justify-between gap-4 text-left hover:bg-[#fafbfc] transition cursor-pointer">
                                <div class="flex items-center gap-3.5">
                                    <span class="text-xs font-bold text-[#0084f4]">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="text-sm sm:text-base font-semibold text-[#0f172a]">{{ $faq['q'] }}</span>
                                </div>
                                <span class="text-lg text-[#64748b] shrink-0" x-text="openFaq === {{ $idx }} ? '−' : '+'">+</span>
                            </button>
                            <div x-show="openFaq === {{ $idx }}" x-cloak class="px-8 pb-6 pl-16 text-xs sm:text-sm text-[#64748b] leading-relaxed">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
