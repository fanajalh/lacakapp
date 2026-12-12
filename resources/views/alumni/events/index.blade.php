@extends('layouts.dashboard')

@section('title', 'Kegiatan & Pelatihan BKK | Lacak.app')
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

@if($events->isEmpty())
    <div class="bg-white border border-slate-300 p-10 text-center text-xs text-[#64748b]">Belum ada kegiatan aktif saat ini.</div>
@else
    <div id="alumni-events-feed" data-feed-list class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @include('alumni.events._items', ['events' => $events])
    </div>
    <x-ui.feed-loader :next-url="$events->nextPageUrl()" target="#alumni-events-feed" label="Tampilkan 9 Kegiatan Berikutnya" empty-label="Semua kegiatan aktif sudah ditampilkan." />
@endif
@endsection
