<p align="center">
  <img src="public/images/logo-lacak.svg" width="84" alt="Logo Lacak.app">
</p>

<h1 align="center">Lacak.app</h1>

<p align="center">
  <strong>Portal Bursa Kerja Khusus (BKK), Job Fair QR &amp; Tracer Study Multi-Sekolah SMK</strong><br>
  Dibangun dengan Laravel 13, PHP 8.3+, dan MySQL untuk operasional sekolah skala besar.
</p>

<p align="center">
  <a href="CONFIGURATION.md"><strong>Pengaturan</strong></a> &middot;
  <a href="DEPLOYMENT.md"><strong>Deployment</strong></a> &middot;
  <a href="SECURITY.md"><strong>Keamanan</strong></a> &middot;
  <a href="TROUBLESHOOTING.md"><strong>Troubleshooting</strong></a> &middot;
  <a href="LICENSE"><strong>Lisensi</strong></a>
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

## Dokumentasi Lengkap

Seluruh panduan teknis telah dipisahkan per topik agar mudah dicari:

| Dokumen | Isi & Kegunaan |
| --- | --- |
| **[README.md](README.md)** | Gambaran proyek, peran pengguna, fitur utama, stack teknologi, instalasi lokal & pengujian. |
| **[CONFIGURATION.md](CONFIGURATION.md)** | Panduan pengaturan `.env`, rate limit DevOps, pengiriman email (SMTP & Google Apps Script Port 443), build Tailwind v4 lokal, dokumen legal & akun seeder. |
| **[DEPLOYMENT.md](DEPLOYMENT.md)** | Panduan deploy produksi pada server Windows (Laragon/Apache, OPcache, MPM, NSSM, Cloudflare Tunnel, Firewall) maupun VPS Linux (Nginx + PHP-FPM + Anti-DDoS). |
| **[SECURITY.md](SECURITY.md)** | Arsitektur & kontrol keamanan standar OWASP Top 10 (isolasi tenant, CV privat, token HRD, CSP, anti-SSRF, anti-flood) dan pelaporan celah. |
| **[TROUBLESHOOTING.md](TROUBLESHOOTING.md)** | Lokasi file log (`laravel.log`, Apache) dan solusi kendala umum (SMTP diblokir, Mixed Content, OPcache, kamera QR, Firewall/NSSM, HTTP 429). |
| **[LICENSE](LICENSE)** | Lisensi sumber terbuka MIT License. |
