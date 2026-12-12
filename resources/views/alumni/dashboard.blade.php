@extends('layouts.dashboard')

@section('title', 'Beranda Alumni | Lacak.app')
@section('page_title', 'Beranda Alumni')

@section('content')
<div class="space-y-6">
    {{-- Greeting + 3 Clear Guided Steps --}}
    <div class="bg-white border border-slate-300">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        <div class="p-6 border-b border-slate-300">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">{{ $user->school?->name }}</span>
            <h2 class="text-2xl font-bold text-[#0f172a] mt-1">Halo, {{ $user->name }}</h2>
            <p class="text-xs sm:text-sm text-[#64748b] mt-1">Ikuti 3 langkah di bawah ini untuk melengkapi data alumni dan melamar lowongan BKK.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-slate-300">
            <a href="{{ route('alumni.profile.edit') }}" class="p-5 hover:bg-[#fafbfc] transition flex items-start justify-between gap-3 group">
                <div class="space-y-1">
                    <span class="text-[11px] font-bold {{ $profile ? 'text-[#16a34a]' : 'text-[#0084f4]' }}">
                        {{ $profile ? '✓ LANGKAH 01 SELESAI' : 'LANGKAH 01 (WAJIB)' }}
                    </span>
                    <p class="text-sm font-bold text-[#0f172a] group-hover:text-[#0084f4]">Lengkapi Profil Alumni</p>
                    <p class="text-xs text-[#64748b]">{{ $profile ? ($profile->major?->code . ' · Lulus ' . $profile->graduation_year) : 'Isi jurusan, tahun lulus & kontak.' }}</p>
                </div>
                <i data-lucide="chevron-right" class="h-4 w-4 text-[#64748b] group-hover:text-[#0084f4] mt-1 shrink-0"></i>
            </a>

            <a href="{{ route('alumni.tracer.index') }}" class="p-5 hover:bg-[#fafbfc] transition flex items-start justify-between gap-3 group">
                <div class="space-y-1">
                    <span class="text-[11px] font-bold {{ $tracer ? 'text-[#16a34a]' : 'text-[#0084f4]' }}">
                        {{ $tracer ? '✓ LANGKAH 02 SELESAI' : 'LANGKAH 02' }}
                    </span>
                    <p class="text-sm font-bold text-[#0f172a] group-hover:text-[#0084f4]">Isi Tracer Study</p>
                    <p class="text-xs text-[#64748b]">{{ $tracer ? 'Status: ' . $tracer->statusLabel() : 'Bekerja, kuliah, wirausaha, atau mencari kerja.' }}</p>
                </div>
                <i data-lucide="chevron-right" class="h-4 w-4 text-[#64748b] group-hover:text-[#0084f4] mt-1 shrink-0"></i>
            </a>

            <a href="{{ route('alumni.jobs.index') }}" class="p-5 hover:bg-[#fafbfc] transition flex items-start justify-between gap-3 group">
                <div class="space-y-1">
                    <span class="text-[11px] font-bold {{ $applicationsCount > 0 ? 'text-[#16a34a]' : 'text-[#0084f4]' }}">
                        {{ $applicationsCount > 0 ? '✓ ' . $applicationsCount . ' LAMARAN DIKIRIM' : 'LANGKAH 03' }}
                    </span>
                    <p class="text-sm font-bold text-[#0f172a] group-hover:text-[#0084f4]">Lamar Loker / Ikut Event</p>
                    <p class="text-xs text-[#64748b]">Unggah CV dan pantau status lamaran Anda.</p>
                </div>
                <i data-lucide="chevron-right" class="h-4 w-4 text-[#64748b] group-hover:text-[#0084f4] mt-1 shrink-0"></i>
            </a>
        </div>
    </div>

    {{-- Main 2-Column Content: Lowongan Terbaru + Tracking Lamaran --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white border border-slate-300">
            <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#0f172a]">Lowongan Kerja Terbaru</h2>
                <x-ui.arrow-link :href="route('alumni.jobs.index')">Lihat semua</x-ui.arrow-link>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse($latestJobs as $job)
                    <a href="{{ route('alumni.jobs.show', $job->slug) }}" class="group px-6 py-4 flex items-center justify-between gap-4 hover:bg-[#fafbfc] transition">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="font-bold text-[#0084f4]">{{ $job->company_name }}</span>
                                <span class="text-[#64748b]">&middot; {{ $job->school?->code ?? 'PUSAT' }}</span>
                                @if($job->is_applied)
                                    <span class="bg-[#16a34a] text-white px-2 py-0.5 font-semibold">Sudah Dilamar</span>
                                @endif
                            </div>
                            <p class="text-sm font-bold text-[#0f172a] group-hover:text-[#0084f4] mt-0.5 truncate">{{ $job->title }}</p>
                            <p class="text-xs text-[#64748b]">{{ $job->location ?? 'Indonesia' }} &middot; Tutup {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</p>
                        </div>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-300 text-[#0084f4] group-hover:bg-[#0084f4] group-hover:text-white transition shrink-0">
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </span>
                    </a>
                @empty
                    <p class="p-6 text-xs text-[#64748b]">Belum ada lowongan aktif saat ini.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-5 bg-white border border-slate-300 flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#0f172a]">Status Lamaran Saya</h2>
                    <x-ui.arrow-link :href="route('alumni.applications')">Detail</x-ui.arrow-link>
                </div>
                <div class="divide-y divide-slate-200">
                    @forelse($recentApplications as $app)
                        @php
                            $badge = match($app->status) {
                                'accepted' => 'bg-emerald-50 border-emerald-300 text-[#16a34a]',
                                'forwarded' => 'bg-violet-50 border-violet-300 text-violet-700',
                                'reviewed' => 'bg-[#f2f6fb] border-sky-300 text-[#0084f4]',
                                'rejected' => 'bg-rose-50 border-rose-300 text-[#be123c]',
                                default => 'bg-amber-50 border-amber-300 text-amber-700',
                            };
                        @endphp
                        <div class="px-6 py-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#0f172a] truncate">{{ $app->jobVacancy?->title ?? '[Lowongan Dihapus]' }}</p>
                                <p class="text-[11px] text-[#64748b]">{{ $app->jobVacancy?->company_name }} &middot; {{ $app->created_at->format('d M Y') }}</p>
                            </div>
                            <span class="shrink-0 border px-2 py-0.5 text-[11px] font-bold {{ $badge }}">{{ $app->statusLabel() }}</span>
                        </div>
                    @empty
                        <p class="p-6 text-xs text-[#64748b]">Belum ada lamaran yang dikirim.</p>
                    @endforelse
                </div>
            </div>

            <div class="border-t border-slate-300 bg-[#fafbfc] px-6 py-3.5 flex items-center justify-between text-xs">
                <span class="text-[#64748b]">Kegiatan Diikuti: <strong class="text-[#0f172a]">{{ $eventsCount }}</strong></span>
                <x-ui.arrow-link :href="route('alumni.events.index')">Lihat Agenda BKK</x-ui.arrow-link>
            </div>
        </div>
    </div>
</div>
@endsection
