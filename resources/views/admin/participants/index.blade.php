@extends('layouts.dashboard')

@section('title', 'Peserta Kegiatan | Lacak.app Admin')
@section('page_title', 'Daftar Peserta Kegiatan BKK & Job Fair')

@section('content')
@php
    $pageIds = $participants->pluck('id')->values()->all();
    $partSchoolOptions = [];
    if (auth()->user()->isSuperAdmin()) {
        $sbMap = $schoolBreakdown->keyBy('school_id');
        foreach ($schools as $sch) {
            $sb = $sbMap->get($sch->id);
            $cnt = $sb['total'] ?? 0;
            $att = $sb['attended'] ?? 0;
            $partSchoolOptions[(string) $sch->id] = $sch->code . ' · ' . $sch->name . " ({$cnt}, {$att} hadir)";
        }
    }
@endphp

<div class="space-y-4" x-data="{
    selectedIds: [],
    pageIds: @js($pageIds),
    get allSelected() {
        return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
    },
    toggleAll() {
        this.selectedIds = this.allSelected ? [] : [...this.pageIds];
    }
}" @lacak-feed-appended.window="if ($event.detail?.target === '#admin-participants-tbody' && Array.isArray($event.detail.ids)) { pageIds = [...new Set([...pageIds, ...$event.detail.ids])]; }">
    {{-- Header + Tab Status + Filter Bar Terpadu --}}
    <div class="bg-white border border-slate-300 divide-y divide-slate-200">
        <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#0f172a]">
                    {{ $selectedEvent ? 'Peserta: ' . $selectedEvent->title : 'Manajemen Kehadiran & Tiket Peserta' }}
                </h2>
                <p class="text-xs text-[#64748b]">
                    @if($selectedEvent)
                        Jadwal: {{ $selectedEvent->start_date?->format('d M Y, H:i') }} WIB &middot; Gunakan Scan QR di lokasi acara untuk absensi cepat.
                    @else
                        Pantau peserta Job Fair dan kegiatan BKK beserta status kehadiran tiket QR.
                    @endif
                </p>
            </div>
            <a href="{{ route('admin.participants.scan', $eventId > 0 ? ['event_id' => $eventId] : []) }}"
                class="inline-flex items-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-bold transition">
                <i data-lucide="qr-code" class="h-4 w-4"></i>
                <span>Scan QR Absensi</span>
            </a>
        </div>

        <div class="px-5 flex items-center gap-5 overflow-x-auto text-xs">
            @foreach(['' => 'Semua', 'registered' => 'Terdaftar', 'attended' => 'Hadir', 'cancelled' => 'Dibatalkan'] as $k => $lbl)
                @php
                    $params = array_filter([
                        'event_id' => $eventId > 0 ? $eventId : null,
                        'school_id' => $schoolId > 0 ? $schoolId : null,
                        'status' => $k !== '' ? $k : null,
                        'search' => $search !== '' ? $search : null,
                    ], fn ($v) => $v !== null);
                @endphp
                <a href="{{ route('admin.participants.index', $params) }}"
                    class="py-3 border-b-2 whitespace-nowrap inline-flex items-center gap-1.5 transition {{ $status === $k ? 'border-[#0f172a] text-[#0f172a] font-bold' : 'border-transparent text-[#64748b] hover:text-[#0f172a] font-medium' }}">
                    <span>{{ $lbl }}</span>
                    <span class="px-1.5 py-0.5 text-[11px] tabular-nums {{ $status === $k ? 'bg-[#0f172a] text-white' : 'bg-slate-100 text-[#475569]' }}">{{ $statusCounts[$k] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.participants.index') }}" class="px-5 py-3 bg-[#fafbfc] flex flex-col lg:flex-row lg:items-center gap-2.5">
            @if($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="w-full lg:w-64 shrink-0">
                <x-ui.dropdown-select
                    name="event_id"
                    :value="$eventId > 0 ? (string) $eventId : ''"
                    placeholder="Semua Kegiatan / Job Fair"
                    :options="$events->mapWithKeys(fn ($e) => [$e->id => $e->title])->all()"
                    size="sm"
                    :auto-submit="true"
                />
            </div>
            @if(auth()->user()->isSuperAdmin())
                <div class="w-full lg:w-64 shrink-0">
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="$schoolId > 0 ? (string) $schoolId : ''"
                        placeholder="Semua Sekolah"
                        :options="$partSchoolOptions"
                        size="sm"
                        :auto-submit="true"
                    />
                </div>
            @endif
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
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NISN, email, kode tiket..."
                    class="border border-slate-300 bg-white px-3 py-1.5 text-xs flex-1 min-w-0 focus:border-[#0084f4] focus:outline-none">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Cari</button>
                @if($eventId > 0 || $schoolId > 0 || $search !== '')
                    <a href="{{ route('admin.participants.index', $status !== '' ? ['status' => $status] : []) }}"
                        class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] shrink-0">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Bulk Update Bar (muncul kontekstual saat ada peserta dicentang) --}}
    <form method="POST" action="{{ route('admin.participants.bulk-status') }}"
        x-show="selectedIds.length > 0" x-cloak
        class="bg-[#f2f6fb] border border-[#0084f4] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        @csrf @method('PATCH')
        <template x-for="id in selectedIds" :key="'p-bulk-' + id">
            <input type="hidden" name="participant_ids[]" :value="id">
        </template>

        <div class="flex items-center gap-2.5 text-xs">
            <span class="inline-flex items-center justify-center h-6 min-w-[24px] px-1.5 font-bold bg-[#0084f4] text-white tabular-nums" x-text="selectedIds.length">0</span>
            <span class="font-semibold text-[#0f172a]">peserta dipilih</span>
            <button type="button" @click="selectedIds = []" class="text-[11px] font-semibold text-[#64748b] hover:text-[#0f172a] underline cursor-pointer">Batal</button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="min-w-[155px]">
                <x-ui.dropdown-select
                    name="status"
                    value="attended"
                    :options="\App\Models\EventParticipant::statusLabels()"
                    size="sm"
                />
            </div>
            <button type="submit"
                class="bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer">
                Terapkan Status
            </button>
        </div>
    </form>

    {{-- Tabel Peserta --}}
    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-4 py-3 text-left w-10">
                            <input type="checkbox" :checked="allSelected" @change="toggleAll()" aria-label="Pilih semua peserta"
                                class="h-4 w-4 border-slate-300 text-[#0084f4] cursor-pointer">
                        </th>
                        <th class="px-4 py-3 text-left">Peserta &amp; Asal Sekolah</th>
                        <th class="px-4 py-3 text-left">Kegiatan</th>
                        <th class="px-4 py-3 text-left">Tiket &amp; Check-in</th>
                        <th class="px-4 py-3 text-left">Status Kehadiran</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="admin-participants-tbody" data-feed-list class="divide-y divide-slate-200">
                    @if($participants->isEmpty())
                        <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada peserta kegiatan sesuai filter.</td></tr>
                    @else
                        @include('admin.participants._rows', ['participants' => $participants])
                    @endif
                </tbody>
            </table>
        </div>
        @if($participants instanceof \Illuminate\Contracts\Pagination\Paginator && $participants->hasMorePages())
            <div class="border-t border-slate-200 bg-[#fafbfc]">
                <x-ui.feed-loader :next-url="$participants->nextPageUrl()" target="#admin-participants-tbody" :auto-scroll="false" :label="'Ambil ' . $perPage . ' Peserta Berikutnya'" empty-label="Semua peserta sudah ditampilkan." />
            </div>
        @elseif($perPage === 'all' && $participants->isNotEmpty())
            <div class="border-t border-slate-200 bg-[#fafbfc] px-4 py-2.5 text-center text-[12px] text-[#555555]">
                Menampilkan semua <span class="font-semibold text-[#111111]">{{ number_format($participants->count()) }}</span> data peserta.
            </div>
        @endif
    </div>
</div>
@endsection
