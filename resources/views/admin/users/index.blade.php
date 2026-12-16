@extends('layouts.dashboard')

@section('title', 'Pengguna | Lacak.app Admin')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-4" x-data="{
    showForm: {{ $errors->any() ? 'true' : 'false' }},
    role: '{{ auth()->user()->isSuperAdmin() ? 'admin_bkk' : 'alumni' }}',
    editingId: null,
    collapsedGroups: {},
    isGroupCollapsed(key) {
        return Boolean(this.collapsedGroups[key]);
    },
    toggleGroup(key) {
        this.collapsedGroups[key] = !this.isGroupCollapsed(key);
        if (this.collapsedGroups[key]) {
            this.editingId = null;
        }
    }
}">
    {{-- Header + Tab Role + Filter Bar --}}
    @php
        $userSchoolOptions = ['pusat' => 'Pusat (Super Admin)'];
        if (auth()->user()->isSuperAdmin()) {
            $groupTotals = $schoolGroups->keyBy('key');
            $pusatTotal = $groupTotals->get('pusat')['total'] ?? null;
            $userSchoolOptions = [
                'pusat' => 'Pusat (Super Admin)' . ($pusatTotal !== null ? " ({$pusatTotal})" : ''),
            ];
            foreach ($schools as $sch) {
                $grp = $groupTotals->get((string) $sch->id);
                $suffix = $grp ? " ({$grp['total']})" : '';
                $userSchoolOptions[(string) $sch->id] = $sch->code . ' · ' . $sch->name . $suffix;
            }
        }
    @endphp
    <div class="bg-white border border-slate-300 divide-y divide-slate-200">
        <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#0f172a]">Manajemen Pengguna</h2>
                <p class="text-xs text-[#64748b]">
                    @if(auth()->user()->isSuperAdmin())
                        Kelola akun Super Admin, Admin BKK, dan Alumni per sekolah mitra.
                    @else
                        Daftar akun alumni yang terdaftar di {{ auth()->user()->school?->name ?? 'sekolah Anda' }}.
                    @endif
                </p>
            </div>
            <button type="button" @click="showForm = !showForm"
                :class="showForm ? 'border border-slate-300 bg-white text-[#0f172a] hover:border-[#0f172a]' : 'bg-[#0084f4] hover:bg-[#0267c1] text-white'"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold transition cursor-pointer">
                <i x-show="!showForm" data-lucide="plus" class="h-3.5 w-3.5"></i>
                <i x-show="showForm" x-cloak data-lucide="x" class="h-3.5 w-3.5"></i>
                <span x-text="showForm ? 'Tutup Form' : 'Tambah Pengguna'">Tambah Pengguna</span>
            </button>
        </div>

        @if(auth()->user()->isSuperAdmin())
            <div class="px-5 flex items-center gap-5 overflow-x-auto text-xs">
                @foreach(['' => 'Semua', 'super_admin' => 'Super Admin', 'admin_bkk' => 'Admin BKK', 'alumni' => 'Alumni'] as $k => $lbl)
                    @php
                        $params = array_filter([
                            'role' => $k !== '' ? $k : null,
                            'school_id' => $schoolFilter !== '' ? $schoolFilter : null,
                            'search' => $search !== '' ? $search : null,
                        ], fn ($v) => $v !== null);
                    @endphp
                    <a href="{{ route('admin.users.index', $params) }}"
                        class="py-3 border-b-2 whitespace-nowrap inline-flex items-center gap-1.5 transition {{ $roleFilter === $k ? 'border-[#0f172a] text-[#0f172a] font-bold' : 'border-transparent text-[#64748b] hover:text-[#0f172a] font-medium' }}">
                        <span>{{ $lbl }}</span>
                        <span class="px-1.5 py-0.5 text-[11px] tabular-nums {{ $roleFilter === $k ? 'bg-[#0f172a] text-white' : 'bg-slate-100 text-[#475569]' }}">{{ $roleCounts[$k] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <form method="GET" action="{{ route('admin.users.index') }}" class="px-5 py-3 bg-[#fafbfc] flex flex-col sm:flex-row sm:items-center gap-2.5">
            @if(auth()->user()->isSuperAdmin() && $roleFilter !== '')
                <input type="hidden" name="role" value="{{ $roleFilter }}">
            @endif
            @if(auth()->user()->isSuperAdmin())
                <div class="w-full sm:w-72 shrink-0">
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="$schoolFilter"
                        placeholder="Semua Sekolah & Pusat"
                        :options="$userSchoolOptions"
                        size="sm"
                        :auto-submit="true"
                    />
                </div>
            @endif
            <div class="w-full sm:w-32 shrink-0">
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
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, email, atau NISN..."
                    class="flex-1 min-w-0 border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Cari</button>
                @if($search !== '' || $schoolFilter !== '' || $roleFilter !== '')
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] shrink-0">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Form Buat Pengguna --}}
    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <h3 class="text-sm font-bold text-[#0f172a] mb-4 pb-3 border-b border-slate-200">Form Buat Akun Pengguna</h3>
        <form method="POST" action="{{ route('admin.users.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Lengkap *</label>
                <input type="text" name="name" required value="{{ old('name') }}" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Email *</label>
                <input type="email" name="email" required value="{{ old('email') }}" class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">NISN (Opsional, 10 Digit)</label>
                <input type="text" name="nisn" maxlength="10" value="{{ old('nisn') }}" class="w-full border border-slate-300 px-3 py-2 text-sm">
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
                        placeholder="Pilih Sekolah"
                        :options="$schools->pluck('name', 'id')->all()"
                        size="lg"
                    />
                </div>
            @else
                <input type="hidden" name="role" value="alumni">
            @endif
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Kata Sandi *</label>
                <x-ui.password-input
                    name="password"
                    :required="true"
                    minlength="8"
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                    input-class="w-full border border-slate-300 bg-white px-3 py-2 pr-10 text-sm focus:border-[#0084f4] focus:outline-none"
                />
            </div>
            <div class="sm:col-span-2 lg:col-span-3 flex justify-end pt-2 border-t border-slate-200">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Pengguna</button>
            </div>
        </form>
    </div>

    {{-- Tabel Pengguna Dikelompokkan per Sekolah --}}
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
                <tbody id="admin-users-tbody" data-feed-list class="divide-y divide-slate-200">
                    @if($users->isEmpty())
                        <tr><td colspan="4" class="px-5 py-8 text-center text-xs text-[#64748b]">Belum ada pengguna yang sesuai filter.</td></tr>
                    @else
                        @include('admin.users._rows', ['users' => $users, 'schools' => $schools])
                    @endif
                </tbody>
            </table>
        </div>
        @if($users instanceof \Illuminate\Contracts\Pagination\Paginator && $users->hasMorePages())
            <div class="border-t border-slate-200 bg-[#fafbfc]">
                <x-ui.feed-loader :next-url="$users->nextPageUrl()" target="#admin-users-tbody" :auto-scroll="false" :label="'Ambil ' . $perPage . ' Pengguna Berikutnya'" empty-label="Semua pengguna sudah ditampilkan." />
            </div>
        @elseif($perPage === 'all' && $users->isNotEmpty())
            <div class="border-t border-slate-200 bg-[#fafbfc] px-4 py-2.5 text-center text-[12px] text-[#555555]">
                Menampilkan semua <span class="font-semibold text-[#111111]">{{ number_format($users->count()) }}</span> data pengguna.
            </div>
        @endif
    </div>
</div>
@endsection
