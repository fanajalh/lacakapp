@extends('layouts.dashboard')

@section('title', 'Pengaturan SMTP | Lacak.app Admin')
@section('page_title', 'Pengaturan SMTP Email')

@section('content')
<div class="space-y-5" x-data="{
    mailer: @js(old('mailer', $smtp['mailer'] ?? 'smtp')),
    host: @js(old('host', $smtp['host'] ?? 'smtp.gmail.com')),
    port: @js((string) old('port', $smtp['port'] ?? 587)),
    encryption: @js(old('encryption', $smtp['encryption'] ?? 'tls')),
    applyPreset(preset) {
        if (preset === 'appscript') {
            this.mailer = 'appscript';
        } else if (preset === 'gmail') {
            this.mailer = 'smtp';
            this.host = 'smtp.gmail.com';
            this.port = '587';
            this.encryption = 'tls';
        } else if (preset === 'brevo') {
            this.mailer = 'smtp';
            this.host = 'smtp-relay.brevo.com';
            this.port = '587';
            this.encryption = 'tls';
        } else if (preset === 'mailtrap') {
            this.mailer = 'smtp';
            this.host = 'sandbox.smtp.mailtrap.io';
            this.port = '2525';
            this.encryption = 'tls';
        }
    }
}">
    <div class="bg-white border border-slate-300 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Khusus Super Admin</p>
            <h2 class="text-sm font-bold text-[#0f172a] mt-0.5">Konfigurasi Pengiriman Email dari Dashboard</h2>
            <p class="text-xs text-[#64748b] mt-0.5">Atur server SMTP atau Google Apps Script (Port 443) untuk OTP registrasi dan reset sandi tanpa perlu mengubah file .env.</p>
        </div>
        <span class="border px-3 py-1 text-xs font-bold {{ ($smtp['enabled'] ?? false) ? 'border-emerald-300 bg-emerald-50 text-[#16a34a]' : 'border-slate-300 bg-slate-100 text-[#64748b]' }}">
            {{ ($smtp['enabled'] ?? false) ? 'Aktif (Menggunakan Panel Admin)' : 'Nonaktif (Mengikuti .env Server)' }}
        </span>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <form method="POST" action="{{ route('admin.smtp.update') }}" class="xl:col-span-8 bg-white border border-slate-300 divide-y divide-slate-200">
            @csrf @method('PUT')

            <div class="p-5 bg-[#fafbfc] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-[#0f172a]">Parameter Koneksi Email</h3>
                    <p class="text-xs text-[#64748b]">Password SMTP dan Secret Token Apps Script disimpan terenkripsi di database.</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                    <span class="text-[#64748b] mr-1">Isi Cepat:</span>
                    <button type="button" @click="applyPreset('appscript')" class="border border-[#0084f4] bg-[#f2f6fb] hover:bg-[#0084f4] hover:text-white px-2.5 py-1 text-[#0084f4] transition cursor-pointer">Apps Script (443)</button>
                    <button type="button" @click="applyPreset('gmail')" class="border border-slate-300 bg-white hover:border-[#0084f4] px-2.5 py-1 text-[#0f172a] cursor-pointer">Gmail SMTP</button>
                    <button type="button" @click="applyPreset('brevo')" class="border border-slate-300 bg-white hover:border-[#0084f4] px-2.5 py-1 text-[#0f172a] cursor-pointer">Brevo</button>
                    <button type="button" @click="applyPreset('mailtrap')" class="border border-slate-300 bg-white hover:border-[#0084f4] px-2.5 py-1 text-[#0f172a] cursor-pointer">Mailtrap</button>
                </div>
            </div>

            <div class="p-5 space-y-4">
                <label class="flex items-center gap-2.5 border border-slate-300 bg-[#f2f6fb] p-3.5 text-xs font-semibold text-[#0f172a] cursor-pointer">
                    <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $smtp['enabled'] ?? false)) class="h-4 w-4 border-slate-300 text-[#0084f4]">
                    <span>Aktifkan pengaturan email dari halaman ini (timpa konfigurasi .env server)</span>
                </label>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div :class="mailer !== 'smtp' ? 'sm:col-span-2' : ''">
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Driver Pengiriman *</label>
                        <select name="mailer" x-model="mailer" class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#0f172a] focus:border-[#0084f4] focus:outline-none">
                            <option value="appscript">Google Apps Script (Gmail via HTTPS Port 443)</option>
                            <option value="smtp">SMTP Server (Port 587 / 465 / 2525)</option>
                            <option value="log">Log File (Simulasi Server Lokal)</option>
                        </select>
                    </div>
                    <div x-show="mailer === 'smtp'" x-cloak>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Enkripsi Koneksi *</label>
                        <select name="encryption" x-model="encryption" class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#0f172a] focus:border-[#0084f4] focus:outline-none">
                            <option value="tls">TLS / STARTTLS (Port 587 / 2525)</option>
                            <option value="ssl">SSL / SMTPS (Port 465)</option>
                            <option value="none">Tanpa Enkripsi (Port 25)</option>
                        </select>
                    </div>
                </div>

                {{-- Form Khusus Google Apps Script (HTTPS Port 443) --}}
                <div x-show="mailer === 'appscript'" x-cloak class="space-y-4 border border-slate-200 bg-[#fafbfc] p-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Web App URL Google Apps Script *</label>
                        <input type="url" name="appscript_url" :required="mailer === 'appscript'"
                            value="{{ old('appscript_url', $smtp['appscript_url'] ?? '') }}"
                            placeholder="https://script.google.com/macros/s/AKfycb.../exec"
                            autocomplete="off"
                            class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                        <p class="mt-1 text-[11px] text-[#64748b]">Tempel URL hasil Deploy Web App dari <code class="text-[#0f172a]">script.google.com</code> (harus diawali <code class="text-[#0f172a]">https://script.google.com/</code>).</p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-[#0f172a]">Secret Token Apps Script *</label>
                            @if($smtp['has_appscript_token'] ?? false)
                                <span class="text-[11px] font-semibold text-[#16a34a]">Tersimpan</span>
                            @endif
                        </div>
                        <x-ui.password-input
                            name="appscript_token"
                            placeholder="{{ ($smtp['has_appscript_token'] ?? false) ? 'Kosongkan jika tidak mengubah token' : 'Masukkan SECRET_TOKEN yang sama dengan script Google Anda' }}"
                            autocomplete="new-password"
                            input-class="w-full border border-slate-300 bg-white px-3.5 py-2.5 pr-11 text-sm focus:border-[#0084f4] focus:outline-none"
                        />
                        @if($smtp['has_appscript_token'] ?? false)
                            <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-[#64748b] cursor-pointer">
                                <input type="checkbox" name="clear_appscript_token" value="1" class="border-slate-300 text-[#be123c]">
                                <span>Hapus token tersimpan</span>
                            </label>
                        @endif
                    </div>
                </div>

                {{-- Form Khusus SMTP --}}
                <div x-show="mailer === 'smtp'" x-cloak class="space-y-4">
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Host SMTP *</label>
                            <input type="text" name="host" x-model="host" :required="mailer === 'smtp'" placeholder="smtp.gmail.com"
                                class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Port *</label>
                            <input type="number" name="port" x-model="port" :required="mailer === 'smtp'" min="1" max="65535" placeholder="587"
                                class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Username / Email Akun SMTP</label>
                            <input type="text" name="username" value="{{ old('username', $smtp['username'] ?? '') }}" placeholder="bkk@smk.sch.id" autocomplete="off"
                                class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-[#0f172a]">Password / App Password SMTP</label>
                                @if($smtp['has_password'] ?? false)
                                    <span class="text-[11px] font-semibold text-[#16a34a]">Tersimpan</span>
                                @endif
                            </div>
                            <x-ui.password-input
                                name="password"
                                placeholder="{{ ($smtp['has_password'] ?? false) ? 'Kosongkan jika tidak mengubah password' : 'Masukkan password / App Password' }}"
                                autocomplete="new-password"
                                input-class="w-full border border-slate-300 bg-white px-3.5 py-2.5 pr-11 text-sm focus:border-[#0084f4] focus:outline-none"
                            />
                            @if($smtp['has_password'] ?? false)
                                <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-[#64748b] cursor-pointer">
                                    <input type="checkbox" name="clear_password" value="1" class="border-slate-300 text-[#be123c]">
                                    <span>Hapus password tersimpan</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Alamat Email Pengirim (From Address) *</label>
                        <input type="email" name="from_address" required value="{{ old('from_address', $smtp['from_address'] ?? '') }}" placeholder="noreply@lacak.app"
                            class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Nama Pengirim (From Name) *</label>
                        <input type="text" name="from_name" required value="{{ old('from_name', $smtp['from_name'] ?? 'Lacak.app') }}" placeholder="Lacak.app BKK"
                            class="w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="p-4 bg-[#fafbfc] flex justify-end">
                <button type="submit" data-loading-text="Menyimpan Pengaturan..."
                    class="inline-flex items-center gap-2 bg-[#0f172a] hover:bg-[#0084f4] text-white px-6 py-2.5 text-xs font-bold transition cursor-pointer">
                    <i data-lucide="save" class="h-3.5 w-3.5"></i>
                    <span>Simpan Pengaturan Email</span>
                </button>
            </div>
        </form>

        <div class="xl:col-span-4 space-y-4">
            <form method="POST" action="{{ route('admin.smtp.test') }}" class="bg-white border border-slate-300 divide-y divide-slate-200">
                @csrf
                <div class="p-4 bg-[#fafbfc]">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#0084f4]">Uji Koneksi</p>
                    <h3 class="text-sm font-bold text-[#0f172a]">Kirim Email Tes</h3>
                    <p class="text-xs text-[#64748b] mt-0.5">Simpan pengaturan terlebih dahulu lalu uji pengiriman langsung ke email Anda.</p>
                </div>
                <div class="p-4 space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0f172a] mb-1">Email Tujuan Tes *</label>
                        <input type="email" name="test_email" required value="{{ old('test_email') }}"
                            class="w-full border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#0084f4] focus:outline-none">
                    </div>
                    <button type="submit" data-loading-text="Mengirim Email Tes..."
                        class="w-full inline-flex items-center justify-center gap-2 bg-[#0084f4] hover:bg-[#0267c1] text-white py-2.5 text-xs font-bold transition cursor-pointer">
                        <i data-lucide="send" class="h-3.5 w-3.5"></i>
                        <span>Kirim Email Tes Sekarang</span>
                    </button>
                </div>
            </form>

            <div x-show="mailer === 'appscript'" x-cloak class="bg-white border border-slate-300 p-4 space-y-2 text-xs text-[#64748b] leading-relaxed">
                <p class="font-bold text-[#0f172a]">Tips Google Apps Script (Port 443):</p>
                <p>Cocok saat port SMTP (<code class="text-[#0f172a]">587</code>/<code class="text-[#0f172a]">465</code>) diblokir jaringan sekolah. Deploy script di <code class="text-[#0f172a]">script.google.com</code> sebagai <strong>Web app</strong> (<em>Execute as: Me</em>, <em>Who has access: Anyone</em>), lalu tempel URL dan <code class="text-[#0f172a]">SECRET_TOKEN</code> yang sama di form kiri.</p>
                <p>Kuota Gmail gratis: ~100 email/hari (Google Workspace: ~1.500/hari).</p>
            </div>

            <div x-show="mailer !== 'appscript'" class="bg-white border border-slate-300 p-4 space-y-2 text-xs text-[#64748b] leading-relaxed">
                <p class="font-bold text-[#0f172a]">Tips Gmail App Password:</p>
                <p>Jika memakai akun Gmail sekolah, aktifkan Verifikasi 2 Langkah lalu buat <strong>App Password</strong> (16 huruf) di pengaturan akun Google, jangan pakai sandi login biasa.</p>
            </div>
        </div>
    </div>
</div>
@endsection
