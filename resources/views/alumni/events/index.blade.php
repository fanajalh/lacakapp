@extends('layouts.dashboard')

@section('title', 'Kegiatan & Pelatihan BKK — Lacak.app')
@section('page_title', 'Agenda & Pelatihan BKK')

@section('content')
<div class="bg-white border border-slate-300 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Pengembangan Karier</span>
        <h1 class="text-lg font-bold text-[#0f172a]">Kegiatan, Workshop &amp; Job Fair BKK</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('alumni.events.mine') }}" class="border border-slate-300 bg-[#fafbfc] hover:border-[#0084f4] px-3.5 py-2 text-xs font-semibold text-[#0f172a] transition">
            Kegiatan Saya
        </a>
        <form method="GET" action="{{ route('alumni.events.index') }}" class="flex gap-2">
            <x-ui.dropdown-select
                name="type"
                :value="$type"
                placeholder="Semua Tipe"
                :options="\App\Models\Event::eventTypeLabels()"
                class="w-44"
            />
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari kegiatan..." class="w-44 border border-slate-300 bg-[#fafbfc] px-3 py-2 text-xs focus:bg-white">
            <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-3.5 py-2 text-xs font-semibold transition cursor-pointer">Filter</button>
        </form>
    </div>
</div>

<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($events as $event)
        <div class="bg-white border border-slate-300 flex flex-col justify-between hover:border-[#0084f4] transition">
            <div class="relative h-40 bg-slate-100 border-b border-slate-300 overflow-hidden">
                <img src="{{ $event->banner_url ? asset('storage/' . $event->banner_url) : asset('images/bkk-career-banner.jpg') }}" alt="{{ $event->title }}" class="h-full w-full object-cover">
                <span class="absolute top-3 left-3 bg-white/95 border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">{{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }}</span>
                <span class="absolute top-3 right-3 bg-[#0f172a]/85 text-white px-2.5 py-0.5 text-[11px] font-semibold">{{ \App\Models\Event::locationTypeLabels()[$event->location_type] ?? $event->location_type }}</span>
            </div>
            <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-semibold text-[#64748b]">{{ $event->school?->code ?? 'BKK PUSAT' }}</span>
                        @if($event->is_registered)
                            <span class="bg-[#16a34a] text-white px-2 py-0.5 font-bold">Terdaftar</span>
                        @endif
                    </div>
                    <h2 class="mt-1 text-base font-bold text-[#0f172a]">{{ $event->title }}</h2>
                    <p class="mt-2 text-xs text-[#64748b] line-clamp-3">{{ $event->description }}</p>
                </div>
                <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-[#64748b]">{{ $event->start_date->format('d M Y, H:i') }}</span>
                    <x-ui.arrow-link :href="route('alumni.events.show', $event->id)" variant="dark">Detail &amp; Daftar</x-ui.arrow-link>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white border border-slate-300 p-10 text-center text-xs text-[#64748b]">Belum ada kegiatan aktif saat ini.</div>
    @endforelse
</div>

<div>{{ $events->links() }}</div>
@endsection
