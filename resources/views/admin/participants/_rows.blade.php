@foreach($participants as $row)
    <tr class="hover:bg-[#fafbfc]" :class="selectedIds.includes({{ $row->id }}) ? 'bg-[#f2f6fb]/60' : ''">
        <td class="px-4 py-3 align-top">
            <input type="checkbox" :value="{{ $row->id }}" x-model.number="selectedIds"
                class="h-4 w-4 border-slate-300 text-[#0084f4] cursor-pointer mt-0.5">
        </td>
        <td class="px-4 py-3 align-top space-y-1">
            <p class="font-bold text-[#0f172a]">{{ $row->user?->name }}</p>
            <p class="text-[11px] text-[#64748b]">
                {{ $row->user?->email }}
                @if($row->user?->nisn)
                    &middot; NISN: {{ $row->user->nisn }}
                @endif
            </p>
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                @if($row->user?->school)
                    <span class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-1.5 py-0.5 font-bold text-[#0084f4]">
                        {{ $row->user->school->code }} &middot; {{ $row->user->school->name }}
                    </span>
                @endif
                <span class="text-[#64748b]">
                    {{ $row->user?->alumniProfile?->major?->name ?? 'Jurusan belum diisi' }}
                    @if($row->user?->alumniProfile?->graduation_year)
                        ({{ $row->user->alumniProfile->graduation_year }})
                    @endif
                </span>
            </div>
        </td>
        <td class="px-4 py-3 align-top">
            <p class="font-semibold text-[#0f172a]">{{ $row->event?->title ?? '[Dihapus]' }}</p>
            <p class="text-xs text-[#64748b]">{{ $row->event?->start_date?->format('d M Y, H:i') }}</p>
        </td>
        <td class="px-4 py-3 align-top text-xs">
            <p class="font-mono font-bold text-[#0f172a]">{{ $row->ticket_code ?? '-' }}</p>
            <p class="text-[11px] text-[#64748b]">Daftar: {{ $row->created_at->format('d M Y, H:i') }}</p>
            @if($row->checked_in_at)
                <p class="text-[11px] font-semibold text-[#16a34a]">Hadir: {{ $row->checked_in_at->format('d M Y, H:i') }}</p>
            @endif
        </td>
        <td class="px-4 py-3 align-top">
            <form method="POST" action="{{ route('admin.participants.status', $row) }}" class="flex items-center gap-1.5">
                @csrf @method('PATCH')
                <x-ui.dropdown-select
                    name="status"
                    :value="$row->status"
                    :options="\App\Models\EventParticipant::statusLabels()"
                    size="sm"
                    class="min-w-[130px]"
                />
                <button type="submit" class="border border-slate-300 bg-white hover:bg-[#0f172a] hover:text-white hover:border-[#0f172a] text-[#0f172a] px-3 py-1.5 text-xs font-semibold transition cursor-pointer shrink-0">Simpan</button>
            </form>
        </td>
        <td class="px-4 py-3 align-top text-right whitespace-nowrap">
            <form method="POST" action="{{ route('admin.participants.destroy', $row) }}"
                data-confirm="Hapus peserta {{ $row->user?->name }} dari daftar kegiatan ini?"
                data-confirm-title="Hapus Peserta Kegiatan"
                data-confirm-label="Ya, Hapus"
                class="inline">
                @csrf @method('DELETE')
                <button type="submit" title="Hapus peserta" class="inline-flex items-center gap-1 border border-transparent px-2 py-1.5 text-xs font-semibold text-[#64748b] hover:text-[#be123c] hover:bg-rose-50 hover:border-rose-200 transition cursor-pointer">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                    <span class="sr-only sm:not-sr-only">Hapus</span>
                </button>
            </form>
        </td>
    </tr>
@endforeach
