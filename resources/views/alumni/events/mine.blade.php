@extends('layouts.dashboard')

@section('title', 'Kegiatan Saya | Lacak.app')
@section('page_title', 'Kegiatan yang Saya Ikuti')

@section('content')
<div class="bg-white border border-slate-300 p-5 flex items-center justify-between gap-3">
    <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Partisipasi</span>
        <h1 class="text-lg font-bold text-[#0f172a]">Daftar Kegiatan Saya</h1>
    </div>
    <a href="{{ route('alumni.events.index') }}" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition">Cari Kegiatan</a>
</div>

<div class="bg-white border border-slate-300 divide-y divide-slate-300">
    @forelse($participants as $row)
        @php
            $badge = match($row->status) {
                'attended' => 'bg-emerald-50 border-emerald-300 text-[#16a34a]',
                'cancelled' => 'bg-rose-50 border-rose-300 text-[#be123c]',
                default => 'bg-[#f2f6fb] border-sky-300 text-[#0084f4]',
            };
        @endphp
        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#0f172a]">
                    @if($row->event)
                        <a href="{{ route('alumni.events.show', $row->event->slug) }}" class="hover:text-[#0084f4]">{{ $row->event->title }}</a>
                    @else
                        [Kegiatan dihapus]
                    @endif
                </h2>
                <p class="text-xs text-[#64748b] mt-0.5">{{ $row->event?->start_date?->format('d M Y, H:i') }} &middot; {{ $row->event?->location_details ?? '-' }}</p>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 mt-1">
                    <span>Mendaftar pada {{ $row->created_at->format('d M Y, H:i') }}</span>
                    @if($row->ticket_code)
                        <span class="font-mono font-bold text-[#0f172a] bg-[#fafbfc] border border-slate-300 px-2 py-0.5">Tiket: {{ $row->ticket_code }}</span>
                    @endif
                    @if($row->checked_in_at)
                        <span class="text-[#16a34a] font-semibold">Check-in: {{ $row->checked_in_at->format('d M Y, H:i') }}</span>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                <span class="border px-3 py-1 text-xs font-bold {{ $badge }}">{{ $row->statusLabel() }}</span>
                @if($row->ticket_code && $row->status !== 'cancelled')
                    <a href="{{ route('alumni.events.ticket', $row->ticket_code) }}"
                        class="inline-flex items-center gap-1.5 bg-[#0f172a] hover:bg-[#0084f4] text-white px-3 py-1 text-xs font-semibold transition">
                        <i data-lucide="qr-code" class="h-3.5 w-3.5"></i>
                        <span>Tiket QR</span>
                    </a>
                @endif
                @if($row->status === 'registered')
                    <form method="POST" action="{{ route('alumni.events.cancel', $row->id) }}" data-confirm="Batalkan pendaftaran kegiatan ini?" data-confirm-title="Batalkan Pendaftaran" data-confirm-label="Ya, Batalkan">
                        @csrf @method('DELETE')
                        <button type="submit" class="border border-rose-300 bg-rose-50 hover:bg-[#be123c] text-[#be123c] hover:text-white px-3 py-1 text-xs font-semibold transition cursor-pointer">Batalkan</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <p class="p-8 text-center text-xs text-[#64748b]">Belum ada kegiatan yang Anda ikuti.</p>
    @endforelse
</div>

<div>{{ $participants->links() }}</div>
@endsection
