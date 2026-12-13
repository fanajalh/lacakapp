# Panduan Pengaturan & Konfigurasi Lacak.app

Dokumen ini berisi seluruh referensi pengaturan aplikasi: variabel `.env`, rate limit DevOps, pengiriman email (SMTP & Google Apps Script Port 443), build aset Tailwind CSS v4 lokal, serta akun bawaan seeder.

---

## 1. Konfigurasi `.env`

| Variabel | Contoh Nilai Produksi | Keterangan |
| --- | --- | --- |
| `APP_ENV` | `production` | Gunakan `local` saat pengembangan, `production` saat live. |
| `APP_DEBUG` | `false` | **Wajib `false`** di produksi agar stack trace tidak bocor. |
| `APP_URL` | `https://bkk.sekolah.sch.id` | Alamat utama aplikasi (sesuaikan domain/IP server). |
| `ASSET_URL` | `/` | Path relatif untuk CSS/JS/gambar agar aman di LAN maupun balik Cloudflare Tunnel (mencegah *Mixed Content*). |
| `TRUSTED_PROXIES` | `127.0.0.1,::1` | Daftar IP reverse proxy terpercaya (mis. `127.0.0.1,::1` untuk `cloudflared` lokal). **Jangan isi `*`** di jaringan publik/LAN terbuka. |
| `SESSION_DRIVER` | `file` | Cepat & stabil di Windows (atau `database`). |
| `SESSION_ENCRYPT` | `true` | Mengenkripsi isi sesi di disk. |
| `SESSION_SECURE_COOKIE` | `true` | Wajib `true` jika HTTPS; ubah ke `false` hanya saat masih HTTP LAN. |
| `CACHE_STORE` | `file` | Penyimpanan cache halaman & dashboard. |
| `CACHE_LIMITER` | `database` | **Wajib `database` atau `redis`** agar rate limiter atomik saat multi-thread. |
| `QUEUE_CONNECTION` | `database` / `sync` | Gunakan `database` jika menjalankan Queue Worker (NSSM/Supervisor), atau `sync` agar email OTP langsung terkirim tanpa worker. |

> Setiap selesai mengubah `.env`, jalankan `php artisan optimize` (dan restart Apache jika `opcache.validate_timestamps=0`).

---

## 2. Pengaturan Rate Limit (DevOps)

Konfigurasi rate limit halaman publik berada di `config/rate_limit.php` dan dikendalikan penuh melalui `.env` (0 query database saat cached):

```env
RATE_LIMIT_PUBLIC_PER_MINUTE=60
RATE_LIMIT_SEARCH_PER_MINUTE=25
RATE_LIMIT_TRUSTED_IPS=
RATE_LIMIT_TRUSTED_PUBLIC_PER_MINUTE=300
RATE_LIMIT_TRUSTED_SEARCH_PER_MINUTE=100
```

- **User yang sudah login** (Alumni, Admin BKK, Super Admin) otomatis dibatasi per **`user_id`** — aman dipakai ratusan siswa bersamaan di 1 Wi-Fi sekolah.
- **Tamu (belum login)** dibatasi per **IP**.
- **Skenario Acara Besar / Job Fair di 1 Wi-Fi Sekolah:** jika banyak tamu keluar lewat 1 IP publik router sekolah yang sama, isi `RATE_LIMIT_TRUSTED_IPS=x.x.x.x` (pisahkan koma jika lebih dari satu) agar IP tersebut otomatis mendapat kuota lebih besar (`300/menit` publik, `100/menit` pencarian), lalu jalankan `php artisan optimize`.

---

## 3. Pengaturan Pengiriman Email (`/admin/smtp`)

Super Admin dapat mengatur pengiriman email OTP dan reset sandi langsung dari dashboard **`/admin/smtp`** tanpa mengedit `.env`. Seluruh password SMTP dan Secret Token disimpan terenkripsi (`Crypt::encryptString`).

### Opsi A: SMTP Server (Port `587` / `465` / `2525`)
Tersedia tombol **Isi Cepat** untuk **Gmail SMTP** (`smtp.gmail.com:587`), **Brevo** (`smtp-relay.brevo.com:587`), dan **Mailtrap** (`sandbox.smtp.mailtrap.io:2525`).
- Khusus Gmail: aktifkan **Verifikasi 2 Langkah** di akun Google, lalu buat **App Password (16 huruf)** — jangan gunakan password login biasa.

### Opsi B: Google Apps Script — Gmail via HTTPS Port `443`
Gunakan opsi ini jika jaringan/ISP sekolah memblokir port SMTP keluar (`587` / `465`):

1. Login ke **https://script.google.com** dengan akun Gmail yang akan dipakai mengirim email.
2. Buat **New project**, lalu tempel kode berikut:
   ```javascript
   const SECRET_TOKEN = 'GANTI_DENGAN_TOKEN_ACAK_PANJANG';

   function doPost(e) {
     try {
       const data = JSON.parse(e.postData.contents);
       if (data.token !== SECRET_TOKEN) {
         return ContentService.createTextOutput(JSON.stringify({ ok: false, error: 'Unauthorized' }))
           .setMimeType(ContentService.MimeType.JSON);
       }

       GmailApp.sendEmail(data.to, data.subject, data.text || '', {
         htmlBody: data.html || undefined,
         name: data.from_name || 'Lacak.app',
         replyTo: data.reply_to || undefined,
       });

       return ContentService.createTextOutput(JSON.stringify({ ok: true }))
         .setMimeType(ContentService.MimeType.JSON);
     } catch (err) {
       return ContentService.createTextOutput(JSON.stringify({ ok: false, error: String(err) }))
         .setMimeType(ContentService.MimeType.JSON);
     }
   }
   ```
3. Klik **Deploy → New deployment → Web app**:
   - **Execute as:** `Me`
   - **Who has access:** `Anyone`
   - Klik **Deploy** → **Authorize access** → salin **Web app URL** (`https://script.google.com/macros/s/.../exec`).
4. Buka **`/admin/smtp`** → centang **Aktifkan pengaturan email dari halaman ini** → klik **Apps Script (443)** → tempel **Web App URL** & **Secret Token** yang sama → simpan → uji dengan **Kirim Email Tes Sekarang**.
5. *(Kuota Gmail gratis: ~100 penerima/hari; Google Workspace sekolah: ~1.500 penerima/hari.)*

### Opsi C: Mode Simulasi Lokal (`log`)
Pilih driver **Log File** di `/admin/smtp` atau set `MAIL_MAILER=log` di `.env`. Semua kode OTP akan tercatat di `storage/logs/laravel.log` tanpa butuh internet.

---

## 4. Aset Frontend Lokal (Tailwind CSS v4 & Vendor JS)

Seluruh aset UI sudah disimpan secara lokal (**self-hosted**) agar tidak bergantung pada CDN saat internet sekolah lambat:
- **CSS:** `public/css/app.css` (hasil compile ter-minifikasi dari `resources/css/app.css`).
- **Vendor JS (`defer`):** `public/js/vendor/alpine.min.js`, `lucide.min.js`, dan `chart.umd.min.js`.

Jika Anda menambah atau mengubah class Tailwind di file Blade/JS, compile ulang CSS menggunakan Tailwind CSS v4 CLI:
```powershell
tailwindcss -i resources/css/app.css -o public/css/app.css --minify
```

---

## 5. Pengaturan Dokumen Legal & Akun Bawaan Seeder

- **Kebijakan Privasi & Syarat Ketentuan:** dapat diedit langsung oleh Super Admin melalui menu **`/admin/legal`**.
- **Akun bawaan hasil `php artisan db:seed`** (`database/seeders/DatabaseSeeder.php`):
  - **Super Admin:** `admin@lacak.app` / `Admin#123`
  - **Admin BKK Sekolah:** `bkk1@smk.sch.id`, `bkk2@smk.sch.id`, `bkk3@smk.sch.id` / `Admin#123`
  - **Alumni Demo:** `alumni1@smk.sch.id` s.d. `alumni9@smk.sch.id` / `Alumni#123`

> **Penting:** Wajib ganti seluruh password bawaan di atas sebelum aplikasi dibuka untuk publik.

---

**Dokumen terkait:** [README.md](README.md) · [DEPLOYMENT.md](DEPLOYMENT.md) · [SECURITY.md](SECURITY.md) · [TROUBLESHOOTING.md](TROUBLESHOOTING.md) · [LICENSE](LICENSE)
