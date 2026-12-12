@extends('layouts.dashboard')

@section('title', 'Master Jurusan — Lacak.app Admin')
@section('page_title', 'Master Jurusan')

@section('content')
<div class="space-y-5" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, editingId: null }">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Daftar Program Keahlian (Jurusan)</h2>
            <p class="text-xs text-[#64748b]">Pilihan jurusan yang muncul saat alumni melengkapi profil.</p>
        </div>
        <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span x-text="showForm ? 'Tutup Form' : 'Tambah Jurusan'">Tambah Jurusan</span>
        </button>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <form method="POST" action="{{ route('admin.majors.store') }}" class="grid sm:grid-cols-3 gap-4 items-end">
            @csrf
            @if(auth()->user()->isSuperAdmin())
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Sekolah *</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', $schools->first()?->id ?? '')"
                        :options="$schools->pluck('name', 'id')->all()"
                        :required="true"
                        size="lg"
                    />
                </div>
            @endif
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Kode Jurusan *</label>
                <input type="text" name="code" required placeholder="RPL / TKJ / AKL" class="w-full border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Jurusan *</label>
                <input type="text" name="name" required placeholder="Rekayasa Perangkat Lunak" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-3 flex justify-end">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Jurusan</button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-5 py-3 text-left">Kode</th>
                        <th class="px-5 py-3 text-left">Nama Jurusan</th>
                        <th class="px-5 py-3 text-left">Sekolah</th>
                        <th class="px-5 py-3 text-center">Alumni</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($majors as $major)
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0084f4]">{{ $major->code }}</td>
                            <td class="px-5 py-3.5 font-semibold text-[#0f172a]">{{ $major->name }}</td>
                            <td class="px-5 py-3.5 text-xs text-[#64748b]">{{ $major->school?->name }}</td>
                            <td class="px-5 py-3.5 text-center tabular-nums">{{ $major->alumni_profiles_count }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="editingId = editingId === {{ $major->id }} ? null : {{ $major->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                        <i data-lucide="pencil" class="h-3 w-3"></i>
                                        <span x-text="editingId === {{ $major->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.majors.destroy', $major) }}" onsubmit="return confirm('Hapus jurusan ini?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                            <i data-lucide="trash-2" class="h-3 w-3"></i>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr x-show="editingId === {{ $major->id }}" x-cloak class="bg-[#fafbfc]">
                            <td colspan="5" class="p-5 border-t border-slate-300">
                                <form method="POST" action="{{ route('admin.majors.update', $major) }}" class="grid sm:grid-cols-3 gap-4 items-end">
                                    @csrf @method('PUT')
                                    @if(auth()->user()->isSuperAdmin())
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Sekolah *</label>
                                            <x-ui.dropdown-select
                                                name="school_id"
                                                :value="$major->school_id"
                                                :options="$schools->pluck('name', 'id')->all()"
                                                :required="true"
                                                size="lg"
                                            />
                                        </div>
                                    @endif
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Kode Jurusan *</label>
                                        <input type="text" name="code" required value="{{ $major->code }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm uppercase">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Jurusan *</label>
                                        <input type="text" name="name" required value="{{ $major->name }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div class="sm:col-span-3 flex justify-end gap-2 pt-2 border-t border-slate-200">
                                        <button type="button" @click="editingId = null" class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] cursor-pointer">Batal</button>
                                        <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">{{ $majors->links() }}</div>
    </div>
</div>
@endsection
