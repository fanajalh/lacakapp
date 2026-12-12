@extends('layouts.dashboard')

@section('title', 'Tiket Kegiatan | ' . ($participant->event?->title ?? 'Lacak.app'))
@section('page_title', 'E-Ticket & QR Absensi Kegiatan')

@section('content')
<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        body, main { background: #fff !important; padding: 0 !important; }
        .ticket-sheet { border: 2px solid #0f172a !important; box-shadow: none !important; }
    }
</style>

<div class="max-w-2xl mx-auto space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 no-print">
        <x-ui.arrow-link :href="route('alumni.events.mine')" direction="left" variant="muted">Kembali ke Kegiatan Saya</x-ui.arrow-link>
        <button type="button" onclick="window.print()"
            class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-3.5 py-2 text-xs font-semibold text-[#0f172a] transition cursor-pointer">
            <i data-lucide="printer" class="h-3.5 w-3.5"></i>
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>

    @php
        $badge = match($participant->status) {
            'attended' => 'bg-emerald-50 border-emerald-300 text-[#16a34a]',
            'cancelled' => 'bg-rose-50 border-rose-300 text-[#be123c]',
            default => 'bg-[#f2f6fb] border-sky-300 text-[#0084f4]',
        };
    @endphp

    <div class="bg-white border border-slate-300 ticket-sheet">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        <div class="p-6 sm:p-8 border-b border-slate-300 flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">E-Ticket Resmi Kegiatan BKK</p>
                <h1 class="text-xl sm:text-2xl font-bold text-[#0f172a]">{{ $participant->event?->title ?? '[Kegiatan Dihapus]' }}</h1>
                <p class="text-xs text-[#64748b]">{{ $participant->event?->school?->name ?? 'BKK Pusat Lacak.app' }}</p>
            </div>
            <span class="border px-3 py-1 text-xs font-bold {{ $badge }}">{{ $participant->statusLabel() }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 divide-y sm:divide-y-0 sm:divide-x divide-slate-300">
            <div class="sm:col-span-7 p-6 sm:p-8 space-y-4 text-xs">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-[#64748b]">Nama Peserta</p>
                        <p class="font-bold text-[#0f172a] text-sm mt-0.5">{{ $participant->user?->name }}</p>
                    </div>
                    <div>
                        <p class="text-[#64748b]">Asal Sekolah</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">{{ $participant->user?->school?->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[#64748b]">Jurusan</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">{{ $participant->user?->alumniProfile?->major?->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[#64748b]">Tanggal Daftar</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">{{ $participant->created_at->format('d M Y, H:i') }}</p>
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-4 space-y-2">
                    <div>
                        <p class="text-[#64748b]">Jadwal Pelaksanaan</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">
                            {{ $participant->event?->start_date?->format('d M Y, H:i') ?? '-' }} WIB
                            @if($participant->event?->end_date)
                                s.d. {{ $participant->event->end_date->format('d M Y, H:i') }} WIB
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-[#64748b]">Lokasi / Akses</p>
                        <p class="font-bold text-[#0f172a] mt-0.5">{{ $participant->event?->location_details ?? '-' }}</p>
                    </div>
                    @if($participant->checked_in_at)
                        <div class="border border-emerald-300 bg-emerald-50 px-3 py-2 text-[#16a34a] font-semibold">
                            Tercatat Hadir pada {{ $participant->checked_in_at->format('d M Y, H:i:s') }} WIB
                        </div>
                    @endif
                </div>
            </div>

            <div class="sm:col-span-5 p-6 sm:p-8 bg-[#fafbfc] flex flex-col items-center justify-center text-center space-y-3">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748b]">Tunjukkan QR Saat Hadir</p>
                <div id="qr-ticket-box" data-ticket-code="{{ $participant->ticket_code }}"
                    class="bg-white border border-slate-300 p-3 inline-flex items-center justify-center min-h-[168px] min-w-[168px]">
                    <span class="text-[11px] text-slate-400">Memuat QR...</span>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-[#64748b]">Kode Tiket</p>
                    <p class="font-mono text-base font-extrabold text-[#0f172a] tracking-wider">{{ $participant->ticket_code }}</p>
                </div>
                <p class="text-[11px] text-[#64748b] leading-relaxed">
                    Panitia BKK akan memindai QR Code ini di lokasi untuk mencatat kehadiran Anda secara otomatis.
                </p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
    (function renderTicketQr() {
        const box = document.getElementById('qr-ticket-box');
        if (!box) return;
        const code = box.dataset.ticketCode || '';
        if (!code || typeof window.qrcode !== 'function') {
            setTimeout(renderTicketQr, 60);
            return;
        }
        const qr = window.qrcode(0, 'M');
        qr.addData(code);
        qr.make();
        box.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 1, scalable: true });
        const svg = box.querySelector('svg');
        if (svg) {
            svg.setAttribute('width', '156');
            svg.setAttribute('height', '156');
        }
    })();
</script>
@endsection
