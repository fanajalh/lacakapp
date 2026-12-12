@extends('layouts.dashboard')

@section('title', 'Pengguna — Lacak.app Admin')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-5" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, role: '{{ auth()->user()->isSuperAdmin() ? 'admin_bkk' : 'alumni' }}', editingId: null }">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2 flex-1 max-w-xl">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, email, NISN..." class="flex-1 min-w-44 border border-slate-300 bg-[#fafbfc] px-3 py-2 text-xs focus:bg-white">
            @if(auth()->user()->isSuperAdmin())
                <x-ui.dropdown-select
                    name="role"
                    :value="$roleFilter"
                    placeholder="Semua Role"
                    :options="['super_admin' => 'Super Admin', 'admin_bkk' => 'Admin BKK', 'alumni' => 'Alumni']"
                    class="w-40"
                />
            @endif
            <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Cari</button>
        </form>

        <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span x-text="showForm ? 'Tutup Form' : 'Tambah Pengguna'">Tambah Pengguna</span>
        </button>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <h3 class="text-sm font-bold text-[#0f172a] mb-4 pb-3 border-b border-slate-200">Form Buat Akun Pengguna</h3>
        <form method="POST" action="{{ route('admin.users.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Lengkap *</label>
                <input type="text" name="name" required class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Email *</label>
                <input type="email" name="email" required class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">NISN (Opsional, 10 Digit)</label>
                <input type="text" name="nisn" maxlength="10" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            @if(auth()->user()->isSuperAdmin())
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Role *</label>
                    <x-ui.dropdown-select
                        name="role"
                        value="admin_bkk"
                        :options="['admin_bkk' => 'Admin BKK (Admin Sekolah)', 'alumni' => 'Alumni', 'super_admin' => 'Super Admin Pusat']"
                        size="lg"
                        :on-change="'role = val'"
                    />
                </div>
                <div x-show="role !== 'super_admin'">
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Sekolah *</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', '')"
                        placeholder="-- Pilih Sekolah --"
                        :options="$schools->pluck('name', 'id')->all()"
                        size="lg"
                    />
                </div>
            @else
                <input type="hidden" name="role" value="alumni">
            @endif
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Kata Sandi *</label>
                <input type="password" name="password" required minlength="8" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-3 flex justify-end pt-2 border-t border-slate-200">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Pengguna</button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-5 py-3 text-left">Pengguna</th>
                        <th class="px-5 py-3 text-left">Role</th>
                        <th class="px-5 py-3 text-left">Sekolah</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($users as $u)
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#0f172a]">{{ $u->name }}</p>
                                <p class="text-xs text-[#64748b]">{{ $u->email }} {{ $u->nisn ? '· NISN: ' . $u->nisn : '' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="border px-2 py-0.5 text-[11px] font-bold {{ $u->isSuperAdmin() ? 'border-slate-900 bg-[#0f172a] text-white' : ($u->isAdminBkk() ? 'border-sky-300 bg-[#f2f6fb] text-[#0084f4]' : 'border-slate-300 bg-[#fafbfc] text-[#64748b]') }}">
                                    {{ $u->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#64748b]">{{ $u->school?->name ?? 'Pusat' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="editingId = editingId === {{ $u->id }} ? null : {{ $u->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                        <i data-lucide="pencil" class="h-3 w-3"></i>
                                        <span x-text="editingId === {{ $u->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                    </button>
                                    @if($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna ini?')" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                                <i data-lucide="trash-2" class="h-3 w-3"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        <tr x-show="editingId === {{ $u->id }}" x-cloak class="bg-[#fafbfc]">
                            <td colspan="4" class="p-5 border-t border-slate-300" x-data="{ editRole: '{{ $u->role }}' }">
                                <form method="POST" action="{{ route('admin.users.update', $u) }}" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    @csrf @method('PUT')
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Lengkap *</label>
                                        <input type="text" name="name" required value="{{ $u->name }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Email *</label>
                                        <input type="email" name="email" required value="{{ $u->email }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">NISN (Opsional, 10 Digit)</label>
                                        <input type="text" name="nisn" maxlength="10" value="{{ $u->nisn }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    @if(auth()->user()->isSuperAdmin())
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Role *</label>
                                            <x-ui.dropdown-select
                                                name="role"
                                                :value="$u->role"
                                                :options="['admin_bkk' => 'Admin BKK (Admin Sekolah)', 'alumni' => 'Alumni', 'super_admin' => 'Super Admin Pusat']"
                                                size="lg"
                                                :on-change="'editRole = val'"
                                            />
                                        </div>
                                        <div x-show="editRole !== 'super_admin'">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Sekolah *</label>
                                            <x-ui.dropdown-select
                                                name="school_id"
                                                :value="(string) ($u->school_id ?? '')"
                                                placeholder="-- Pilih Sekolah --"
                                                :options="$schools->pluck('name', 'id')->all()"
                                                size="lg"
                                            />
                                        </div>
                                    @else
                                        <input type="hidden" name="role" value="alumni">
                                    @endif
                                    <div>
                                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Sandi Baru (Kosongkan jika tetap)</label>
                                        <input type="password" name="password" minlength="8" placeholder="Minimal 8 karakter" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-3 flex justify-end gap-2 pt-2 border-t border-slate-200">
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
        <div class="p-4 border-t border-slate-200">{{ $users->links() }}</div>
    </div>
</div>
@endsection
