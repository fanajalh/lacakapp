@extends('layouts.dashboard')

@section('title', 'Kegiatan & Event | Lacak.app Admin')
@section('page_title', 'Kegiatan & Pelatihan BKK')

@section('content')
<div class="space-y-5" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, editingId: null }">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Daftar Kegiatan BKK</h2>
            <p class="text-xs text-[#64748b]">Job fair, bootcamp, pelatihan, dan webinar karier untuk alumni.</p>
        </div>
        <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span x-text="showForm ? 'Tutup Form' : 'Buat Kegiatan'">Buat Kegiatan</span>
        </button>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <h3 class="text-sm font-bold text-[#0f172a] mb-4 pb-3 border-b border-slate-200">Form Kegiatan Baru</h3>
        <form method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
            @csrf
            @if(auth()->user()->isSuperAdmin())
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Target Sekolah</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', '')"
                        placeholder="Pusat / Semua SMK"
                        :options="$schools->pluck('name', 'id')->all()"
                        size="lg"
                    />
                </div>
            @endif
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Kegiatan *</label>
                <input type="text" name="title" required placeholder="Job Fair / Workshop CV" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Detail Tempat / Link Meeting</label>
                <input type="text" name="location_details" placeholder="Aula Sekolah / Zoom Link" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Tipe *</label>
                    <x-ui.dropdown-select
                        name="event_type"
                        :value="old('event_type', array_key_first(\App\Models\Event::eventTypeLabels()))"
                        :options="\App\Models\Event::eventTypeLabels()"
                        size="md"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Lokasi *</label>
                    <x-ui.dropdown-select
                        name="location_type"
                        :value="old('location_type', array_key_first(\App\Models\Event::locationTypeLabels()))"
                        :options="\App\Models\Event::locationTypeLabels()"
                        size="md"
                    />
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Mulai *</label>
                    <input type="datetime-local" name="start_date" required class="w-full border border-slate-300 px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Selesai</label>
                    <input type="datetime-local" name="end_date" class="w-full border border-slate-300 px-2.5 py-2 text-xs">
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Banner Kegiatan (Opsional)</label>
                <input type="file" name="banner" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi *</label>
                <textarea name="description" rows="3" required class="w-full border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="border-slate-300 text-[#0084f4]">
                    <span>Langsung aktifkan pendaftaran</span>
                </label>
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Kegiatan</button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-5 py-3 text-left">Kegiatan</th>
                        <th class="px-5 py-3 text-left">Jadwal</th>
                        <th class="px-5 py-3 text-center">Peserta</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($events as $event)
                        @php $canEdit = auth()->user()->isSuperAdmin() || $event->school_id === auth()->user()->school_id; @endphp
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#0f172a]">{{ $event->title }}</p>
                                <p class="text-xs text-[#64748b]">{{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }} &middot; {{ $event->school?->code ?? 'PUSAT' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#64748b]">{{ $event->start_date->format('d M Y, H:i') }}</td>
                            <td class="px-5 py-3.5 text-center font-bold tabular-nums">
                                <a href="{{ route('admin.participants.index', ['event_id' => $event->id]) }}"
                                    class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] hover:border-[#0084f4] px-2.5 py-1 text-xs font-bold text-[#0084f4] transition">
                                    <span>{{ $event->participants_count }} Peserta</span>
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="border px-2 py-0.5 text-[11px] font-bold {{ $event->is_active ? 'border-emerald-300 bg-emerald-50 text-[#16a34a]' : 'border-slate-300 bg-slate-100 text-[#64748b]' }}">
                                    {{ $event->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($canEdit)
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="editingId = editingId === {{ $event->id }} ? null : {{ $event->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                            <i data-lucide="pencil" class="h-3 w-3"></i>
                                            <span x-text="editingId === {{ $event->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('admin.events.toggle', $event) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-2.5 py-1.5 text-xs font-semibold text-[#0084f4] hover:bg-[#0084f4] hover:text-white hover:border-[#0084f4] transition cursor-pointer">{{ $event->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.events.destroy', $event) }}" data-confirm="Hapus kegiatan ini?" data-confirm-title="Hapus Kegiatan BKK" data-confirm-label="Ya, Hapus" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                                <i data-lucide="trash-2" class="h-3 w-3"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="border border-slate-200 bg-[#fafbfc] px-2.5 py-1 text-[11px] font-semibold text-slate-400">Read-only (Pusat)</span>
                                @endif
                            </td>
                        </tr>
                        @if($canEdit)
                            <tr x-show="editingId === {{ $event->id }}" x-cloak class="bg-[#fafbfc]">
                                <td colspan="5" class="p-5 border-t border-slate-300">
                                    <form method="POST" action="{{ route('admin.events.update', $event) }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
                                        @csrf @method('PUT')
                                        @if(auth()->user()->isSuperAdmin())
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Target Sekolah</label>
                                                <x-ui.dropdown-select
                                                    name="school_id"
                                                    :value="(string) ($event->school_id ?? '')"
                                                    placeholder="Pusat / Semua SMK"
                                                    :options="$schools->pluck('name', 'id')->all()"
                                                    size="lg"
                                                />
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Kegiatan *</label>
                                            <input type="text" name="title" required value="{{ $event->title }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Detail Tempat / Link Meeting</label>
                                            <input type="text" name="location_details" value="{{ $event->location_details }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Tipe *</label>
                                                <x-ui.dropdown-select
                                                    name="event_type"
                                                    :value="$event->event_type"
                                                    :options="\App\Models\Event::eventTypeLabels()"
                                                    size="md"
                                                />
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Lokasi *</label>
                                                <x-ui.dropdown-select
                                                    name="location_type"
                                                    :value="$event->location_type"
                                                    :options="\App\Models\Event::locationTypeLabels()"
                                                    size="md"
                                                />
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Mulai *</label>
                                                <input type="datetime-local" name="start_date" required value="{{ $event->start_date?->format('Y-m-d\TH:i') }}" class="w-full border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Selesai</label>
                                                <input type="datetime-local" name="end_date" value="{{ $event->end_date?->format('Y-m-d\TH:i') }}" class="w-full border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                            </div>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Ganti Banner (Opsional)</label>
                                            <input type="file" name="banner" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi *</label>
                                            <textarea name="description" rows="3" required class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">{{ $event->description }}</textarea>
                                        </div>
                                        <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                                            <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                                                <input type="checkbox" name="is_active" value="1" @checked($event->is_active) class="border-slate-300 text-[#0084f4]">
                                                <span>Kegiatan Aktif</span>
                                            </label>
                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="editingId = null" class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] cursor-pointer">Batal</button>
                                                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">{{ $events->links() }}</div>
    </div>
</div>
@endsection
