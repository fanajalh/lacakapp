@extends('layouts.dashboard')

@section('title', $event->title . ' | Lacak.app')
@section('page_title', 'Detail Kegiatan BKK')

@section('content')
<div class="space-y-4">
    <div>
        <x-ui.arrow-link :href="route('alumni.events.index')" direction="left" variant="muted">Kembali ke Daftar Kegiatan</x-ui.arrow-link>
    </div>

    <div class="w-full bg-white border border-slate-300">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-300">
            {{-- Left Column: Banner & Description --}}
            <div class="lg:col-span-8 divide-y divide-slate-300">
                <div class="p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                        <span class="bg-[#f2f6fb] border border-sky-300 px-2.5 py-0.5 text-[#0084f4]">{{ \App\Models\Event::eventTypeLabels()[$event->event_type] ?? $event->event_type }}</span>
                        <span class="border border-slate-300 bg-[#fafbfc] px-2.5 py-0.5 text-[#64748b]">{{ \App\Models\Event::locationTypeLabels()[$event->location_type] ?? $event->location_type }}</span>
                        <span class="border border-slate-300 bg-white px-2.5 py-0.5 text-[#0f172a]">{{ $event->school?->name ?? 'BKK Pusat (Semua SMK)' }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0f172a] leading-tight">{{ $event->title }}</h1>
                </div>

                <div class="p-6 sm:p-8 bg-[#fafbfc]">
                    <div class="border border-slate-300 overflow-hidden bg-white">
                        <img src="{{ $event->banner_url ? asset('storage/' . $event->banner_url) : asset('images/bkk-career-banner.jpg') }}"
                            alt="{{ $event->title }}" class="max-h-80 w-full object-cover">
                    </div>
                </div>

                <div class="p-6 sm:p-8 space-y-3">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-[#0f172a]">
                        <i data-lucide="file-text" class="h-4 w-4 text-[#0084f4]"></i>
                        <span>Deskripsi &amp; Informasi Kegiatan</span>
                    </h2>
                    <div class="text-sm text-[#475569] whitespace-pre-line leading-relaxed text-justify">{{ $event->description }}</div>
                </div>
            </div>

            {{-- Right Sidebar: Schedule & Registration --}}
            <aside class="lg:col-span-4 bg-[#fafbfc] divide-y divide-slate-300">
                <div class="p-6 bg-white space-y-5">
                    <div>
                        <span class="inline-flex items-center gap-2 border border-sky-300 bg-[#f2f6fb] px-3 py-1 text-xs font-bold text-[#0084f4]">
                            <span class="h-2 w-2 bg-[#0084f4]"></span>
                            <span>{{ $participant ? 'Terdaftar (' . $participant->statusLabel() . ')' : 'Pendaftaran Dibuka' }}</span>
                        </span>
                    </div>

                    <div class="divide-y divide-slate-200 border-y border-slate-200 text-xs">
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <span class="text-[#64748b] shrink-0">Mulai</span>
                            <span class="font-bold text-[#0f172a] text-right">{{ $event->start_date->format('d M Y, H:i') }} WIB</span>
                        </div>
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <span class="text-[#64748b] shrink-0">Selesai</span>
                            <span class="font-bold text-[#0f172a] text-right">{{ $event->end_date?->format('d M Y, H:i') ?? '-' }}</span>
                        </div>
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <span class="text-[#64748b] shrink-0">Lokasi / Link</span>
                            <span class="font-bold text-[#0f172a] text-right">{{ $event->location_details ?? '-' }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b] shrink-0">Total Pendaftar</span>
                            <span class="font-bold text-[#0f172a] tabular-nums">{{ $event->participants_count }} alumni</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#64748b] shrink-0">Biaya</span>
                            <span class="font-bold text-[#16a34a]">Gratis (Resmi BKK)</span>
                        </div>
                    </div>

                    @if($participant)
                        <div class="border border-emerald-300 bg-emerald-50 p-4 space-y-3 text-xs">
                            <div>
                                <p class="font-bold text-[#16a34a]">Anda sudah terdaftar pada kegiatan ini.</p>
                                <p class="text-[#475569] mt-0.5">Status kehadiran: <strong class="text-[#0f172a]">{{ $participant->statusLabel() }}</strong></p>
                                @if($participant->ticket_code)
                                    <p class="text-[#475569] mt-0.5">Kode Tiket: <strong class="font-mono text-[#0f172a]">{{ $participant->ticket_code }}</strong></p>
                                @endif
                            </div>

                            @if($participant->ticket_code && $participant->status !== 'cancelled')
                                <div class="bg-white border border-slate-300 p-3 flex flex-col items-center gap-2 text-center">
                                    <div id="event-show-qr" data-ticket-code="{{ $participant->ticket_code }}" class="min-h-[120px] flex items-center justify-center"></div>
                                    <a href="{{ route('alumni.events.ticket', $participant->ticket_code) }}"
                                        class="w-full inline-flex items-center justify-center gap-1.5 bg-[#0f172a] hover:bg-[#0084f4] text-white py-2 px-3 font-bold transition">
                                        <i data-lucide="qr-code" class="h-3.5 w-3.5"></i>
                                        <span>Buka E-Ticket &amp; QR</span>
                                    </a>
                                </div>
                            @endif

                            <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                                <x-ui.arrow-link :href="route('alumni.events.mine')">Lihat Kegiatan Saya</x-ui.arrow-link>
                                @if($participant->status === 'registered')
                                    <form method="POST" action="{{ route('alumni.events.cancel', $participant->id) }}" data-confirm="Batalkan pendaftaran kegiatan ini?" data-confirm-title="Batalkan Pendaftaran" data-confirm-label="Ya, Batalkan">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                            <i data-lucide="x" class="h-3 w-3"></i>
                                            <span>Batalkan</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @else
                        <form method="POST" action="{{ route('alumni.events.register', $event->slug) }}">
                            @csrf
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white py-3 text-xs sm:text-sm font-bold transition cursor-pointer">
                                <span>Daftar Kegiatan Ini</span>
                                <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            </button>
                        </form>
                    @endif
                </div>

                <div class="p-6 space-y-2 text-xs text-[#64748b]">
                    <p class="font-bold uppercase tracking-wider text-[#0f172a]">Penyelenggara</p>
                    <p class="font-semibold text-[#0084f4]">{{ $event->school?->name ?? 'BKK Pusat Lacak.app' }}</p>
                    <p class="leading-relaxed text-justify">Pastikan profil alumni Anda sudah terisi lengkap dan hadir tepat waktu sesuai jadwal kegiatan yang tertera.</p>
                </div>
            </aside>
        </div>
    </div>
</div>
@if($participant && $participant->ticket_code && $participant->status !== 'cancelled')
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        (function renderShowQr() {
            const box = document.getElementById('event-show-qr');
            if (!box) return;
            const code = box.dataset.ticketCode || '';
            if (!code || typeof window.qrcode !== 'function') {
                setTimeout(renderShowQr, 60);
                return;
            }
            const qr = window.qrcode(0, 'M');
            qr.addData(code);
            qr.make();
            box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 1, scalable: true });
            const svg = box.querySelector('svg');
            if (svg) {
                svg.setAttribute('width', '120');
                svg.setAttribute('height', '120');
            }
        })();
    </script>
@endif
@endsection
