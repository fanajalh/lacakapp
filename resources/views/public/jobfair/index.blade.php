@extends('layouts.app')

@section('title', 'Job Fair & Kegiatan BKK — Lacak.app')

@section('content')
<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        {{-- Featured Job Fair Banner --}}
        @if($featuredJobFair && $type === '' && $search === '')
            <div class="grid grid-cols-1 lg:grid-cols-12 border-b border-slate-300 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
                <div class="lg:col-span-6 relative min-h-[280px] bg-slate-100 overflow-hidden">
                    <img src="{{ $featuredJobFair->banner_url ? asset('storage/' . $featuredJobFair->banner_url) : asset('images/bkk-career-banner.jpg') }}"
                        alt="{{ $featuredJobFair->title }}" class="absolute inset-0 w-full h-full object-cover">
                    <span class="absolute top-4 left-4 bg-[#0084f4] text-white px-3 py-1 text-xs font-bold">JOB FAIR UNGGULAN</span>
                </div>
                <div class="lg:col-span-6 p-8 sm:p-12 bg-[#fafbfc] flex flex-col justify-center space-y-4">
                    <p class="text-xs font-bold text-[#0084f4]">{{ $featuredJobFair->start_date->format('d M Y, H:i') }} WIB &middot; {{ $featuredJobFair->school?->name ?? 'BKK Pusat (Semua SMK)' }}</p>
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#0f172a] leading-tight">{{ $featuredJobFair->title }}</h1>
                    <p class="text-sm text-[#64748b] leading-relaxed text-justify">{{ $featuredJobFair->description }}</p>
                    <p class="text-xs text-[#0f172a]"><strong>Lokasi:</strong> {{ $featuredJobFair->location_details ?? '-' }} ({{ \App\Models\Event::locationTypeLabels()[$featuredJobFair->location_type] ?? $featuredJobFair->location_type }})</p>
                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <x-ui.arrow-link :href="route('public.jobfair.show', $featuredJobFair->id)" variant="button-primary" class="px-6 py-3">Lihat Detail &amp; Daftar</x-ui.arrow-link>
                        <span class="text-xs text-[#64748b]">{{ $featuredJobFair->participants_count }} alumni sudah mendaftar</span>
                    </div>
                </div>
            </div>
        @endif

        {{-- Filter Bar --}}
        <div class="p-8 sm:p-10 border-b border-slate-300 bg-white flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold text-[#0084f4]">AGENDA BKK SMK</span>
                <h2 class="text-2xl font-bold text-[#0f172a]">Jadwal Job Fair, Pelatihan &amp; Bootcamp</h2>
            </div>

            <form method="GET" action="{{ route('public.jobfair.index') }}" class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto">
                <x-ui.dropdown-select
                    name="type"
                    :value="$type"
                    placeholder="Semua Jenis Kegiatan"
                    :options="\App\Models\Event::eventTypeLabels()"
                    class="w-full sm:w-48"
                />
                <div class="flex gap-2 flex-1">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama kegiatan..."
                        class="flex-1 min-w-0 sm:w-56 border border-slate-300 bg-white px-3.5 py-2.5 text-xs focus:border-[#0084f4] focus:outline-none">
                    <button type="submit" class="shrink-0 bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2.5 text-xs font-bold transition cursor-pointer">Filter</button>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
            @forelse($events as $event)
                <article class="group bg-white flex flex-col justify-between hover:bg-[#fafbfc] transition">
                    <div class="relative h-44 bg-slate-100 border-b border-slate-300 overflow-hidden">
                        <img src="{{ $event->banner_url ? asset('storage/' . $event->banner_url) : asset('images/bkk-career-banner.jpg') }}"
                            alt="{{ $event->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <span class="absolute top-3 left-3 bg-white/95 border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">
                            {{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }}
                        </span>
                        <span class="absolute top-3 right-3 bg-[#0f172a]/85 text-white px-2.5 py-0.5 text-[11px] font-semibold">
                            {{ \App\Models\Event::locationTypeLabels()[$event->location_type] ?? $event->location_type }}
                        </span>
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between gap-5">
                        <div class="space-y-2">
                            <p class="text-xs font-semibold text-[#64748b]">{{ $event->start_date->format('d M Y, H:i') }} WIB &middot; {{ $event->school?->code ?? 'PUSAT' }}</p>
                            <h3 class="text-lg font-bold text-[#0f172a] leading-snug group-hover:text-[#0084f4] transition">
                                <a href="{{ route('public.jobfair.show', $event->id) }}">{{ $event->title }}</a>
                            </h3>
                            <p class="text-xs text-[#64748b] line-clamp-3 text-justify">{{ $event->description }}</p>
                        </div>
                        <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                            <span class="text-[#64748b]">{{ $event->participants_count }} peserta</span>
                            <x-ui.arrow-link :href="route('public.jobfair.show', $event->id)">Detail &amp; Daftar</x-ui.arrow-link>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white p-12 text-center text-sm text-[#64748b]">Belum ada jadwal Job Fair atau kegiatan aktif.</div>
            @endforelse

            @php $remEvents = $events->count() % 3; @endphp
            @if($events->isNotEmpty() && $remEvents > 0)
                @for($i = 0; $i < (3 - $remEvents); $i++)
                    <div class="hidden md:block bg-[#fafbfc]"></div>
                @endfor
            @endif
        </div>

        @if($events->hasPages())
            <div class="border-t border-slate-300 p-6 bg-[#fafbfc]">{{ $events->links() }}</div>
        @endif
    </div>
</div>
@endsection
