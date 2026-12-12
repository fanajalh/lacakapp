@extends('layouts.dashboard')

@section('title', 'Tracking Lamaran | Lacak.app')
@section('page_title', 'Tracking Status Lamaran Kerja Saya')

@section('content')
<div class="bg-white border border-slate-300 p-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Riwayat Pelamaran</span>
        <h1 class="text-lg font-bold text-[#0f172a]">Tracking Lamaran Saya</h1>
    </div>
    <a href="{{ route('alumni.jobs.index') }}" class="inline-flex items-center gap-1.5 bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition">
        <i data-lucide="search" class="h-3.5 w-3.5"></i>
        <span>Cari Lowongan Lain</span>
    </a>
</div>

@if($applications->isEmpty())
    <div class="bg-white border border-slate-300 p-10 text-center text-xs text-[#64748b]">
        Anda belum pernah melamar pekerjaan. <a href="{{ route('alumni.jobs.index') }}" class="font-bold text-[#0084f4] hover:underline">Lihat lowongan tersedia</a>.
    </div>
@else
    <div id="alumni-applications-feed" data-feed-list class="space-y-4" x-data="{ editingAppId: null }">
        @include('alumni.jobs._application_items', ['applications' => $applications])
    </div>
    <x-ui.feed-loader :next-url="$applications->nextPageUrl()" target="#alumni-applications-feed" label="Tampilkan 10 Lamaran Berikutnya" empty-label="Semua riwayat lamaran sudah ditampilkan." />
@endif
@endsection
