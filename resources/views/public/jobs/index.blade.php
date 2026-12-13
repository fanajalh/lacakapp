@extends('layouts.app')

@section('title', 'Lowongan Kerja BKK | Lacak.app')
@section('meta_description', 'Daftar lowongan kerja terbaru resmi dari BKK SMK dan mitra industri.')

@section('content')
<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300 bg-white">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        <div class="p-6 sm:p-10 border-b border-slate-300 bg-[#fafbfc] space-y-5">
            <nav class="flex items-center gap-2 text-xs text-[#64748b]">
                <a href="{{ route('home') }}" class="hover:text-[#0084f4]">Beranda</a>
                <span>&rsaquo;</span>
                <span class="font-bold text-[#0f172a]">Lowongan Kerja</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5">
                <div>
                    <span class="text-xs font-bold text-[#0084f4]">BURSA KERJA KHUSUS SMK</span>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0f172a] mt-1">Lowongan Kerja BKK SMK</h1>
                    <p class="text-xs sm:text-sm text-[#64748b] mt-1">Menampilkan lowongan terbaru dari BKK Pusat dan sekolah mitra.</p>
                </div>

                <form method="GET" action="{{ route('public.jobs.index') }}" class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto">
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="(string) $schoolId"
                        placeholder="Semua Sumber"
                        :options="['pusat' => 'BKK Pusat (Semua SMK)'] + $schools->pluck('name', 'id')->all()"
                        :auto-submit="true"
                        class="w-full sm:w-48"
                    />
                    <div class="flex gap-2 flex-1">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari posisi, perusahaan, kota..."
                            class="flex-1 min-w-0 sm:w-64 border border-slate-300 bg-white px-3.5 py-2.5 text-xs focus:border-[#0084f4] focus:outline-none">
                        <button type="submit" class="shrink-0 bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2.5 text-xs font-bold transition cursor-pointer">Cari</button>
                    </div>
                </form>
            </div>
        </div>

        @if($jobs->isEmpty())
            <div class="bg-white p-12 text-center text-sm text-[#64748b]">
                Belum ada lowongan aktif yang sesuai pencarian Anda.
            </div>
        @else
            <div id="public-jobs-feed" data-feed-list data-grid-cols="3" class="grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
                @include('public.jobs._items', ['jobs' => $jobs])
                @php $remJobs = $jobs->count() % 3; @endphp
                @if($remJobs > 0)
                    @for($i = 0; $i < (3 - $remJobs); $i++)
                        <div class="hidden md:block bg-[#fafbfc]" data-grid-spacer></div>
                    @endfor
                @endif
            </div>
            @if($jobs->hasMorePages())
                <div class="border-t border-slate-300 bg-[#fafbfc]">
                    <x-ui.feed-loader :next-url="$jobs->nextPageUrl()" target="#public-jobs-feed" label="Tampilkan 9 Lowongan Berikutnya" empty-label="Semua lowongan aktif sudah ditampilkan." />
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
