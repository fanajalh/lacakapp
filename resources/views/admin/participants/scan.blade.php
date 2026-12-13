@extends('layouts.dashboard')

@section('title', 'Scan QR Absensi | Lacak.app Admin')
@section('page_title', 'Scan QR Absensi Job Fair & Kegiatan')

@section('content')
<div class="space-y-5">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Check-in Panitia BKK</p>
            <h2 class="text-sm font-bold text-[#0f172a]">Pindai Tiket QR Alumni</h2>
        </div>
        <x-ui.arrow-link :href="route('admin.participants.index', $selectedEventId > 0 ? ['event_id' => $selectedEventId] : [])" direction="left" variant="dark" class="border border-slate-300 bg-[#fafbfc] px-3 py-1.5">
            Daftar Peserta
        </x-ui.arrow-link>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left: Scanner & Input Manual --}}
        <div class="lg:col-span-6 space-y-4">
            <div class="bg-white border border-slate-300 p-5 space-y-4">
                <form method="GET" action="{{ route('admin.participants.scan') }}" class="space-y-1.5">
                    <label class="block text-xs font-bold text-[#0f172a]">Filter Kegiatan (Opsional)</label>
                    <x-ui.dropdown-select
                        name="event_id"
                        :value="$selectedEventId > 0 ? (string) $selectedEventId : ''"
                        placeholder="Semua Kegiatan Sekolah"
                        :options="$events->mapWithKeys(fn ($e) => [$e->id => $e->title])->all()"
                        size="md"
                        :auto-submit="true"
                    />
                    <p class="text-[11px] text-[#64748b]">Pilih 1 kegiatan jika ingin menolak tiket dari kegiatan lain.</p>
                </form>

                {{-- Kamera QR --}}
                <div class="border border-slate-300 bg-[#fafbfc] p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <p class="text-xs font-bold text-[#0f172a] whitespace-nowrap">Kamera Scanner QR</p>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="btn-start-scan"
                                class="inline-flex items-center gap-1.5 border border-[#0084f4] bg-[#0084f4] hover:bg-[#0267c1] hover:border-[#0267c1] text-white px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                <i data-lucide="camera" class="h-3.5 w-3.5 shrink-0"></i>
                                <span>Aktifkan Kamera</span>
                            </button>
                            <button type="button" id="btn-stop-scan" disabled
                                class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0f172a] hover:text-[#0f172a] disabled:opacity-40 disabled:cursor-not-allowed px-3 py-1.5 text-xs font-semibold text-[#475569] whitespace-nowrap transition cursor-pointer">
                                <i data-lucide="square" class="h-3 w-3 shrink-0"></i>
                                <span>Hentikan</span>
                            </button>
                        </div>
                    </div>

                    <div id="qr-reader" class="w-full min-h-[220px] bg-white border border-dashed border-slate-300 p-4 text-center flex items-center justify-center text-xs text-[#64748b]">
                        Klik "Aktifkan Kamera" untuk memindai QR Code tiket peserta.
                    </div>
                </div>

                {{-- Input Manual / Barcode Scanner USB --}}
                <form id="manual-scan-form" class="space-y-2 border-t border-slate-200 pt-4">
                    <label for="ticket-code-input" class="block text-xs font-bold text-[#0f172a]">Input Kode Tiket / USB Scanner</label>
                    <div class="flex items-stretch gap-2">
                        <input id="ticket-code-input" type="text" name="ticket_code" required autocomplete="off"
                            placeholder="Contoh: LCK-AB12CD34"
                            class="flex-1 min-w-0 border border-slate-300 px-3 py-2 text-sm font-mono uppercase focus:border-[#0084f4] focus:outline-none">
                        <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-bold whitespace-nowrap shrink-0 transition cursor-pointer">
                            Check-in
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Right: Live Result & Recent Check-ins --}}
        <div class="lg:col-span-6 space-y-4">
            <div id="scan-feedback" class="hidden border p-4 text-xs space-y-1.5"></div>

            <div class="bg-white border border-slate-300">
                <div class="px-5 py-3.5 border-b border-slate-300 bg-[#fafbfc] flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#0f172a]">Riwayat Check-in Terbaru</h3>
                    <span class="text-[11px] text-[#64748b]">Otomatis diperbarui</span>
                </div>
                <div id="recent-checkins-list" class="divide-y divide-slate-200">
                    @forelse($recentCheckins as $row)
                        <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-[#0f172a] truncate">{{ $row->user?->name }}</p>
                                <p class="text-[#64748b] truncate">{{ $row->event?->title }} &middot; {{ $row->user?->school?->name }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-mono font-bold text-[#16a34a]">{{ $row->ticket_code }}</p>
                                <p class="text-[11px] text-[#64748b]">{{ ($row->checked_in_at ?? $row->updated_at)?->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @empty
                        <p id="empty-checkins-msg" class="px-5 py-8 text-center text-xs text-[#64748b]">Belum ada peserta yang check-in.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    (function initParticipantScanner() {
        const scanUrl = @js(route('admin.participants.scan.submit'));
        const csrfToken = @js(csrf_token());
        const selectedEventId = @js($selectedEventId);

        const startBtn = document.getElementById('btn-start-scan');
        const stopBtn = document.getElementById('btn-stop-scan');
        const manualForm = document.getElementById('manual-scan-form');
        const codeInput = document.getElementById('ticket-code-input');
        const feedbackEl = document.getElementById('scan-feedback');
        const listEl = document.getElementById('recent-checkins-list');

        if (!startBtn || !manualForm) return;

        let html5Qr = null;
        let scanning = false;
        let lastScannedCode = '';
        let lastScannedAt = 0;

        const showFeedback = (type, message, participant) => {
            if (!feedbackEl) return;
            const styles = {
                checked_in: 'border-emerald-300 bg-emerald-50 text-[#16a34a]',
                already_attended: 'border-amber-300 bg-amber-50 text-amber-800',
                error: 'border-rose-300 bg-rose-50 text-[#be123c]',
            };
            feedbackEl.className = 'border p-4 text-xs space-y-1.5 ' + (styles[type] || styles.error);

            const title = type === 'checked_in'
                ? 'CHECK-IN BERHASIL'
                : (type === 'already_attended' ? 'SUDAH ABSEN SEBELUMNYA' : 'GAGAL CHECK-IN');

            let detailHtml = '';
            if (participant) {
                detailHtml = `
                    <div class="pt-1 border-t border-black/10 text-[#0f172a] space-y-0.5">
                        <p><strong>Peserta:</strong> ${escapeHtml(participant.name || '-')}</p>
                        <p><strong>Sekolah:</strong> ${escapeHtml(participant.school || '-')} (${escapeHtml(participant.major || '-')})</p>
                        <p><strong>Kegiatan:</strong> ${escapeHtml(participant.event_title || '-')}</p>
                        <p><strong>Tiket:</strong> <span class="font-mono">${escapeHtml(participant.ticket_code || '-')}</span></p>
                    </div>
                `;
            }

            feedbackEl.innerHTML = `<p class="font-extrabold tracking-wider">${title}</p><p class="font-semibold">${escapeHtml(message)}</p>${detailHtml}`;
        };

        const prependCheckinRow = (participant) => {
            if (!listEl || !participant) return;
            const emptyMsg = document.getElementById('empty-checkins-msg');
            if (emptyMsg) emptyMsg.remove();

            const row = document.createElement('div');
            row.className = 'px-5 py-3 flex items-center justify-between gap-3 text-xs bg-emerald-50/40';
            row.innerHTML = `
                <div class="min-w-0">
                    <p class="font-bold text-[#0f172a] truncate">${escapeHtml(participant.name || '-')}</p>
                    <p class="text-[#64748b] truncate">${escapeHtml(participant.event_title || '-')} &middot; ${escapeHtml(participant.school || '-')}</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="font-mono font-bold text-[#16a34a]">${escapeHtml(participant.ticket_code || '-')}</p>
                    <p class="text-[11px] text-[#64748b]">${escapeHtml(participant.checked_in_at || 'Baru saja')}</p>
                </div>
            `;
            listEl.prepend(row);
        };

        const escapeHtml = (str) => String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        const submitTicketCode = async (code) => {
            const clean = String(code || '').trim();
            if (!clean) return;

            try {
                const res = await fetch(scanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        ticket_code: clean,
                        event_id: selectedEventId > 0 ? selectedEventId : null,
                    }),
                });
                const data = await res.json();
                showFeedback(data.status || 'error', data.message || 'Terjadi kesalahan.', data.participant || null);
                if (data.status === 'checked_in' && data.participant) {
                    prependCheckinRow(data.participant);
                }
            } catch {
                showFeedback('error', 'Koneksi gagal saat memeriksa tiket.', null);
            }
        };

        manualForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const val = codeInput.value;
            await submitTicketCode(val);
            codeInput.value = '';
            codeInput.focus();
        });

        const stopCamera = async () => {
            if (html5Qr && scanning) {
                try {
                    await html5Qr.stop();
                    await html5Qr.clear();
                } catch {
                    // Abaikan error saat menghentikan kamera
                }
            }
            scanning = false;
            startBtn.disabled = false;
            stopBtn.disabled = true;
        };

        startBtn.addEventListener('click', async () => {
            if (typeof window.Html5Qrcode !== 'function') {
                showFeedback('error', 'Library kamera belum termuat. Silakan gunakan input kode tiket manual.', null);
                return;
            }
            if (scanning) return;

            try {
                html5Qr = new window.Html5Qrcode('qr-reader');
                scanning = true;
                startBtn.disabled = true;
                stopBtn.disabled = false;

                await html5Qr.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    async (decodedText) => {
                        const now = Date.now();
                        if (decodedText === lastScannedCode && now - lastScannedAt < 2500) {
                            return;
                        }
                        lastScannedCode = decodedText;
                        lastScannedAt = now;
                        await submitTicketCode(decodedText);
                    },
                    () => {}
                );
            } catch {
                scanning = false;
                startBtn.disabled = false;
                stopBtn.disabled = true;
                showFeedback('error', 'Kamera tidak dapat diakses. Pastikan izin kamera aktif atau gunakan input manual.', null);
            }
        });

        stopBtn.addEventListener('click', stopCamera);
        window.addEventListener('spa-navigated', stopCamera, { once: true });
    })();
</script>
@endsection
