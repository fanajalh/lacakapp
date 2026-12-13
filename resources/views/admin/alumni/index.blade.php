@extends('layouts.dashboard')

@section('title', 'Profil Alumni | Lacak.app Admin')
@section('page_title', 'Rekap Master Profil Alumni')

@section('content')
@php
    $alumniSchoolOptions = [];
    if (auth()->user()->isSuperAdmin()) {
        $sbMap = $schoolBreakdown->keyBy('school_id');
        foreach ($schools as $sch) {
            $cnt = $sbMap->get($sch->id)['total'] ?? 0;
            $alumniSchoolOptions[(string) $sch->id] = $sch->code . ' · ' . $sch->name . " ({$cnt})";
        }
    }
@endphp

<div class="space-y-4">
<div class="bg-white border border-slate-300 divide-y divide-slate-200">
    <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Master Data Profil Alumni</h2>
            <p class="text-xs text-[#64748b]">Menampilkan identitas sekolah asal, jurusan, tahun lulus, kontak, dan status tracer alumni.</p>
        </div>
        @if(auth()->user()->isSuperAdmin() && $schoolBreakdown->isNotEmpty())
            <span class="text-xs font-semibold text-[#64748b] tabular-nums">Total: <strong class="text-[#0f172a]">{{ number_format($schoolBreakdown->sum('total')) }}</strong> alumni</span>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.alumni.index') }}" class="px-5 py-3 bg-[#fafbfc] flex flex-col lg:flex-row lg:items-center gap-2.5">
        @if(auth()->user()->isSuperAdmin())
            <div class="w-full lg:w-60 shrink-0">
                <x-ui.dropdown-select
                    name="school_id"
                    :value="$schoolId > 0 ? (string) $schoolId : ''"
                    placeholder="Semua Sekolah"
                    :options="$alumniSchoolOptions"
                    size="sm"
                    :auto-submit="true"
                />
            </div>
        @endif
        <div class="w-full lg:w-52 shrink-0">
            <x-ui.dropdown-select
                name="major_id"
                :value="$majorId > 0 ? (string) $majorId : ''"
                placeholder="Semua Jurusan"
                :options="$majors->mapWithKeys(fn ($m) => [$m->id => $m->code . ' · ' . $m->name])->all()"
                size="sm"
                :auto-submit="true"
            />
        </div>
        <div class="w-full lg:w-44 shrink-0">
            <x-ui.dropdown-select
                name="tracer_status"
                :value="$tracerStatus"
                placeholder="Semua Status Tracer"
                :options="\App\Models\TracerSubmission::statusLabels() + ['none' => 'Belum Mengisi']"
                size="sm"
                :auto-submit="true"
            />
        </div>
        <div class="w-full lg:w-28 shrink-0">
            <x-ui.dropdown-select
                name="per_page"
                :value="(string) $perPage"
                :options="['10' => '10 baris', '25' => '25 baris', '50' => '50 baris', '100' => '100 baris', 'all' => 'Semua']"
                size="sm"
                :searchable="false"
                :auto-submit="true"
            />
        </div>
        <div class="flex items-stretch gap-2 flex-1 min-w-0">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NISN, atau email..."
                class="flex-1 min-w-0 border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
            <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Cari</button>
            @if($search !== '' || $schoolId > 0 || $majorId > 0 || $tracerStatus !== '')
                <a href="{{ route('admin.alumni.index') }}" class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] shrink-0">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="bg-white border border-slate-300" x-data="{ editingId: null }">
    <div class="overflow-x-auto lg:overflow-visible">
        <table class="min-w-full divide-y divide-slate-300 text-sm">
            <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                <tr>
                    <th class="px-4 py-3 text-left">Alumni</th>
                    <th class="px-4 py-3 text-left">Asal Sekolah &amp; Jurusan</th>
                    <th class="px-4 py-3 text-center">Lulus</th>
                    <th class="px-4 py-3 text-left">Status Tracer</th>
                    <th class="px-4 py-3 text-left">Kontak &amp; Resume</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="admin-alumni-tbody" data-feed-list class="divide-y divide-slate-200">
                @if($profiles->isEmpty())
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada profil alumni yang sesuai filter.</td></tr>
                @else
                    @include('admin.alumni._rows', ['profiles' => $profiles, 'allMajors' => $allMajors])
                @endif
            </tbody>
        </table>
    </div>
    @if($profiles instanceof \Illuminate\Contracts\Pagination\Paginator && $profiles->hasMorePages())
        <div class="border-t border-slate-200 bg-[#fafbfc]">
            <x-ui.feed-loader :next-url="$profiles->nextPageUrl()" target="#admin-alumni-tbody" :auto-scroll="false" :label="'Ambil ' . $perPage . ' Alumni Berikutnya'" empty-label="Semua alumni sudah ditampilkan." />
        </div>
    @elseif($perPage === 'all' && $profiles->isNotEmpty())
        <div class="border-t border-slate-200 bg-[#fafbfc] px-4 py-2.5 text-center text-[12px] text-[#555555]">
            Menampilkan semua <span class="font-semibold text-[#111111]">{{ number_format($profiles->count()) }}</span> data alumni.
        </div>
    @endif
</div>
</div>
@endsection
