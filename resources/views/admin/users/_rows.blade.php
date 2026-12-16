@php $currentGroupKey = null; @endphp
@foreach($users as $u)
    @php
        $groupKey = $u->school_id !== null ? 'school-' . $u->school_id : 'pusat';
        $groupLabel = $u->school?->name
            ? ($u->school->code . ' | ' . $u->school->name)
            : 'PUSAT (Pengelola Sistem)';
    @endphp
    @if($currentGroupKey !== $groupKey)
        @php $currentGroupKey = $groupKey; @endphp
        <tr data-group-header="{{ $groupKey }}" class="bg-[#f2f6fb] border-y border-slate-300">
            <td colspan="4" class="px-5 py-2">
                <div class="flex items-center justify-between gap-3">
                    <button type="button"
                        @click="toggleGroup('{{ $groupKey }}')"
                        class="inline-flex items-center gap-2 text-left text-[11px] font-bold uppercase tracking-wider text-[#0084f4] transition cursor-pointer">
                        <span>Kelompok: {{ $groupLabel }}</span>
                    </button>
                    <button type="button"
                        @click="toggleGroup('{{ $groupKey }}')"
                        :aria-expanded="(!isGroupCollapsed('{{ $groupKey }}')).toString()"
                        title="Tampilkan atau sembunyikan daftar pengguna kelompok ini"
                        class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-2.5 py-1 text-[11px] font-semibold text-[#0f172a] transition cursor-pointer shrink-0">
                        <span x-text="isGroupCollapsed('{{ $groupKey }}') ? 'Tampilkan' : 'Sembunyikan'">Sembunyikan</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-150"
                            :class="isGroupCollapsed('{{ $groupKey }}') ? '' : 'rotate-180'"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                </div>
            </td>
        </tr>
    @endif
    <tr data-group-row="{{ $groupKey }}" x-show="!isGroupCollapsed('{{ $groupKey }}')" class="hover:bg-[#fafbfc]">
        <td class="px-5 py-3.5">
            <p class="font-bold text-[#0f172a]">{{ $u->name }}</p>
            <p class="text-xs text-[#64748b]">{{ $u->email }} {{ $u->nisn ? '· NISN: ' . $u->nisn : '' }}</p>
        </td>
        <td class="px-5 py-3.5 whitespace-nowrap">
            <span class="border px-2 py-0.5 text-[11px] font-bold {{ $u->isSuperAdmin() ? 'border-slate-900 bg-[#0f172a] text-white' : ($u->isAdminBkk() ? 'border-sky-300 bg-[#f2f6fb] text-[#0084f4]' : 'border-slate-300 bg-[#fafbfc] text-[#64748b]') }}">
                {{ $u->roleLabel() }}
            </span>
        </td>
        <td class="px-5 py-3.5 text-xs">
            @if($u->school)
                <span class="inline-flex items-center gap-1 border border-slate-300 bg-[#fafbfc] px-2 py-0.5 font-semibold text-[#0f172a]">
                    <span class="font-mono font-bold text-[#0084f4]">{{ $u->school->code }}</span>
                    <span>{{ $u->school->name }}</span>
                </span>
            @else
                <span class="font-semibold text-[#0f172a]">Pusat</span>
            @endif
        </td>
        <td class="px-5 py-3.5 text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-1">
                <button type="button" @click="editingId = editingId === {{ $u->id }} ? null : {{ $u->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                    <i data-lucide="pencil" class="h-3 w-3"></i>
                    <span x-text="editingId === {{ $u->id }} ? 'Tutup' : 'Edit'">Edit</span>
                </button>
                @if($u->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}"
                        data-confirm="Hapus pengguna {{ $u->name }} secara permanen?"
                        data-confirm-title="Hapus Pengguna"
                        data-confirm-label="Ya, Hapus"
                        class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" title="Hapus pengguna" class="inline-flex items-center gap-1 border border-transparent px-2 py-1 text-xs font-semibold text-[#64748b] hover:text-[#be123c] hover:bg-rose-50 hover:border-rose-200 transition cursor-pointer">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            <span class="sr-only sm:not-sr-only">Hapus</span>
                        </button>
                    </form>
                @endif
            </div>
        </td>
    </tr>
    <tr data-group-row="{{ $groupKey }}" x-show="!isGroupCollapsed('{{ $groupKey }}') && editingId === {{ $u->id }}" x-cloak class="bg-[#fafbfc]">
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
                            placeholder="Pilih Sekolah"
                            :options="$schools->pluck('name', 'id')->all()"
                            size="lg"
                        />
                    </div>
                @else
                    <input type="hidden" name="role" value="alumni">
                @endif
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Sandi Baru (Kosongkan jika tetap)</label>
                    <x-ui.password-input
                        name="password"
                        minlength="8"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        input-class="w-full border border-slate-300 bg-white px-3 py-2 pr-10 text-sm focus:border-[#0084f4] focus:outline-none"
                    />
                </div>
                <div class="sm:col-span-2 lg:col-span-3 flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <button type="button" @click="editingId = null" class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] cursor-pointer">Batal</button>
                    <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </td>
    </tr>
@endforeach
