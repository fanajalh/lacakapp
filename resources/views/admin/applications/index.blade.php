@extends('layouts.dashboard')

@section('title', 'Lamaran Kerja | Lacak.app Admin')
@section('page_title', 'Review & Tracking Lamaran Masuk')

@section('content')
@php
    $pageIds = $applications->pluck('id')->values()->all();
@endphp

<div class="space-y-4" x-data="{
    selectedIds: [],
    pageIds: @js($pageIds),
    copiedHrd: false,
    get allSelected() {
        return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
    },
    toggleAll() {
        if (this.allSelected) {
            this.selectedIds = [];
        } else {
            this.selectedIds = [...this.pageIds];
        }
    }
}" @lacak-feed-appended.window="if ($event.detail?.target === '#admin-applications-tbody' && Array.isArray($event.detail.ids)) { pageIds = [...new Set([...pageIds, ...$event.detail.ids])]; }">
    {{-- Filter Lowongan, Asal Sekolah & Tab Status --}}
    <div class="bg-white border border-slate-300 divide-y divide-slate-200">
        <div class="p-3.5 flex flex-wrap items-center gap-1.5 text-xs font-semibold">
            @foreach(['' => 'Semua', 'pending' => 'Menunggu BKK', 'reviewed' => 'Ditinjau BKK', 'forwarded' => 'Diserahkan ke HRD', 'accepted' => 'Diterima', 'rejected' => 'Tidak Lolos'] as $k => $lbl)
                @php
                    $params = array_filter([
                        'job_id' => $jobId > 0 ? $jobId : null,
                        'school_id' => $schoolId > 0 ? $schoolId : null,
                        'search' => $search !== '' ? $search : null,
                        'status' => $k !== '' ? $k : null,
                    ], fn ($v) => $v !== null);
                @endphp
                <a href="{{ route('admin.applications.index', $params) }}"
                    class="border px-3 py-1.5 whitespace-nowrap transition {{ $status === $k ? 'border-[#0f172a] bg-[#0f172a] text-white' : 'border-slate-300 bg-white text-[#64748b] hover:border-[#0084f4] hover:text-[#0f172a]' }}">
                    {{ $lbl }} <span class="opacity-75">({{ $statusCounts[$k] ?? 0 }})</span>
                </a>
            @endforeach
        </div>

        @if(auth()->user()->isSuperAdmin() && $schoolBreakdown->isNotEmpty())
            <div class="px-3.5 py-3 bg-[#fafbfc] space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">
                    Asal Sekolah Pelamar {{ $selectedJob ? 'pada Lowongan Ini' : '(Semua Lowongan)' }}:
                </p>
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('admin.applications.index', array_filter(['job_id' => $jobId > 0 ? $jobId : null, 'status' => $status !== '' ? $status : null, 'search' => $search !== '' ? $search : null])) }}"
                        class="border px-3 py-1.5 transition {{ $schoolId === 0 ? 'border-[#0084f4] bg-[#f2f6fb] text-[#0084f4] font-bold' : 'border-slate-300 bg-white text-[#475569] hover:border-[#0084f4]' }}">
                        Semua Sekolah ({{ $schoolBreakdown->sum('total') }})
                    </a>
                    @foreach($schoolBreakdown as $sb)
                        @if($sb['school_id'] > 0)
                            <a href="{{ route('admin.applications.index', array_filter(['job_id' => $jobId > 0 ? $jobId : null, 'school_id' => $sb['school_id'], 'status' => $status !== '' ? $status : null, 'search' => $search !== '' ? $search : null])) }}"
                                class="border px-3 py-1.5 transition {{ $schoolId === $sb['school_id'] ? 'border-[#0084f4] bg-[#f2f6fb] text-[#0084f4] font-bold' : 'border-slate-300 bg-white text-[#0f172a] hover:border-[#0084f4]' }}">
                                <span class="font-bold">{{ $sb['code'] }}</span>
                                <span class="text-[#64748b] ml-1">{{ $sb['total'] }} pelamar</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.applications.index') }}" class="px-3.5 py-3 bg-[#fafbfc] flex flex-col lg:flex-row lg:items-stretch gap-2.5">
            @if($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="w-full lg:w-72 shrink-0">
                <x-ui.dropdown-select
                    name="job_id"
                    :value="$jobId > 0 ? (string) $jobId : ''"
                    placeholder="Semua Lowongan Kerja"
                    :options="$jobs->mapWithKeys(fn ($j) => [$j->id => $j->title . ' (' . $j->company_name . ')'])->all()"
                    size="sm"
                    onChange="$nextTick(() => $el.closest('form').requestSubmit())"
                />
            </div>
            @if(auth()->user()->isSuperAdmin())
                <div class="w-full lg:w-60 shrink-0">
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="$schoolId > 0 ? (string) $schoolId : ''"
                        placeholder="Semua Sekolah Pelamar"
                        :options="$schools->pluck('name', 'id')->all()"
                        size="sm"
                        onChange="$nextTick(() => $el.closest('form').requestSubmit())"
                    />
                </div>
            @endif
            <div class="w-full sm:w-40 shrink-0">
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
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NISN, atau email pelamar..."
                    class="border border-slate-300 bg-white px-3 py-1.5 text-xs flex-1 min-w-0 focus:border-[#0084f4] focus:outline-none">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Filter</button>
                @if($jobId > 0 || $schoolId > 0 || $search !== '')
                    <a href="{{ route('admin.applications.index', $status !== '' ? ['status' => $status] : []) }}"
                        class="inline-flex items-center border border-slate-300 bg-white hover:border-[#0f172a] px-3 py-1.5 text-xs font-semibold text-[#475569] shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Panel Aksi Lowongan Terpilih: Link Review HRD & Tandai Sisa Tidak Lolos --}}
    @if($selectedJob)
        @php
            $canManageHrdLink = auth()->user()->isSuperAdmin() || $selectedJob->school_id === auth()->user()->school_id;
            $hrdUrl = ($selectedJob->hrd_token_enabled && $selectedJob->hrd_token)
                ? route('hrd.review.show', $selectedJob->hrd_token)
                : null;
        @endphp
        <div class="bg-white border border-slate-300 p-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Kontrol Lowongan Terpilih</p>
                    <h2 class="text-sm font-bold text-[#0f172a]">{{ $selectedJob->title }} &middot; {{ $selectedJob->company_name }}</h2>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($canManageHrdLink)
                        <form method="POST" action="{{ route('admin.jobs.hrd-link', $selectedJob) }}" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 border px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $selectedJob->hrd_token_enabled ? 'border-emerald-300 bg-emerald-50 text-[#16a34a] hover:bg-emerald-100' : 'border-[#0084f4] bg-[#0084f4] text-white hover:bg-[#0267c1]' }}">
                                <i data-lucide="link-2" class="h-3.5 w-3.5"></i>
                                <span>{{ $selectedJob->hrd_token_enabled ? 'Nonaktifkan Link HRD' : 'Aktifkan Link Review HRD' }}</span>
                            </button>
                        </form>
                    @endif

                    @if(($statusCounts['forwarded'] ?? 0) > 0)
                        <form method="POST" action="{{ route('admin.applications.reject-remaining', $selectedJob) }}"
                            data-confirm="Tandai semua {{ $statusCounts['forwarded'] }} pelamar berstatus Diserahkan ke HRD sebagai Tidak Lolos?"
                            data-confirm-title="Konfirmasi Tidak Lolos Massal"
                            data-confirm-label="Ya, Tandai Tidak Lolos"
                            class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 border border-rose-300 bg-rose-50 hover:bg-[#be123c] text-[#be123c] hover:text-white px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                                <i data-lucide="user-x" class="h-3.5 w-3.5"></i>
                                <span>Tandai Sisa ({{ $statusCounts['forwarded'] }}) Tidak Lolos</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($canManageHrdLink && $hrdUrl)
                <div class="border border-sky-200 bg-[#f2f6fb] p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-[#0f172a]">Link Review Khusus HRD (tanpa perlu login):</p>
                        <p class="font-mono text-[11px] text-[#0084f4] truncate">{{ $hrdUrl }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                            @click="window.lacakCopyText(@js($hrdUrl)).then(ok => { if (ok) { copiedHrd = true; setTimeout(() => copiedHrd = false, 2000); } })"
                            class="border border-slate-300 bg-white hover:border-[#0084f4] px-3 py-1.5 font-semibold text-[#0f172a] cursor-pointer">
                            <span x-text="copiedHrd ? 'Link Disalin!' : 'Salin Link HRD'">Salin Link HRD</span>
                        </button>
                        <a href="{{ $hrdUrl }}" target="_blank" data-no-spa
                            class="border border-slate-300 bg-white hover:border-[#0084f4] px-3 py-1.5 font-semibold text-[#0084f4]">
                            Buka Portal HRD
                        </a>
                        <form method="POST" action="{{ route('admin.jobs.hrd-link', $selectedJob) }}"
                            data-confirm="Buat ulang token link HRD? Link lama tidak akan berlaku lagi."
                            data-confirm-title="Acak Ulang Link HRD"
                            data-confirm-label="Ya, Buat Ulang"
                            class="inline">
                            @csrf
                            <input type="hidden" name="regenerate" value="1">
                            <button type="submit" class="border border-slate-300 bg-white hover:border-amber-500 px-2.5 py-1.5 text-[11px] font-semibold text-[#64748b] hover:text-amber-700 cursor-pointer">
                                Acak Ulang
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Bulk Update Bar --}}
    <form method="POST" action="{{ route('admin.applications.bulk-status') }}"
        class="bg-white border border-slate-300 p-3.5 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        @csrf @method('PATCH')
        <template x-for="id in selectedIds" :key="'bulk-' + id">
            <input type="hidden" name="application_ids[]" :value="id">
        </template>

        <div class="flex items-center gap-2.5 text-xs shrink-0">
            <span class="inline-flex items-center justify-center h-6 min-w-[24px] px-1.5 font-bold bg-[#0f172a] text-white tabular-nums" x-text="selectedIds.length">0</span>
            <span class="font-semibold text-[#475569]">pelamar dipilih untuk aksi massal</span>
        </div>

        <div class="flex flex-wrap items-center gap-2 flex-1 xl:justify-end">
            <div class="min-w-[175px]">
                <x-ui.dropdown-select
                    name="status"
                    value="forwarded"
                    :options="\App\Models\JobApplication::statusLabels()"
                    size="sm"
                />
            </div>
            <input type="text" name="admin_notes" placeholder="Catatan massal (opsional, misal: Jadwal tes / info HRD)..."
                class="border border-slate-300 px-3 py-1.5 text-xs flex-1 min-w-[200px] max-w-md">
            <button type="submit" :disabled="selectedIds.length === 0"
                class="bg-[#0084f4] hover:bg-[#0267c1] disabled:bg-slate-300 disabled:cursor-not-allowed text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">
                Terapkan ke Terpilih
            </button>
        </div>
    </form>

    {{-- Tabel Lamaran --}}
    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-4 py-3 text-left w-10">
                            <input type="checkbox" :checked="allSelected" @change="toggleAll()" aria-label="Pilih semua di halaman ini"
                                class="h-4 w-4 border-slate-300 text-[#0084f4] cursor-pointer">
                        </th>
                        <th class="px-4 py-3 text-left">Pelamar &amp; Asal Sekolah</th>
                        <th class="px-4 py-3 text-left">Lowongan</th>
                        <th class="px-4 py-3 text-left">CV &amp; Surat Lamaran</th>
                        <th class="px-4 py-3 text-left">Update Status &amp; Catatan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="admin-applications-tbody" data-feed-list class="divide-y divide-slate-200">
                    @if($applications->isEmpty())
                        <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada lamaran masuk sesuai filter.</td></tr>
                    @else
                        @include('admin.applications._rows', ['applications' => $applications])
                    @endif
                </tbody>
            </table>
        </div>
        @if($applications instanceof \Illuminate\Contracts\Pagination\Paginator && $applications->hasMorePages())
            <div class="border-t border-slate-200 bg-[#fafbfc]">
                <x-ui.feed-loader :next-url="$applications->nextPageUrl()" target="#admin-applications-tbody" :auto-scroll="false" :label="'Ambil ' . $perPage . ' Lamaran Berikutnya'" empty-label="Semua lamaran sudah ditampilkan." />
            </div>
        @elseif($perPage === 'all' && $applications->isNotEmpty())
            <div class="border-t border-slate-200 bg-[#fafbfc] px-4 py-2.5 text-center text-[12px] text-[#555555]">
                Menampilkan semua <span class="font-semibold text-[#111111]">{{ number_format($applications->count()) }}</span> data lamaran.
            </div>
        @endif
    </div>
</div>
@endsection
