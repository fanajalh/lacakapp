@extends('layouts.dashboard')

@section('title', $job->title . ' | Lacak.app')
@section('page_title', 'Detail Lowongan & Lamar Pekerjaan')

@section('content')
@php
    $reqLines = collect(preg_split('/\r\n|\r|\n/', (string) $job->requirements))
        ->map(fn ($line) => ltrim(trim($line), "-•* "))
        ->filter()
        ->values();
    $clean = trim(preg_replace('/^(PT|CV|UD|PD|Yayasan)\s+/i', '', $job->company_name));
    $words = preg_split('/\s+/', $clean, -1, PREG_SPLIT_NO_EMPTY);
    $companyInitials = count($words) >= 2
        ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
        : strtoupper(substr($clean ?: $job->company_name, 0, 2));
    $cleanLoc = trim(preg_replace('/\s*(&\s*Sekitarnya|\/\s*(Hybrid|Remote|WFO|WFH))/i', '', (string) ($job->location ?? '')));
    $mapQuery = urlencode($cleanLoc !== '' ? $cleanLoc . ', Indonesia' : ($job->school?->address ?: 'Purwokerto, Jawa Tengah'));
@endphp

<div class="bg-white border border-slate-300" x-data="{ copied: false }">
    <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
        <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
    </div>

    {{-- Top Header Band --}}
    <div class="border-b border-slate-300">
        <div class="p-6">
            <nav class="flex flex-wrap items-center gap-2 text-xs text-[#64748b] mb-4">
                <a href="{{ route('alumni.dashboard') }}" class="hover:text-[#0084f4]">Beranda</a>
                <span>&rsaquo;</span>
                <a href="{{ route('alumni.jobs.index') }}" class="hover:text-[#0084f4]">Lowongan Kerja</a>
                <span>&rsaquo;</span>
                <span class="font-bold text-[#0f172a]">Detail Lowongan</span>
            </nav>

            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="inline-block border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-[#16a34a]">
                        {{ $job->school?->code ?? 'BKK PUSAT' }} &middot; {{ $job->created_at->format('Y') }}
                    </span>
                    <div class="relative shrink-0">
                        <button type="button"
                            @click="navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                            title="Bagikan tautan"
                            class="inline-flex h-8 items-center gap-1.5 border border-slate-300 bg-white px-2.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] cursor-pointer">
                            <i data-lucide="share-2" class="h-3.5 w-3.5"></i>
                            <span>Bagikan</span>
                        </button>
                        <span x-show="copied" x-cloak class="absolute right-0 mt-1.5 whitespace-nowrap bg-[#0f172a] text-white text-[11px] font-semibold px-2.5 py-1 z-10">
                            Link disalin!
                        </span>
                    </div>
                </div>
                <div class="flex items-center gap-4 min-w-0">
                    <div class="h-14 w-14 border border-slate-300 bg-[#fafbfc] flex items-center justify-center text-base font-extrabold tracking-tight text-[#0084f4] shrink-0">
                        {{ $companyInitials }}
                    </div>
                    <div class="min-w-0 space-y-1">
                        <h1 class="text-xl sm:text-2xl font-bold text-[#0f172a] leading-snug">{{ $job->title }}</h1>
                        <p class="text-sm text-[#64748b]">{{ $job->company_name }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-300 px-6 py-3 bg-[#fafbfc] flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-[#475569]">
            <span class="inline-flex items-center gap-1.5"><i data-lucide="map-pin" class="h-3.5 w-3.5 text-[#0084f4]"></i>{{ $job->location ?? 'Indonesia' }}</span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="graduation-cap" class="h-3.5 w-3.5 text-[#0084f4]"></i>Lulusan SMK</span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="users" class="h-3.5 w-3.5 text-[#0084f4]"></i>{{ $job->job_applications_count }} pelamar</span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="calendar" class="h-3.5 w-3.5 text-[#0084f4]"></i>Batas: {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span>
        </div>
    </div>

    {{-- 2-Column Content --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
        <div class="order-2 lg:order-1 lg:col-span-8 divide-y divide-slate-300">
            <div class="p-6 bg-[#fafbfc]">
                <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                    alt="Banner {{ $job->title }}" class="w-full max-h-80 object-cover border border-slate-300">
            </div>

            <section class="p-6 space-y-2.5">
                <h2 class="flex items-center gap-2 text-sm font-bold text-[#0f172a]">
                    <i data-lucide="file-text" class="h-4 w-4 text-[#0084f4]"></i>
                    <span>Deskripsi Lowongan</span>
                </h2>
                <div class="text-sm text-[#475569] leading-relaxed text-justify whitespace-pre-line">{{ $job->description }}</div>
            </section>

            <section class="p-6 space-y-2.5">
                <h2 class="flex items-center gap-2 text-sm font-bold text-[#0f172a]">
                    <i data-lucide="target" class="h-4 w-4 text-[#0084f4]"></i>
                    <span>Kualifikasi &amp; Persyaratan</span>
                </h2>
                <ul class="space-y-2 text-sm text-[#475569]">
                    @forelse($reqLines as $line)
                        <li class="flex items-start gap-2.5">
                            <i data-lucide="check-circle-2" class="h-4 w-4 text-[#0084f4] mt-0.5 shrink-0"></i>
                            <span>{{ $line }}</span>
                        </li>
                    @empty
                        <li>{{ $job->requirements }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-[#0f172a]">
                        <i data-lucide="map-pin" class="h-4 w-4 text-[#0084f4]"></i>
                        <span>Lokasi Penempatan</span>
                    </h2>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-[#0084f4] hover:border-[#0084f4] transition">
                        <span>Buka di Google Maps</span>
                        <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
                <div class="border border-slate-300 bg-white">
                    <x-ui.location-map
                        :location="$job->location ?? ($job->school?->address ?? 'Purwokerto, Jawa Tengah')"
                        :title="$job->company_name"
                        :height="240"
                    />
                    <div class="border-t border-slate-300 bg-[#fafbfc] px-4 py-2.5">
                        <p class="text-xs font-bold text-[#0f172a]">{{ $job->location ?? 'Indonesia' }}</p>
                    </div>
                </div>
            </section>
        </div>

        <aside class="order-1 lg:order-2 lg:col-span-4 bg-[#fafbfc] divide-y divide-slate-300">
            <div class="p-6 bg-white space-y-5">
                <span class="inline-flex items-center gap-2 border border-sky-300 bg-[#f2f6fb] px-3 py-1 text-xs font-bold text-[#0084f4]">
                    <span class="h-2 w-2 bg-[#0084f4]"></span>
                    <span>{{ $application ? 'Sudah Dilamar' : 'Lowongan Aktif' }}</span>
                </span>

                <div class="divide-y divide-slate-200 border-y border-slate-200 text-xs">
                    <div class="py-2 flex justify-between"><span class="text-[#64748b]">Sumber BKK</span><span class="font-bold text-[#0f172a]">{{ $job->school?->code ?? 'BKK Pusat' }}</span></div>
                    <div class="py-2 flex justify-between"><span class="text-[#64748b]">Lokasi</span><span class="font-bold text-[#0f172a]">{{ $job->location ?? 'Indonesia' }}</span></div>
                    <div class="py-2 flex justify-between"><span class="text-[#64748b]">Pelamar</span><span class="font-bold text-[#0f172a] tabular-nums">{{ $job->job_applications_count }} orang</span></div>
                    <div class="py-2 flex justify-between"><span class="text-[#64748b]">Batas</span><span class="font-bold text-[#0f172a]">{{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span></div>
                    <div class="py-2 flex justify-between"><span class="text-[#64748b]">Biaya</span><span class="font-bold text-[#0084f4]">Gratis (Resmi BKK)</span></div>
                </div>

                @if($application)
                    <div class="border border-emerald-300 bg-emerald-50 p-4 text-xs space-y-2">
                        <p class="font-bold text-[#16a34a]">Lamaran Anda sudah terkirim!</p>
                        <p>Status saat ini: <strong class="uppercase">{{ $application->statusLabel() }}</strong></p>
                        @if($application->admin_notes)
                            <p class="bg-white border border-slate-300 p-2.5"><strong>Catatan BKK:</strong> {{ $application->admin_notes }}</p>
                        @endif
                        <x-ui.arrow-link :href="route('alumni.applications')" class="pt-1">Pantau di Tracking Lamaran</x-ui.arrow-link>
                    </div>
                @else
                    <form method="POST" action="{{ route('alumni.jobs.apply', $job->slug) }}" enctype="multipart/form-data" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Unggah CV (PDF/DOC/DOCX, maks 5 MB) *</label>
                            <input type="file" name="cv" required accept=".pdf,.doc,.docx"
                                class="w-full border border-slate-300 p-2 text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1.5 file:font-bold file:text-[#0f172a]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Surat Lamaran (Opsional)</label>
                            <textarea name="cover_letter" rows="3" placeholder="Perkenalkan singkat diri Anda..."
                                class="w-full border border-slate-300 px-3 py-2 text-xs focus:border-[#0084f4] focus:outline-none">{{ old('cover_letter') }}</textarea>
                        </div>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white py-3 text-xs sm:text-sm font-bold transition cursor-pointer">
                            <span>Lamar Sekarang</span>
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </button>
                        <p class="text-center text-[11px] text-[#64748b]">Gratis, tidak dipungut biaya pendaftaran.</p>
                    </form>
                @endif
            </div>

            <div class="p-6 space-y-3.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#0084f4]">Alur Lamaran</h3>
                <ol class="space-y-3 text-xs">
                    <li class="flex items-start gap-2.5"><span class="h-6 w-6 border border-slate-300 bg-white text-[#0084f4] font-bold text-[11px] flex items-center justify-center shrink-0">01</span><div><p class="font-bold text-[#0f172a]">Submit Lamaran</p><p class="text-[#64748b]">Unggah CV &amp; surat lamaran</p></div></li>
                    <li class="flex items-start gap-2.5"><span class="h-6 w-6 border border-slate-300 bg-white text-[#0084f4] font-bold text-[11px] flex items-center justify-center shrink-0">02</span><div><p class="font-bold text-[#0f172a]">Seleksi BKK</p><p class="text-[#64748b]">Berkas diverifikasi Admin BKK</p></div></li>
                    <li class="flex items-start gap-2.5"><span class="h-6 w-6 border border-slate-300 bg-white text-[#0084f4] font-bold text-[11px] flex items-center justify-center shrink-0">03</span><div><p class="font-bold text-[#0f172a]">Diserahkan ke HRD</p><p class="text-[#64748b]">Berkas lolos diteruskan ke HRD mitra</p></div></li>
                    <li class="flex items-start gap-2.5"><span class="h-6 w-6 border border-slate-300 bg-white text-[#0084f4] font-bold text-[11px] flex items-center justify-center shrink-0">04</span><div><p class="font-bold text-[#0f172a]">Pengumuman HRD</p><p class="text-[#64748b]">Pantau status di Tracking Lamaran</p></div></li>
                </ol>
            </div>
        </aside>
    </div>

    {{-- Lowongan Serupa --}}
    @if($otherJobs->isNotEmpty())
        <section class="border-t border-slate-300">
            <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc]">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#0f172a]">Lowongan Serupa</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
                @foreach($otherJobs as $oj)
                    <a href="{{ route('alumni.jobs.show', $oj->slug) }}" class="group bg-white hover:bg-[#fafbfc] transition flex flex-col">
                        <div class="h-32 bg-slate-100 border-b border-slate-300 overflow-hidden">
                            <img src="{{ !empty($oj->images) && isset($oj->images[0]) ? asset('storage/' . $oj->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                                alt="{{ $oj->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-5 space-y-1.5 flex-1">
                            <p class="text-xs font-bold text-[#0084f4]">{{ $oj->company_name }}</p>
                            <p class="text-sm font-bold text-[#0f172a] group-hover:text-[#0084f4]">{{ $oj->title }}</p>
                            <p class="text-xs text-[#64748b]">{{ $oj->location ?? 'Indonesia' }} &middot; {{ $oj->job_applications_count }} pelamar</p>
                        </div>
                    </a>
                @endforeach

                @php $remAlumniOther = $otherJobs->count() % 3; @endphp
                @if($remAlumniOther > 0)
                    @for($i = 0; $i < (3 - $remAlumniOther); $i++)
                        <div class="hidden md:block bg-[#fafbfc]"></div>
                    @endfor
                @endif
            </div>
        </section>
    @endif
</div>
@endsection
