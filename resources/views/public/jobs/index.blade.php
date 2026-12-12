@extends('layouts.app')

@section('title', 'Lowongan Kerja BKK — Lacak.app')

@section('content')
<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300 bg-white">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        {{-- Header & Filter Band (Kotak-Kotak Style + MagangHub Structure) --}}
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
                    <p class="text-xs sm:text-sm text-[#64748b] mt-1">Peluang kerja resmi dari mitra industri BKK Pusat dan sekolah mitra.</p>
                </div>

                <form method="GET" action="{{ route('public.jobs.index') }}" class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto">
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="(string) $schoolId"
                        placeholder="Semua Sumber"
                        :options="['pusat' => 'BKK Pusat (Semua SMK)'] + $schools->pluck('name', 'id')->all()"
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

        {{-- 3-Column Kotak-Kotak Job Grid with Banner --}}
        <div class="grid grid-cols-1 md:grid-cols-3 bg-slate-300 gap-px">
            @forelse($jobs as $job)
                @php $init = strtoupper(substr(preg_replace('/^(PT|CV)\s+/i', '', $job->company_name), 0, 2)); @endphp
                <a href="{{ route('public.jobs.show', $job->id) }}" class="group bg-white hover:bg-[#fafbfc] transition flex flex-col justify-between">
                    {{-- Job Banner --}}
                    <div class="relative h-44 bg-slate-100 border-b border-slate-300 overflow-hidden shrink-0">
                        <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                            alt="{{ $job->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <span class="absolute top-3 left-3 border border-slate-300 bg-white/95 px-2.5 py-0.5 text-[11px] font-bold text-[#0084f4]">
                            {{ $job->school?->code ?? 'BKK PUSAT' }}
                        </span>
                    </div>

                    <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="h-10 w-10 border border-slate-300 bg-[#fafbfc] flex items-center justify-center text-xs font-extrabold text-[#0084f4] shrink-0">
                                    {{ $init }}
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-base font-bold text-[#0f172a] group-hover:text-[#0084f4] transition line-clamp-2">{{ $job->title }}</h2>
                                    <p class="text-xs font-medium text-[#64748b] truncate mt-0.5">{{ $job->company_name }}</p>
                                </div>
                            </div>

                            <p class="text-xs text-[#64748b] line-clamp-2 leading-relaxed text-justify">{{ $job->description }}</p>
                        </div>

                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#475569]">
                                <span class="inline-flex items-center gap-1"><i data-lucide="map-pin" class="h-3.5 w-3.5 text-[#0084f4]"></i>{{ $job->location ?? 'Indonesia' }}</span>
                                <span class="inline-flex items-center gap-1"><i data-lucide="users" class="h-3.5 w-3.5 text-[#0084f4]"></i>{{ $job->job_applications_count }} pelamar</span>
                            </div>

                            <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                                <span class="text-[11px] font-semibold text-[#64748b]">Batas: {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</span>
                                <x-ui.arrow-link>Detail</x-ui.arrow-link>
                            </div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-full bg-white p-12 text-center text-sm text-[#64748b]">
                    Belum ada lowongan aktif yang sesuai pencarian Anda.
                </div>
            @endforelse

            @php $remJobs = $jobs->count() % 3; @endphp
            @if($jobs->isNotEmpty() && $remJobs > 0)
                @for($i = 0; $i < (3 - $remJobs); $i++)
                    <div class="hidden md:block bg-[#fafbfc]"></div>
                @endfor
            @endif
        </div>

        @if($jobs->hasPages())
            <div class="border-t border-slate-300 p-6 bg-[#fafbfc]">{{ $jobs->links() }}</div>
        @endif
    </div>
</div>
@endsection
