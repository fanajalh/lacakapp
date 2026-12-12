@extends('layouts.dashboard')

@section('title', 'Master Jurusan | Lacak.app Admin')
@section('page_title', 'Master Jurusan')

@section('content')
<div class="space-y-4" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, editingId: null }">
    <div class="bg-white border border-slate-300 divide-y divide-slate-200">
        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#0f172a]">Daftar Program Keahlian (Jurusan) per Sekolah</h2>
                <p class="text-xs text-[#64748b]">Pilihan jurusan yang muncul saat alumni melengkapi profil sesuai asal SMK.</p>
            </div>
            <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                <span x-text="showForm ? 'Tutup Form' : 'Tambah Jurusan'">Tambah Jurusan</span>
            </button>
        </div>

        @if(auth()->user()->isSuperAdmin() && $schoolBreakdown->isNotEmpty())
            <div class="px-4 py-3 bg-[#fafbfc] space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Filter Cepat Jurusan per Sekolah:</p>
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('admin.majors.index', array_filter(['search' => $search !== '' ? $search : null])) }}"
                        class="border px-3 py-1.5 transition {{ $schoolId === 0 ? 'border-[#0084f4] bg-[#f2f6fb] text-[#0084f4] font-bold' : 'border-slate-300 bg-white text-[#475569] hover:border-[#0084f4]' }}">
                        Semua Sekolah ({{ $schoolBreakdown->sum('total') }})
                    </a>
                    @foreach($schoolBreakdown as $sb)
                        <a href="{{ route('admin.majors.index', array_filter(['school_id' => $sb['school_id'], 'search' => $search !== '' ? $search : null])) }}"
                            class="border px-3 py-1.5 transition {{ $schoolId === $sb['school_id'] ? 'border-[#0084f4] bg-[#f2f6fb] text-[#0084f4] font-bold' : 'border-slate-300 bg-white text-[#0f172a] hover:border-[#0084f4]' }}">
                            <span class="font-bold">{{ $sb['code'] }}</span>
                            <span class="text-[#64748b] ml-1">{{ $sb['name'] }} ({{ $sb['total'] }})</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.majors.index') }}" class="px-4 py-3 bg-[#fafbfc] flex flex-col sm:flex-row sm:items-stretch gap-2.5">
            @if(auth()->user()->isSuperAdmin())
                <div class="w-full sm:w-72 shrink-0">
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
            <div class="flex items-stretch gap-2 flex-1 min-w-0">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode atau nama jurusan..."
                    class="flex-1 min-w-0 border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-[#0084f4] focus:outline-none">
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Cari</button>
                @if($schoolId > 0 || $search !== '')
                    <a href="{{ route('admin.majors.index') }}" class="inline-flex items-center border border-slate-300 bg-white hover:border-[#0f172a] px-3 py-1.5 text-xs font-semibold text-[#475569] shrink-0">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <form method="POST" action="{{ route('admin.majors.store') }}" class="grid sm:grid-cols-3 gap-4 items-end">
            @csrf
            @if(auth()->user()->isSuperAdmin())
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Sekolah *</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', $schoolId > 0 ? (string) $schoolId : ($schools->first()?->id ?? ''))"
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
                        <th class="px-5 py-3 text-left">Asal Sekolah</th>
                        <th class="px-5 py-3 text-center">Alumni</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @php $currentSchoolId = null; @endphp
                    @forelse($majors as $major)
                        @if(auth()->user()->isSuperAdmin() && $currentSchoolId !== $major->school_id)
                            @php $currentSchoolId = $major->school_id; @endphp
                            <tr class="bg-[#f2f6fb] border-y border-slate-300">
                                <td colspan="5" class="px-5 py-2 text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">
                                    {{ $major->school?->code ?? 'SMK' }} &middot; {{ $major->school?->name ?? 'Sekolah' }}
                                </td>
                            </tr>
                        @endif
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0084f4]">{{ $major->code }}</td>
                            <td class="px-5 py-3.5 font-semibold text-[#0f172a]">{{ $major->name }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                @if($major->school)
                                    <span class="inline-flex items-center gap-1 border border-slate-300 bg-[#fafbfc] px-2 py-0.5 font-semibold text-[#0f172a]">
                                        <span class="font-mono font-bold text-[#0084f4]">{{ $major->school->code }}</span>
                                        <span>{{ $major->school->name }}</span>
                                    </span>
                                @else
                                    <span class="text-[#64748b]">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center font-bold tabular-nums">{{ $major->alumni_profiles_count }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="editingId = editingId === {{ $major->id }} ? null : {{ $major->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                        <i data-lucide="pencil" class="h-3 w-3"></i>
                                        <span x-text="editingId === {{ $major->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.majors.destroy', $major) }}"
                                        data-confirm="Hapus jurusan {{ $major->name }} dari {{ $major->school?->name ?? 'sekolah ini' }}?"
                                        data-confirm-title="Hapus Jurusan"
                                        data-confirm-label="Ya, Hapus"
                                        class="inline">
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
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-xs text-[#64748b]">Belum ada master jurusan yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($majors->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $majors->links() }}</div>
        @endif
    </div>
</div>
@endsection
