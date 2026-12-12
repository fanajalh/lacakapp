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
- Feed 3 kolom dengan muat bertahap (*load-more* parsial), tombol Like, Komentar berjenjang dengan balasan resmi Admin BKK/Super Admin, dan tombol Bagikan (WhatsApp, X, Salin Link).
- Halaman error khusus lengkap (`401`, `403`, `404`, `419`, `429`, `500`, `502`, `503`, `504`).

### Portal Alumni
- Registrasi & reset kata sandi dengan verifikasi OTP 6-digit via email (`OtpService`).
- Manajemen profil alumni (preview foto profil instan, master jurusan sesuai sekolah, CV/resume privat).
- Formulir Tracer Study dinamis (Bekerja, Kuliah, Wirausaha, Belum Bekerja) termasuk indikator linearitas bidang.
- Lamaran kerja terbuka lintas SMK dengan pelacakan status (*Menunggu BKK*, *Ditinjau BKK*, *Diserahkan ke HRD*, *Diterima*, *Tidak Lolos*).
- Pendaftaran kegiatan/Job Fair lengkap dengan **E-Tiket QR Code** (`LCK-XXXXXXXX`).

### Panel Admin & Analitik Resmi
- Dashboard statistik & grafik tren (ter-cache anti-stampede via `DashboardCacheService`).
- Manajemen data skala besar (10.000+ user) dengan dropdown pencarian, pilihan batch `Ambil 10 / 25 / 50 / 100 / Semua Data`, serta aksi massal 1-query SQL.
- **Scan QR Absensi** peserta kegiatan/Job Fair dengan deteksi kamera & input manual.
- **Kelola Like & Komentar Berita** (`/admin/news/interactions`) dengan isolasi per sekolah untuk Admin BKK dan akses penuh untuk Super Admin.
- **Pusat Analitik & Ekspor Laporan Resmi** (`/admin/analytics`):
  - Cetak / PDF dengan **Kop Resmi** (Logo BKK Lacak.app di kiri & Logo Provinsi Jawa Tengah di kanan) mendukung batas baris hingga **Semua Data**.
  - Ekspor **Excel `.xlsx` asli** (OpenXML tanpa ketergantungan `ext-zip` melalui `SimpleXlsxWriter`) lengkap dengan lebar kolom otomatis, format tanggal rapi, header *freeze*, dan sanitasi anti-formula injection.
- Pengaturan **SMTP Email** (password terenkripsi di database + tombol kirim email tes) dan **Kebijakan Privasi / Syarat & Ketentuan** langsung dari dashboard Super Admin.

---

## Teknologi yang Digunakan

- **Backend**: PHP `^8.3`, Laravel `^13.17`
- **Database**: MySQL 8 / MariaDB
- **Frontend**: Blade, Tailwind CSS, Alpine.js, Lucide Icons, Chart.js, html5-qrcode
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
- **Disarankan (Multi-Thread)**: jalankan melalui **Apache / Nginx Laragon** (`http://localhost/lacakapp/public/` atau atur VirtualHost ke folder `public/`).
- **Mode pengembangan cepat**:
  ```powershell
  php artisan serve
  ```
- **Queue Worker** (jika `QUEUE_CONNECTION=database` untuk pengiriman email OTP asinkron):
  ```powershell
  php artisan queue:work --tries=3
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

## Dokumentasi Lanjutan

- **[DEPLOYMENT.md](DEPLOYMENT.md)**: Panduan deploy produksi pada server sekolah Windows (Laragon/Apache + OPcache) maupun VPS Linux (Nginx + PHP-FPM + Cloudflare Anti-DDoS).
- **[SECURITY.md](SECURITY.md)**: Ringkasan kontrol keamanan OWASP (isolasi tenant, penyimpanan CV privat, token HRD, anti-flood 429, SMTP anti-SSRF) dan pelaporan celah keamanan.
- **[LICENSE](LICENSE)**: Lisensi MIT.
