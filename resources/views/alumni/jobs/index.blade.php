@extends('layouts.dashboard')

@section('title', 'Lowongan Kerja BKK — Lacak.app')
@section('page_title', 'Bursa Kerja Khusus (Lowongan BKK)')

@section('content')
<div class="bg-white border border-slate-300 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Bursa Kerja Aktif</span>
        <h1 class="text-lg font-bold text-[#0f172a]">Lowongan Kerja Sekolah &amp; BKK Pusat</h1>
    </div>
    <form method="GET" action="{{ route('alumni.jobs.index') }}" class="flex gap-2 w-full sm:w-auto">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari posisi, perusahaan, lokasi..."
            class="w-full sm:w-72 border border-slate-300 bg-[#fafbfc] px-3.5 py-2 text-xs focus:bg-white focus:border-[#0084f4] focus:outline-none">
        <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Cari</button>
    </form>
</div>

<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($jobs as $job)
        <div class="bg-white border border-slate-300 flex flex-col justify-between hover:border-[#0084f4] transition">
            <div class="relative h-40 bg-slate-100 border-b border-slate-300 overflow-hidden">
                <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}" alt="{{ $job->title }}" class="h-full w-full object-cover">
                <span class="absolute top-3 left-3 bg-white/95 border border-slate-300 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">{{ $job->school?->code ?? 'BKK PUSAT' }}</span>
                @if($job->is_applied)
                    <span class="absolute top-3 right-3 bg-[#16a34a] text-white px-2.5 py-0.5 text-[11px] font-bold">Sudah Dilamar</span>
                @endif
            </div>
            <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                <div>
                    <p class="text-xs font-bold text-[#0084f4]">{{ $job->company_name }}</p>
                    <h2 class="mt-1 text-base font-bold text-[#0f172a]">{{ $job->title }}</h2>
                    <p class="mt-2 text-xs text-[#64748b] line-clamp-3 leading-relaxed">{{ $job->description }}</p>
                </div>
                <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-[#64748b]">{{ $job->location ?? 'Indonesia' }}</span>
                    <x-ui.arrow-link :href="route('alumni.jobs.show', $job->id)" variant="dark">Lihat &amp; Lamar</x-ui.arrow-link>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white border border-slate-300 p-10 text-center text-xs text-[#64748b]">
            Belum ada lowongan yang sesuai pencarian Anda.
        </div>
    @endforelse
</div>

<div>{{ $jobs->links() }}</div>
@endsection
