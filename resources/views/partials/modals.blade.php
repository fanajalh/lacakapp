@php
    $flashModalPayload = null;
    if (session('success')) {
        $flashModalPayload = [
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => (string) session('success'),
        ];
    } elseif (session('error')) {
        $flashModalPayload = [
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'type' => 'error',
            'title' => 'Terjadi Kesalahan',
            'message' => (string) session('error'),
        ];
    } elseif (session('warning')) {
        $flashModalPayload = [
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'type' => 'warning',
            'title' => 'Perhatian',
            'message' => (string) session('warning'),
        ];
    }
@endphp

@if($flashModalPayload)
    <div id="lacak-flash-payload" data-lacak-flash-payload='@json($flashModalPayload)' class="hidden" aria-hidden="true"></div>
@endif

{{-- 1. Modal Pop-up Status (Berhasil / Peringatan / Error) --}}
<div
    x-data="{
        open: false,
        type: 'success',
        title: 'Berhasil',
        message: '',
        handleStatusOpen(payload) {
            if (!payload || !payload.message) return;
            this.type = payload.type || 'success';
            this.title = payload.title || (this.type === 'error' ? 'Terjadi Kesalahan' : (this.type === 'warning' ? 'Perhatian' : 'Berhasil'));
            this.message = payload.message;
            this.open = true;
            this.$nextTick(() => this.$refs.okBtn?.focus());
        },
        close() {
            this.open = false;
        }
    }"
    @lacak-status-open.window="handleStatusOpen($event.detail)"
    @lacak-flash-modal.window="handleStatusOpen($event.detail)"
    @pageshow.window="open = false"
>
    <x-ui.modal id="lacak-status-modal" show-expr="open" close-expr="close()" max-width="md">
        <x-slot:header>
            <div class="flex items-center gap-3">
                <span
                    class="inline-flex h-9 w-9 items-center justify-center border shrink-0"
                    :class="type === 'error'
                        ? 'border-rose-300 bg-rose-50 text-[#be123c]'
                        : (type === 'warning'
                            ? 'border-amber-300 bg-amber-50 text-amber-700'
                            : 'border-emerald-300 bg-emerald-50 text-[#16a34a]')"
                >
                    <svg x-show="type === 'success'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6 9 17l-5-5"/></svg>
                    <svg x-show="type === 'warning'" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    <svg x-show="type === 'error'" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
                </span>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider"
                        :class="type === 'error' ? 'text-[#be123c]' : (type === 'warning' ? 'text-amber-700' : 'text-[#16a34a]')"
                        x-text="type === 'error' ? 'Notifikasi Sistem' : (type === 'warning' ? 'Informasi Penting' : 'Aksi Selesai')"
                    ></p>
                    <h3 class="text-base font-bold text-[#0f172a]" x-text="title"></h3>
                </div>
            </div>
        </x-slot:header>

        <p class="text-sm text-[#475569] leading-relaxed" x-text="message"></p>

        <x-slot:footer>
            <button
                type="button"
                x-ref="okBtn"
                @click="close()"
                class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-bold transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#0084f4]/30"
            >
                Oke, Mengerti
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>

{{-- 2. Modal Konfirmasi Reusable (Pengganti confirm() Bawaan Browser) --}}
<div
    x-data="{
        open: false,
        title: 'Konfirmasi Aksi',
        message: 'Apakah Anda yakin ingin melanjutkan?',
        confirmLabel: 'Ya, Lanjutkan',
        variant: 'danger',
        handleConfirmOpen(opts) {
            const payload = opts || {};
            this.title = payload.title || 'Konfirmasi Aksi';
            this.message = payload.message || 'Apakah Anda yakin ingin melanjutkan?';
            this.confirmLabel = payload.confirmLabel || 'Ya, Lanjutkan';
            this.variant = payload.variant || 'danger';
            this.open = true;
            this.$nextTick(() => this.$refs.confirmBtn?.focus());
        },
        close() {
            this.open = false;
            window.__lacakConfirmCallback = null;
        },
        proceed() {
            const cb = window.__lacakConfirmCallback;
            this.open = false;
            window.__lacakConfirmCallback = null;
            if (typeof cb === 'function') cb();
        }
    }"
    @lacak-confirm-open.window="handleConfirmOpen($event.detail)"
    @pageshow.window="open = false"
>
    <x-ui.modal id="lacak-confirm-modal" show-expr="open" close-expr="close()" max-width="md">
        <x-slot:header>
            <div class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center border border-amber-300 bg-amber-50 text-amber-700 shrink-0">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                </span>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Verifikasi Tindakan</p>
                    <h3 class="text-base font-bold text-[#0f172a]" x-text="title"></h3>
                </div>
            </div>
        </x-slot:header>

        <p class="text-sm text-[#475569] leading-relaxed" x-text="message"></p>

        <x-slot:footer>
            <button
                type="button"
                @click="close()"
                class="border border-slate-300 bg-white hover:border-[#0f172a] text-[#475569] hover:text-[#0f172a] px-4 py-2 text-xs font-semibold transition cursor-pointer"
            >
                Batal
            </button>
            <button
                type="button"
                x-ref="confirmBtn"
                @click="proceed()"
                :class="variant === 'primary' ? 'bg-[#0084f4] hover:bg-[#0267c1]' : 'bg-[#be123c] hover:bg-rose-800'"
                class="text-white px-5 py-2 text-xs font-bold transition cursor-pointer"
                x-text="confirmLabel"
            ></button>
        </x-slot:footer>
    </x-ui.modal>
</div>

{{-- 3. Modal Pratinjau Berkas CV / Dokumen --}}
<div
    x-data="{
        open: false,
        url: '',
        title: 'Pratinjau Berkas CV',
        handleCvOpen(detail) {
            if (!detail || !detail.url) return;
            this.url = detail.url;
            this.title = detail.title || 'Pratinjau Berkas CV';
            this.open = true;
        },
        close() {
            this.open = false;
            this.url = '';
        }
    }"
    @lacak-cv-open.window="handleCvOpen($event.detail)"
    @pageshow.window="open = false; url = ''"
>
    <x-ui.modal id="lacak-cv-modal" show-expr="open" close-expr="close()" max-width="4xl">
        <x-slot:header>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#0084f4]">Dokumen Terproteksi</p>
                <h3 class="text-base font-bold text-[#0f172a] truncate" x-text="title"></h3>
            </div>
        </x-slot:header>

        <div class="space-y-3">
            <div class="border border-slate-300 bg-slate-100 h-[68vh] min-h-[360px] overflow-hidden">
                <template x-if="open && url">
                    <iframe :src="url" class="w-full h-full bg-white" title="Pratinjau Berkas CV"></iframe>
                </template>
            </div>
            <p class="text-[11px] text-[#64748b]">
                Jika berkas berformat Word (.doc/.docx) atau tidak tampil otomatis di peramban, gunakan tombol <strong>Buka di Tab Baru</strong> di bawah ini.
            </p>
        </div>

        <x-slot:footer>
            <button type="button" @click="close()" class="border border-slate-300 bg-white hover:border-[#0f172a] px-4 py-2 text-xs font-semibold text-[#475569] cursor-pointer">
                Tutup
            </button>
            <a :href="url" target="_blank" data-no-spa rel="noopener"
                class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-bold transition">
                <span>Buka di Tab Baru</span>
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/></svg>
            </a>
        </x-slot:footer>
    </x-ui.modal>
</div>

<script>
    window.lacakModal = {
        open: function (payload) {
            window.dispatchEvent(new CustomEvent('lacak-status-open', { detail: payload }));
        },
        success: function (message, title) {
            window.dispatchEvent(new CustomEvent('lacak-status-open', { detail: { type: 'success', title: title || 'Berhasil', message: message } }));
        },
        warning: function (message, title) {
            window.dispatchEvent(new CustomEvent('lacak-status-open', { detail: { type: 'warning', title: title || 'Perhatian', message: message } }));
        },
        error: function (message, title) {
            window.dispatchEvent(new CustomEvent('lacak-status-open', { detail: { type: 'error', title: title || 'Terjadi Kesalahan', message: message } }));
        }
    };

    window.lacakConfirm = function (opts) {
        window.__lacakConfirmCallback = opts && typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
        window.dispatchEvent(new CustomEvent('lacak-confirm-open', { detail: opts || {} }));
    };

    window.lacakPreviewCv = function (url, title) {
        if (!url) return;
        window.dispatchEvent(new CustomEvent('lacak-cv-open', { detail: { url: url, title: title } }));
    };

    document.addEventListener('alpine:initialized', function () {
        var flashEl = document.getElementById('lacak-flash-payload');
        if (!flashEl) return;
        var raw = flashEl.getAttribute('data-lacak-flash-payload');
        flashEl.remove();
        if (!raw) return;

        try {
            var payload = JSON.parse(raw);
            if (!payload || !payload.message) return;
            var seenKey = payload.id ? ('lacak_flash_seen:' + payload.id) : null;
            if (seenKey) {
                try {
                    if (sessionStorage.getItem(seenKey) === '1') return;
                    sessionStorage.setItem(seenKey, '1');
                } catch (e) {}
            }
            window.lacakModal.open(payload);
        } catch (e) {}
    });
</script>
