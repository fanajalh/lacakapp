@extends('layouts.dashboard')

@section('title', 'Peserta Kegiatan — Lacak.app Admin')
@section('page_title', 'Daftar Peserta Kegiatan BKK')

@section('content')
<div class="bg-white border border-slate-300">
    <div class="px-5 py-4 border-b border-slate-300 bg-[#fafbfc]">
        <h2 class="text-sm font-bold text-[#0f172a]">Manajemen Kehadiran Peserta</h2>
    </div>
    <div class="overflow-x-auto lg:overflow-visible">
        <table class="min-w-full divide-y divide-slate-300 text-sm">
            <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                <tr>
                    <th class="px-4 py-3 text-left">Peserta (Alumni)</th>
                    <th class="px-4 py-3 text-left">Kegiatan</th>
                    <th class="px-4 py-3 text-left">Tanggal Daftar</th>
                    <th class="px-4 py-3 text-left">Status Kehadiran</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($participants as $row)
                    <tr class="hover:bg-[#fafbfc]">
                        <td class="px-4 py-3">
                            <p class="font-bold text-[#0f172a]">{{ $row->user?->name }}</p>
                            <p class="text-xs text-[#64748b]">{{ $row->user?->school?->name }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-[#0f172a]">{{ $row->event?->title ?? '[Dihapus]' }}</p>
                            <p class="text-xs text-[#64748b]">{{ $row->event?->start_date?->format('d M Y, H:i') }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-[#64748b]">{{ $row->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.participants.status', $row) }}" class="flex items-center gap-2">
                                @csrf @method('PATCH')
                                <x-ui.dropdown-select
                                    name="status"
                                    :value="$row->status"
                                    :options="\App\Models\EventParticipant::statusLabels()"
                                    size="sm"
                                    class="min-w-[130px]"
                                />
                                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-3 py-1.5 text-xs font-semibold transition cursor-pointer">Simpan</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.participants.destroy', $row) }}" onsubmit="return confirm('Hapus peserta kegiatan ini?')" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-xs text-[#64748b]">Belum ada peserta kegiatan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-200">{{ $participants->links() }}</div>
</div>
@endsection
