@extends('layouts.dashboard')

@section('title', 'Sekolah Mitra | Lacak.app Admin')
@section('page_title', 'Sekolah Mitra (SMK)')

@section('content')
<div class="space-y-5" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, editingId: null }">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Daftar Sekolah Mitra</h2>
            <p class="text-xs text-[#64748b]">Kelola SMK yang terhubung dalam satu sistem Lacak.app.</p>
        </div>
        <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span x-text="showForm ? 'Tutup Form' : 'Tambah Sekolah'">Tambah Sekolah</span>
        </button>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <h3 class="text-sm font-bold text-[#0f172a] mb-4 pb-3 border-b border-slate-200">Form Tambah Sekolah Baru</h3>
        <form method="POST" action="{{ route('admin.schools.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Sekolah *</label>
                <input type="text" name="name" required placeholder="SMKN 4 Purwokerto" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Kode Unik *</label>
                <input type="text" name="code" required placeholder="SMKN4PWT" class="w-full border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Email</label>
                <input type="email" name="email" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Telepon</label>
                <input type="text" name="phone" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Alamat</label>
                <input type="text" name="address" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="border-slate-300 text-[#0084f4]">
                    <span>Aktif (muncul di pilihan registrasi alumni)</span>
                </label>
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Sekolah</button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-5 py-3 text-left">Sekolah</th>
                        <th class="px-5 py-3 text-left">Kode</th>
                        <th class="px-5 py-3 text-center">Jurusan</th>
                        <th class="px-5 py-3 text-center">Pengguna</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($schools as $school)
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#0f172a]">{{ $school->name }}</p>
                                <p class="text-xs text-[#64748b]">{{ $school->address ?? $school->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0084f4]">{{ $school->code }}</td>
                            <td class="px-5 py-3.5 text-center tabular-nums">{{ $school->majors_count }}</td>
                            <td class="px-5 py-3.5 text-center tabular-nums">{{ $school->users_count }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="border px-2 py-0.5 text-[11px] font-bold {{ $school->is_active ? 'border-emerald-300 bg-emerald-50 text-[#16a34a]' : 'border-slate-300 bg-slate-100 text-[#64748b]' }}">
                                    {{ $school->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="editingId = editingId === {{ $school->id }} ? null : {{ $school->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                        <i data-lucide="pencil" class="h-3 w-3"></i>
                                        <span x-text="editingId === {{ $school->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.schools.destroy', $school) }}" data-confirm="Hapus sekolah ini?" data-confirm-title="Hapus Sekolah Mitra" data-confirm-label="Ya, Hapus" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                            <i data-lucide="trash-2" class="h-3 w-3"></i>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr x-show="editingId === {{ $school->id }}" x-cloak class="bg-[#fafbfc]">
                            <td colspan="6" class="p-5 border-t border-slate-300">
                                <form method="POST" action="{{ route('admin.schools.update', $school) }}" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    @csrf @method('PUT')
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Sekolah *</label>
                                        <input type="text" name="name" required value="{{ $school->name }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Kode Unik *</label>
                                        <input type="text" name="code" required value="{{ $school->code }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm uppercase">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Email</label>
                                        <input type="email" name="email" value="{{ $school->email }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Telepon</label>
                                        <input type="text" name="phone" value="{{ $school->phone }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Alamat</label>
                                        <input type="text" name="address" value="{{ $school->address }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                                        <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                                            <input type="checkbox" name="is_active" value="1" @checked($school->is_active) class="border-slate-300 text-[#0084f4]">
                                            <span>Aktif</span>
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="editingId = null" class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] cursor-pointer">Batal</button>
                                            <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                                        </div>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">{{ $schools->links() }}</div>
    </div>
</div>
@endsection
