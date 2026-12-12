@extends('layouts.dashboard')

@section('title', 'Profil Alumni | Lacak.app Admin')
@section('page_title', 'Rekap Master Profil Alumni')

@section('content')
<div class="bg-white border border-slate-300 divide-y divide-slate-200">
    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Master Data Profil Alumni</h2>
            <p class="text-xs text-[#64748b]">Menampilkan identitas sekolah asal, jurusan, tahun lulus, kontak, dan status tracer alumni.</p>
        </div>
    </div>

    @if(auth()->user()->isSuperAdmin() && $schoolBreakdown->isNotEmpty())
        <div class="px-4 py-3 bg-[#fafbfc] space-y-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Kelompok Alumni per Sekolah:</p>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('admin.alumni.index', array_filter(['tracer_status' => $tracerStatus !== '' ? $tracerStatus : null, 'search' => $search !== '' ? $search : null])) }}"
                    class="border px-3 py-1.5 transition {{ $schoolId === 0 ? 'border-[#0084f4] bg-[#f2f6fb] text-[#0084f4] font-bold' : 'border-slate-300 bg-white text-[#475569] hover:border-[#0084f4]' }}">
                    Semua Sekolah ({{ $schoolBreakdown->sum('total') }})
                </a>
                @foreach($schoolBreakdown as $sb)
                    @if($sb['school_id'] > 0)
                        <a href="{{ route('admin.alumni.index', array_filter(['school_id' => $sb['school_id'], 'tracer_status' => $tracerStatus !== '' ? $tracerStatus : null, 'search' => $search !== '' ? $search : null])) }}"
                            class="border px-3 py-1.5 transition {{ $schoolId === $sb['school_id'] ? 'border-[#0084f4] bg-[#f2f6fb] text-[#0084f4] font-bold' : 'border-slate-300 bg-white text-[#0f172a] hover:border-[#0084f4]' }}">
                            <span class="font-bold">{{ $sb['code'] }}</span>
                            <span class="text-[#64748b] ml-1">{{ $sb['name'] }} ({{ $sb['total'] }})</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.alumni.index') }}" class="px-4 py-3 bg-[#fafbfc] flex flex-col lg:flex-row lg:items-stretch gap-2.5">
        @if(auth()->user()->isSuperAdmin())
            <div class="w-full lg:w-56 shrink-0">
                <x-ui.dropdown-select
                    name="school_id"
                    :value="$schoolId > 0 ? (string) $schoolId : ''"
                    placeholder="Semua Sekolah"
                    :options="$schools->pluck('name', 'id')->all()"
                    size="sm"
                    onChange="$nextTick(() => $el.closest('form').requestSubmit())"
                />
            </div>
        @endif
        <div class="w-full lg:w-56 shrink-0">
            <x-ui.dropdown-select
                name="major_id"
                :value="$majorId > 0 ? (string) $majorId : ''"
                placeholder="Semua Jurusan"
                :options="$majors->mapWithKeys(fn ($m) => [$m->id => $m->code . ' | ' . $m->name])->all()"
                size="sm"
                onChange="$nextTick(() => $el.closest('form').requestSubmit())"
            />
        </div>
        <div class="w-full lg:w-44 shrink-0">
            <x-ui.dropdown-select
                name="tracer_status"
                :value="$tracerStatus"
                placeholder="Semua Status Tracer"
                :options="\App\Models\TracerSubmission::statusLabels() + ['none' => 'Belum Mengisi']"
                size="sm"
                onChange="$nextTick(() => $el.closest('form').requestSubmit())"
            />
        </div>
        <div class="w-full lg:w-36 shrink-0">
            <x-ui.dropdown-select
                name="per_page"
                :value="(string) $perPage"
                :options="['10' => 'Ambil 10', '25' => 'Ambil 25', '50' => 'Ambil 50', '100' => 'Ambil 100', 'all' => 'Semua Data']"
                size="sm"
                :searchable="false"
                onChange="$nextTick(() => $el.closest('form').requestSubmit())"
            />
        </div>
        <div class="flex items-stretch gap-2 flex-1 min-w-0">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NISN, atau email..."
                class="flex-1 min-w-0 border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
            <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Cari</button>
            @if($search !== '' || $schoolId > 0 || $majorId > 0 || $tracerStatus !== '')
                <a href="{{ route('admin.alumni.index') }}" class="inline-flex items-center border border-slate-300 bg-white hover:border-[#0f172a] px-3 py-1.5 text-xs font-semibold text-[#475569] shrink-0">Reset</a>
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
@endsection
