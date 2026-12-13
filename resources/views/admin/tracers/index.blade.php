@extends('layouts.dashboard')

@section('title', 'Laporan Tracer Study | Lacak.app Admin')
@section('page_title', 'Laporan Tracer Study & Export Excel')

@section('content')
<div class="bg-white border border-slate-300 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <x-ui.dropdown-select
            name="status"
            :value="$status"
            placeholder="Semua Status"
            :options="\App\Models\TracerSubmission::statusLabels()"
            size="sm"
            :auto-submit="true"
            class="w-44"
        />

        @if(auth()->user()->isSuperAdmin())
            <x-ui.dropdown-select
                name="school_id"
                :value="(string) $schoolId"
                placeholder="Semua Sekolah"
                :options="$schools->pluck('name', 'id')->all()"
                size="sm"
                :auto-submit="true"
                class="w-56"
            />
        @endif

        <x-ui.dropdown-select
            name="per_page"
            :value="(string) $perPage"
            :options="['10' => '10 baris', '25' => '25 baris', '50' => '50 baris', '100' => '100 baris', 'all' => 'Semua']"
            size="sm"
            :searchable="false"
            class="w-28"
            :auto-submit="true"
        />

        @if($status !== '' || $schoolId > 0)
            <a href="{{ route('admin.tracers.index') }}" class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-[#64748b] hover:text-[#0f172a]">Reset</a>
        @endif
    </form>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.analytics.index') }}" class="inline-flex items-center justify-center gap-2 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] text-[#0f172a] px-4 py-2 text-xs font-semibold transition">
            <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i>
            <span>Pusat Analitik &amp; Kop PDF</span>
        </a>
        <a href="{{ route('admin.tracers.export') }}" download data-download data-no-spa class="inline-flex items-center justify-center gap-2 bg-[#16a34a] hover:bg-emerald-700 text-white px-4 py-2 text-xs font-semibold transition">
            <i data-lucide="download" class="h-3.5 w-3.5"></i>
            <span>Export Excel (.xlsx)</span>
        </a>
    </div>
</div>

<div class="bg-white border border-slate-300">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-300 text-sm">
            <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                <tr>
                    <th class="px-4 py-3 text-left">Alumni &amp; Sekolah</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Rincian Aktivitas</th>
                    <th class="px-4 py-3 text-center">Linearitas</th>
                    <th class="px-4 py-3 text-left">Tanggal Lapor</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="admin-tracers-tbody" data-feed-list class="divide-y divide-slate-200">
                @if($submissions->isEmpty())
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada data Tracer Study.</td></tr>
                @else
                    @include('admin.tracers._rows', ['submissions' => $submissions])
                @endif
            </tbody>
        </table>
    </div>
    @if($submissions instanceof \Illuminate\Contracts\Pagination\Paginator && $submissions->hasMorePages())
        <div class="border-t border-slate-200 bg-[#fafbfc]">
            <x-ui.feed-loader :next-url="$submissions->nextPageUrl()" target="#admin-tracers-tbody" :auto-scroll="false" :label="'Ambil ' . $perPage . ' Laporan Berikutnya'" empty-label="Semua laporan sudah ditampilkan." />
        </div>
    @elseif($perPage === 'all' && $submissions->isNotEmpty())
        <div class="border-t border-slate-200 bg-[#fafbfc] px-4 py-2.5 text-center text-[12px] text-[#555555]">
            Menampilkan semua <span class="font-semibold text-[#111111]">{{ number_format($submissions->count()) }}</span> data laporan tracer.
        </div>
    @endif
</div>
@endsection
