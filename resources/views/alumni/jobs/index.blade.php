@extends('layouts.dashboard')

@section('title', 'Lowongan Kerja BKK | Lacak.app')
@section('page_title', 'Bursa Kerja Khusus (Lowongan BKK)')

@section('content')
<div class="bg-white border border-slate-300 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Bursa Kerja Aktif</span>
        <h1 class="text-lg font-bold text-[#0f172a]">Lowongan Kerja Seluruh Mitra BKK</h1>
    </div>
    <form method="GET" action="{{ route('alumni.jobs.index') }}" class="flex gap-2 w-full sm:w-auto">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari posisi, perusahaan, lokasi..."
            class="w-full sm:w-72 border border-slate-300 bg-[#fafbfc] px-3.5 py-2 text-xs focus:bg-white focus:border-[#0084f4] focus:outline-none">
        <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Cari</button>
    </form>
</div>

@if($jobs->isEmpty())
    <div class="bg-white border border-slate-300 p-10 text-center text-xs text-[#64748b]">
        Belum ada lowongan yang sesuai pencarian Anda.
    </div>
@else
    <div id="alumni-jobs-feed" data-feed-list class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @include('alumni.jobs._items', ['jobs' => $jobs])
    </div>
    <x-ui.feed-loader :next-url="$jobs->nextPageUrl()" target="#alumni-jobs-feed" label="Tampilkan 9 Lowongan Berikutnya" empty-label="Semua lowongan aktif sudah ditampilkan." />
@endif
@endsection
