<p align="center">
  <img src="public/images/logo-lacak.svg" width="84" alt="Logo Lacak.app">
</p>

<h1 align="center">Lacak.app</h1>

<p align="center">
  <strong>Portal Bursa Kerja Khusus (BKK), Job Fair QR &amp; Tracer Study Multi-Sekolah SMK</strong><br>
  Dibangun dengan Laravel 13, PHP 8.3+, dan MySQL untuk operasional sekolah skala besar.
</p>

---

## Ringkasan

**Lacak.app** adalah platform manajemen BKK dan Tracer Study SMK berbasis multi-tenant (lintas sekolah). Aplikasi ini menghubungkan **Super Admin Pusat**, **Admin BKK Sekolah**, **Alumni SMK**, dan **HRD Perusahaan Mitra** dalam satu alur kerja terpadu mulai dari pelaporan keterserapan lulusan, penyaluran lowongan kerja, absensi Job Fair berbasis QR Code, berita interaktif, hingga ekspor laporan resmi ber-kop Dinas Pendidikan Provinsi Jawa Tengah.

---

## Hak Akses & Peran Pengguna

| Peran | Lingkup Akses |
| --- | --- |
| **Super Admin Pusat** (`super_admin`) | Mengelola seluruh sekolah, master jurusan, pengguna lintas sekolah, lowongan, kegiatan, berita, interaksi like & komentar semua berita, analitik lintas SMK, pengaturan SMTP email, serta dokumen Kebijakan Privasi dan Syarat & Ketentuan. |
| **Admin BKK Sekolah** (`admin_bkk`) | Terisolasi ketat pada data sekolahnya sendiri: alumni, tracer study, lowongan milik sekolah, seleksi lamaran, scan QR absensi peserta, berita sekolah, kelola like & balas komentar berita sekolahnya, serta cetak/ekspor laporan sekolah. |
| **Alumni** (`alumni`) | Melengkapi profil, CV/resume privat, pengalaman kerja/organisasi, mengisi Tracer Study, melamar lowongan kerja terbuka lintas sekolah, mendaftar kegiatan/Job Fair dengan tiket QR pribadi, serta memberi like & komentar pada berita. |
| **HRD Perusahaan** (Link Rahasia) | Mengakses portal peninjauan kandidat khusus per lowongan (`/hrd/lowongan/{token}`) tanpa akun login untuk meninjau CV kandidat yang telah diteruskan BKK, memutus status seleksi (satuan/massal/tolak sisa), dan melihat asal SMK pelamar. |

---

## Fitur Utama

### Portal Publik & SEO
- Beranda publik dengan statistik keterserapan lulusan ter-cache, lowongan kerja, Job Fair, dan berita terbaru.
- URL ramah SEO berbasis `slug` (`/lowongan-kerja/{slug}`, `/job-fair/{slug}`, `/berita/{slug}`), JSON-LD Schema.org, serta `/sitemap.xml` otomatis ter-cache.
- Feed 3 kolom dengan muat bertahap (*load-more* parsial), filter dropdown **auto-submit instan**, tombol Like, Komentar berjenjang dengan balasan resmi Admin BKK/Super Admin, dan tombol Bagikan (WhatsApp, X, Salin Link).
- **Aset Self-Hosted & Cache Cepat**: Tailwind CSS v4 ter-minifikasi lokal (`public/css/app.css`), vendor JS lokal dengan `defer` (`Alpine.js`, `Lucide Icons`, `Chart.js`), Google Fonts non-blocking, serta kompresi Gzip & browser cache jangka panjang di `public/.htaccess`.
- Halaman error khusus lengkap (`401`, `403`, `404`, `419`, `429`, `500`, `502`, `503`, `504`).

### Portal Alumni
- Registrasi & reset kata sandi dengan verifikasi OTP 6-digit via email (`OtpService`).
- Manajemen profil alumni (preview foto profil instan, master jurusan sesuai sekolah, CV/resume privat).
- Formulir Tracer Study dinamis (Bekerja, Kuliah, Wirausaha, Belum Bekerja) termasuk indikator linearitas bidang.
- Lamaran kerja terbuka lintas SMK dengan pelacakan status (*Menunggu BKK*, *Ditinjau BKK*, *Diserahkan ke HRD*, *Diterima*, *Tidak Lolos*).
- Pendaftaran kegiatan/Job Fair lengkap dengan **E-Tiket QR Code** (`LCK-XXXXXXXX`).

### Panel Admin & Analitik Resmi
- Dashboard statistik & grafik tren (ter-cache anti-stampede via `DashboardCacheService`).
- Manajemen data skala besar (10.000+ user) dengan tab status/role bersih, dropdown pencarian berjumlah per sekolah, pilihan batch `10 / 25 / 50 / 100 / Semua`, serta bar aksi massal kontekstual 1-query SQL.
- **Scan QR Absensi** peserta kegiatan/Job Fair dengan deteksi kamera & input manual / USB Barcode Scanner.
- **Kelola Like & Komentar Berita** (`/admin/news/interactions`) dengan isolasi per sekolah untuk Admin BKK dan akses penuh untuk Super Admin.
- **Pusat Analitik & Ekspor Laporan Resmi** (`/admin/analytics`):
  - Cetak / PDF dengan **Kop Resmi** (Logo BKK Lacak.app di kiri & Logo Provinsi Jawa Tengah di kanan) mendukung batas baris hingga **Semua Data**.
  - Ekspor **Excel `.xlsx` asli** (OpenXML tanpa ketergantungan `ext-zip` melalui `SimpleXlsxWriter`) lengkap dengan lebar kolom otomatis, format tanggal rapi, header *freeze*, dan sanitasi anti-formula injection.
- Pengaturan **Pengiriman Email** (`/admin/smtp`) mendukung **SMTP Server** maupun **Google Apps Script (HTTPS Port 443)** untuk jaringan sekolah yang memblokir port `587`/`465` (password & secret token terenkripsi di database, template email HTML seragam, + uji kirim langsung), serta pengaturan **Kebijakan Privasi / Syarat & Ketentuan**.

---

## Teknologi yang Digunakan

- **Backend**: PHP `^8.3`, Laravel `^13.17`
- **Database**: MySQL 8 / MariaDB
- **Frontend**: Blade, Tailwind CSS v4 (self-hosted CLI build), Alpine.js, Lucide Icons, Chart.js (seluruhnya lokal di `public/`), html5-qrcode
- **Email Transport**: SMTP (TLS/SSL) & Google Apps Script Webhook (`App\Mail\Transport\AppscriptTransport`, HTTPS Port 443)
- **Ekspor Spreadsheet**: Pure-PHP OpenXML `.xlsx` (`App\Services\SimpleXlsxWriter`)
- **Pengujian**: PHPUnit `^12.5` (38 feature & unit tests, 639 assertions)

---

## Instalasi Lokal (Setelah `git clone`)

### Prasyarat
- PHP 8.3+ (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `zlib`, `fileinfo`, `gd`)
- Composer 2.x
- MySQL 8+ / MariaDB (misalnya via Laragon di Windows)

### Langkah Setup
```powershell
# 1. Masuk ke folder proyek & install dependensi PHP
composer install

# 2. Salin file konfigurasi environment
Copy-Item .env.example .env

# 3. Generate application key
php artisan key:generate

# 4. Atur koneksi database MySQL pada file .env (DB_DATABASE, DB_USERNAME, DB_PASSWORD)
#    Lalu jalankan migrasi & symlink storage publik
php artisan migrate
php artisan storage:link

# 5. Isi data awal (sekolah, jurusan, akun admin/alumni, lowongan, kegiatan, berita)
php artisan db:seed

# 6. Hangatkan cache produksi (opsional saat lokal, wajib saat produksi)
php artisan optimize
```

### Seeder Tambahan (Opsional)
- **Simulasi 10.000 alumni SMK Purwokerto** (uji skala besar):
  ```powershell
  php artisan db:seed --class=MassAlumniPwtSeeder --force
  ```
- **Data interaksi Like, Komentar & Balasan Admin pada Berita**:
  ```powershell
  php artisan db:seed --class=NewsInteractionSeeder --force
  ```

### Menjalankan Aplikasi
- **Disarankan (Multi-Thread)**: jalankan melalui **Apache / Nginx Laragon** dengan `DocumentRoot` diarahkan langsung ke folder `public/`.
- **Mode pengembangan cepat**:
  ```powershell
  php artisan serve
  ```
- **Queue Worker** (jika `QUEUE_CONNECTION=database` untuk pengiriman email OTP asinkron):
  ```powershell
  php artisan queue:work --sleep=3 --tries=3 --max-time=3600
  ```
- **Rebuild CSS Tailwind v4** (jika menambah/mengubah class Tailwind di Blade):
  ```powershell
  tailwindcss -i resources/css/app.css -o public/css/app.css --minify
  ```

---

## Persiapan Server Produksi (Windows / Laragon + Cloudflare)

Ringkasan konfigurasi yang perlu disiapkan saat menjadikan PC Windows (Laragon) sebagai server produksi (rincian lengkap tersedia di [DEPLOYMENT.md](DEPLOYMENT.md)):

### 1. Optimasi & Keamanan PHP (`php.ini`)
Aktifkan **Zend OPcache** dan matikan fingerprinting versi PHP:
```ini
expose_php = Off
zend_extension=opcache
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.validate_timestamps=0
```
*(Saat `validate_timestamps=0`, selalu **Restart Apache** setelah memperbarui kode PHP.)*

### 2. Optimasi & Keamanan Apache (`httpd.conf` & VirtualHost)
- Arahkan `DocumentRoot` VirtualHost default langsung ke folder `.../lacak_app/public` dengan `Options -Indexes +FollowSymLinks` (jangan membuka root `C:/laragon/www`).
- Aktifkan modul & tuning performa di `httpd.conf`:
  ```apache
  LoadModule deflate_module modules/mod_deflate.so
  LoadModule expires_module modules/mod_expires.so
  LoadModule filter_module modules/mod_filter.so
  Include conf/extra/httpd-mpm.conf

  KeepAlive On
  MaxKeepAliveRequests 100
  KeepAliveTimeout 2
  ServerTokens Prod
  ServerSignature Off
  ```
- Aturan kompresi Gzip, browser cache (`max-age=31536000, immutable`), dan blokir akses dotfile (`.env`, `.git`, `.bak`, `.sql`, `.log`) sudah terpasang otomatis di [public/.htaccess](public/.htaccess).

### 3. Variabel `.env` Produksi & Rate Limit (DevOps)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-sekolah.sch.id
ASSET_URL=/
TRUSTED_PROXIES=127.0.0.1,::1

SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
CACHE_LIMITER=database
QUEUE_CONNECTION=database

# Rate limit halaman publik per menit (user login dibatasi per User ID; tamu per IP)
# Isi RATE_LIMIT_TRUSTED_IPS dengan IP publik Wi-Fi sekolah saat acara besar/Job Fair
RATE_LIMIT_PUBLIC_PER_MINUTE=60
RATE_LIMIT_SEARCH_PER_MINUTE=25
RATE_LIMIT_TRUSTED_IPS=
RATE_LIMIT_TRUSTED_PUBLIC_PER_MINUTE=300
RATE_LIMIT_TRUSTED_SEARCH_PER_MINUTE=100
```
*(Gunakan `SESSION_SECURE_COOKIE=false` hanya jika masih diakses lewat HTTP LAN tanpa HTTPS. Setelah mengubah `.env`, selalu jalankan `php artisan optimize`.)*

### 4. Pengiriman Email Gmail via Google Apps Script (Jika Port `587`/`465` Diblokir)
Jika jaringan/ISP sekolah memblokir port SMTP keluar (`587`/`465`), pengiriman OTP tetap dapat memakai akun Gmail lewat **HTTPS Port 443**:
1. Buka `https://script.google.com` → buat project baru → tempel fungsi `doPost(e)` yang memvalidasi `data.token` lalu memanggil `GmailApp.sendEmail(data.to, data.subject, data.text, { htmlBody: data.html, name: data.from_name })`.
2. Klik **Deploy → New deployment → Web app** (*Execute as: Me*, *Who has access: Anyone*) lalu salin URL `/exec`.
3. Masuk ke **`/admin/smtp`** sebagai Super Admin → pilih driver **Google Apps Script (Gmail via HTTPS Port 443)** → isi **Web App URL** & **Secret Token** → simpan lalu uji dengan tombol **Kirim Email Tes Sekarang**.

### 5. Akses Publik HTTPS (Cloudflare Tunnel), Queue Service & Windows Hardening
- **Cloudflare Tunnel (`cloudflared`)** agar bisa diakses dari internet sekaligus mendapatkan **HTTPS** (wajib untuk kamera Scan QR di HP):
  - *Testing cepat:* `cloudflared tunnel --url http://127.0.0.1:80`
  - *Produksi permanen:* buat Named Tunnel di Cloudflare Zero Trust mengarah ke `http://127.0.0.1:80`, lalu pasang sebagai service (`cloudflared service install <TOKEN>`).
- **Queue Worker Otomatis via NSSM** (jalankan di PowerShell **Run as Administrator**):
  ```powershell
  C:\nssm\nssm.exe install LacakQueue "C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe" "artisan queue:work --sleep=3 --tries=3 --max-time=3600"
  C:\nssm\nssm.exe set LacakQueue AppDirectory "C:\laragon\www\lacak_app"
  Start-Service LacakQueue
  ```
- **Firewall LAN** (hanya jika diakses langsung lewat IP LAN):
  ```powershell
  New-NetFirewallRule -DisplayName "Lacak.app Web" -Direction Inbound -Protocol TCP -LocalPort 80,443 -Action Allow
  ```
- **Anti-Sleep & Auto-Start:** matikan Sleep (`powercfg /change standby-timeout-ac 0`), aktifkan *Run Laragon when Windows starts* & *Start All automatically*, serta ganti seluruh password akun bawaan seeder dan user MySQL `root`.
- **Lokasi Log:** `storage/logs/laravel.log` (aplikasi) dan `C:\laragon\bin\apache\...\logs\access.log` / `error.log` (web server).

---

## Pengujian Otomatis (PHPUnit)

Pastikan database pengujian (`lacak_app_testing` sesuai [phpunit.xml](phpunit.xml)) tersedia, lalu selalu bersihkan cache config sebelum menjalankan test agar `phpunit.xml` dipakai secara akurat:

```powershell
php artisan optimize:clear
php artisan test
php artisan optimize
```

Atau jalankan melalui skrip Composer:
```powershell
composer test
```

---

## Dokumentasi Lanjutan

- **[DEPLOYMENT.md](DEPLOYMENT.md)**: Panduan deploy produksi pada server sekolah Windows (Laragon/Apache + OPcache) maupun VPS Linux (Nginx + PHP-FPM + Cloudflare Anti-DDoS).
- **[SECURITY.md](SECURITY.md)**: Ringkasan kontrol keamanan OWASP (isolasi tenant, penyimpanan CV privat, token HRD, anti-flood 429, SMTP anti-SSRF) dan pelaporan celah keamanan.
- **[LICENSE](LICENSE)**: Lisensi MIT.
