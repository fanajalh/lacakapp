@extends('layouts.dashboard')

@section('title', 'Lowongan Kerja — Lacak.app Admin')
@section('page_title', 'Lowongan Kerja BKK')

@section('content')
<div class="space-y-5" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, editingId: null }">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Daftar Lowongan Kerja</h2>
            <p class="text-xs text-[#64748b]">Lowongan aktif otomatis tampil di Portal Alumni sesuai target sekolah.</p>
        </div>
        <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span x-text="showForm ? 'Tutup Form' : 'Tambah Lowongan'">Tambah Lowongan</span>
        </button>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <h3 class="text-sm font-bold text-[#0f172a] mb-4 pb-3 border-b border-slate-200">Publikasikan Lowongan Baru</h3>
        <form method="POST" action="{{ route('admin.jobs.store') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
            @csrf
            @if(auth()->user()->isSuperAdmin())
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Target Sekolah</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', '')"
                        placeholder="Pusat / Semua SMK (Nasional)"
                        :options="$schools->pluck('name', 'id')->all()"
                        size="lg"
                    />
                </div>
            @endif
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Posisi *</label>
                <input type="text" name="title" required placeholder="Junior Web Developer" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Perusahaan *</label>
                <input type="text" name="company_name" required placeholder="PT Griyasoft Nusantara" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Lokasi</label>
                <input type="text" name="location" placeholder="Purwokerto" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Batas Lamaran</label>
                <input type="date" name="expires_at" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Banner / Poster Loker (Opsional)</label>
                <input type="file" name="banner" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi Pekerjaan *</label>
                <textarea name="description" rows="3" required class="w-full border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Persyaratan *</label>
                <textarea name="requirements" rows="3" required class="w-full border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="border-slate-300 text-[#0084f4]">
                    <span>Langsung tayangkan</span>
                </label>
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Lowongan</button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-5 py-3 text-left">Lowongan</th>
                        <th class="px-5 py-3 text-left">Lingkup</th>
                        <th class="px-5 py-3 text-center">Pelamar</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($jobs as $job)
                        @php $canEdit = auth()->user()->isSuperAdmin() || $job->school_id === auth()->user()->school_id; @endphp
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <img src="{{ !empty($job->images) && isset($job->images[0]) ? asset('storage/' . $job->images[0]) : asset('images/bkk-career-banner.jpg') }}"
                                        alt="{{ $job->title }}" class="h-11 w-16 object-cover border border-slate-300 shrink-0">
                                    <div>
                                        <p class="font-bold text-[#0f172a]">{{ $job->title }}</p>
                                        <p class="text-xs text-[#64748b]">{{ $job->company_name }} &middot; Batas: {{ $job->expires_at?->format('d M Y') ?? 'Terbuka' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-[#0084f4] font-bold">{{ $job->school?->code ?? 'PUSAT' }}</td>
                            <td class="px-5 py-3.5 text-center font-bold tabular-nums">{{ $job->job_applications_count }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="border px-2 py-0.5 text-[11px] font-bold {{ $job->is_active ? 'border-emerald-300 bg-emerald-50 text-[#16a34a]' : 'border-slate-300 bg-slate-100 text-[#64748b]' }}">
                                    {{ $job->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($canEdit)
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="editingId = editingId === {{ $job->id }} ? null : {{ $job->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                            <i data-lucide="pencil" class="h-3 w-3"></i>
                                            <span x-text="editingId === {{ $job->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('admin.jobs.toggle', $job) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-2.5 py-1.5 text-xs font-semibold text-[#0084f4] hover:bg-[#0084f4] hover:text-white hover:border-[#0084f4] transition cursor-pointer">{{ $job->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.jobs.destroy', $job) }}" onsubmit="return confirm('Hapus lowongan ini?')" class="inline">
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
                            <tr x-show="editingId === {{ $job->id }}" x-cloak class="bg-[#fafbfc]">
                                <td colspan="5" class="p-5 border-t border-slate-300">
                                    <form method="POST" action="{{ route('admin.jobs.update', $job) }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
                                        @csrf @method('PUT')
                                        @if(auth()->user()->isSuperAdmin())
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Target Sekolah</label>
                                                <x-ui.dropdown-select
                                                    name="school_id"
                                                    :value="(string) ($job->school_id ?? '')"
                                                    placeholder="Pusat / Semua SMK (Nasional)"
                                                    :options="$schools->pluck('name', 'id')->all()"
                                                    size="lg"
                                                />
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Posisi *</label>
                                            <input type="text" name="title" required value="{{ $job->title }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Perusahaan *</label>
                                            <input type="text" name="company_name" required value="{{ $job->company_name }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Lokasi</label>
                                            <input type="text" name="location" value="{{ $job->location }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Batas Lamaran</label>
                                            <input type="date" name="expires_at" value="{{ $job->expires_at?->format('Y-m-d') }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Ganti Banner / Poster (Opsional)</label>
                                            <input type="file" name="banner" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Deskripsi Pekerjaan *</label>
                                            <textarea name="description" rows="3" required class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">{{ $job->description }}</textarea>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Persyaratan *</label>
                                            <textarea name="requirements" rows="3" required class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">{{ $job->requirements }}</textarea>
                                        </div>
                                        <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                                            <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                                                <input type="checkbox" name="is_active" value="1" @checked($job->is_active) class="border-slate-300 text-[#0084f4]">
                                                <span>Lowongan Aktif</span>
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
        <div class="p-4 border-t border-slate-200">{{ $jobs->links() }}</div>
    </div>
</div>
@endsection
