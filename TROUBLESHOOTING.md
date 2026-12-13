# Panduan Pemecahan Masalah (Troubleshooting) Lacak.app

Dokumen ini merangkum lokasi file log serta solusi untuk kendala umum saat menjalankan Lacak.app di lingkungan lokal maupun server produksi Windows (Laragon) / Linux.

---

## 1. Lokasi File Log & Cara Memantau Live

| Jenis Log | Lokasi File | Perintah Pantau Live (PowerShell) |
| --- | --- | --- |
| **Aplikasi Laravel** (Error PHP, DB, SMTP, OTP) | `storage/logs/laravel.log` | `Get-Content storage\logs\laravel.log -Wait -Tail 30` |
| **Apache Access Log** (IP, URL, Status `200`/`429`/`500`) | `C:\laragon\bin\apache\...\logs\access.log` | `Get-Content C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\logs\access.log -Wait -Tail 20` |
| **Apache Error Log** (Error modul/PHP) | `C:\laragon\bin\apache\...\logs\error.log` | `Get-Content C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\logs\error.log -Wait -Tail 20` |
| **Queue Job Gagal** (Email OTP gagal terkirim) | Tabel `failed_jobs` | `php artisan queue:failed` |

---

## 2. Kendala Umum & Solusinya

### A. Pengiriman SMTP Gmail Gagal (`Connection could not be established` / Timeout Port `587` & `465`)
- **Penyebab:** Router/Mikrotik sekolah, ISP, atau antivirus memblokir koneksi keluar (outbound) ke port `587` / `465`.
- **Cara cek di PowerShell:**
  ```powershell
  Test-NetConnection smtp.gmail.com -Port 587
  Test-NetConnection smtp.gmail.com -Port 465
  ```
- **Solusi:**
  1. Minta admin jaringan membuka outbound TCP `587` & `465` untuk IP server; **atau**
  2. Gunakan driver **Google Apps Script (HTTPS Port `443`)** di menu `/admin/smtp` (panduan lengkap di [CONFIGURATION.md](CONFIGURATION.md#opsi-b-google-apps-script--gmail-via-https-port-443)).

### B. CSS / Gambar Tidak Termuat Saat Dibuka Lewat Cloudflare Tunnel (`trycloudflare.com`)
- **Penyebab:** Browser memblokir aset `http://` di dalam halaman `https://` (*Mixed Content*), atau `TRUSTED_PROXIES` belum terbaca setelah `php artisan optimize`.
- **Solusi:**
  1. Pastikan di `.env` sudah terisi `ASSET_URL=/` dan `TRUSTED_PROXIES=127.0.0.1,::1`.
  2. Jalankan `php artisan optimize:clear` lalu `php artisan optimize`.
  3. **Restart Apache** di Laragon (*Stop → Start All*) dan refresh browser (`Ctrl + F5`).

### C. Perubahan Kode PHP / Blade Tidak Muncul di Browser
- **Penyebab:** Di mode produksi, `opcache.validate_timestamps=0` aktif di `php.ini` sehingga Apache menyimpan bytecode PHP lama di memori, atau cache view/config Laravel masih menyimpan versi lama.
- **Solusi:**
  1. Jalankan `php artisan optimize:clear` lalu `php artisan optimize`.
  2. Klik **Stop → Start All** di Laragon (Restart Apache) agar memori OPcache disegarkan.

### D. Kamera Scan QR Absensi Diblokir Browser di HP
- **Penyebab:** Browser modern mewajibkan **HTTPS** agar izin kamera (`getUserMedia`) aktif saat dibuka dari perangkat lain (bukan `localhost`). Jika dibuka via HTTP IP LAN (`http://192.168.x.x`), kamera akan ditolak.
- **Solusi:** Akses server melalui **HTTPS** menggunakan Cloudflare Tunnel (`cloudflared`) atau reverse proxy SSL valid.

### E. Error `Access is denied` di PowerShell Saat Setting Firewall / NSSM / `storage:link`
- **Penyebab:** PowerShell dibuka sebagai user biasa, bukan Administrator.
- **Solusi:** Buka menu **Start → ketik `PowerShell` → klik kanan → Run as administrator** (pastikan judul jendela bertuliskan `Administrator: Windows PowerShell`), lalu ulangi perintahnya.
- **Khusus `winget install NSSM` ditolak di mode Administrator:** unduh langsung zip resmi NSSM (`https://nssm.cc/release/nssm-2.24.zip`) lalu ekstrak `win64\nssm.exe` ke `C:\nssm\nssm.exe`.

### F. Email OTP Tidak Terkirim Setelah Server Restart
- **Penyebab:** `QUEUE_CONNECTION=database` aktif di `.env`, tetapi worker `php artisan queue:work` (atau service NSSM `LacakQueue`) belum berjalan.
- **Solusi:**
  - Cek status service: `Get-Service LacakQueue` (jalankan `Start-Service LacakQueue` jika berhenti); **atau**
  - Jika tidak memakai worker background, ubah `QUEUE_CONNECTION=sync` di `.env` lalu jalankan `php artisan optimize`.

### G. Banyak Siswa di 1 Wi-Fi Sekolah Kena `HTTP 429 Too Many Requests`
- **Penyebab:** Saat diakses melalui internet/Cloudflare dari 1 router sekolah yang sama, semua tamu belum login terbaca memiliki 1 IP publik yang sama.
- **Solusi:**
  - User yang sudah login otomatis dibatasi per `user_id` (tidak bentrok).
  - Untuk tamu belum login saat acara besar/Job Fair, tambahkan IP publik Wi-Fi sekolah ke `RATE_LIMIT_TRUSTED_IPS` di `.env`, lalu jalankan `php artisan optimize`.

### H. `php artisan test` Error Setelah Menjalankan `composer install --no-dev`
- **Penyebab:** Flag `--no-dev` menghapus paket pengembangan (`phpunit`, `faker`, `pint`) dari `vendor/` untuk menghemat ruang di server produksi.
- **Solusi:** Jalankan `composer install` (tanpa `--no-dev`) di lingkungan pengembangan, lalu jalankan `php artisan optimize:clear` sebelum `php artisan test`.

### I. Server Lokal Tidak Bisa Diakses Setelah PC Dinyalakan Ulang
- **Penyebab:** Apache/MySQL Laragon belum menyala atau IP DHCP LAN PC berubah.
- **Solusi:**
  1. Buka Laragon → klik **Start All** (aktifkan *Run Laragon when Windows starts* & *Start All automatically* di *Preferences*).
  2. Cek IP LAN terbaru lewat `ipconfig` di CMD (disarankan set **IP Static / DHCP Reservation** di router sekolah).

---

**Dokumen terkait:** [README.md](README.md) · [CONFIGURATION.md](CONFIGURATION.md) · [DEPLOYMENT.md](DEPLOYMENT.md) · [SECURITY.md](SECURITY.md) · [LICENSE](LICENSE)
