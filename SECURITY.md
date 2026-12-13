# Kebijakan & Arsitektur Keamanan (OWASP) Lacak.app

Dokumen ini merangkum kontrol keamanan yang diterapkan pada backend Lacak.app mengacu pada standar **OWASP Top 10**.

---

## Kontrol Keamanan yang Diterapkan

### 1. Broken Access Control & Isolasi Multi-Tenant (A01)
- Setiap resource sekolah (`AlumniProfile`, `TracerSubmission`, `JobApplication`, `EventParticipant`, `MasterMajor`, `News`) dibatasi ketat berdasarkan `school_id` untuk peran `admin_bkk`.
- Interaksi berita admin (`Admin\NewsInteractionController`) menggunakan `News::scopeManageableBy()` dan `News::isManageableBy()` sehingga Admin BKK hanya dapat mengelola like, membalas, atau menghapus komentar pada berita milik sekolahnya sendiri (tidak dapat menyentuh sekolah lain maupun BKK Pusat).
- Berkas sensitif **CV lamaran** dan **Resume alumni** disimpan di disk privat (`storage/app/private`) melalui `PrivateDocumentStorage`, hanya dapat diakses melalui endpoint terotorisasi (`/dokumen/cv/{application}`, `/dokumen/resume/{profile}`, dan `/hrd/lowongan/{token}/cv/{application}`).
- Pencegahan *Path Traversal* (termasuk *drive-letter* Windows `:`, *null byte* `\0`, dan symlink escape) menggunakan verifikasi `realpath()` terhadap root direktori disk.

### 2. Keamanan Portal Review HRD & Kriptografi (A02)
- Link HRD menggunakan token acak 40 karakter (`hrd_token`) yang disembunyikan dari serialisasi model (`$hidden = ['hrd_token']`) dan dibersihkan dari objek lowongan milik sekolah lain pada controller admin.
- Verifikasi token HRD menggunakan perbandingan *case-sensitive* dan *constant-time* `hash_equals()` untuk mencegah degradasi entropi akibat collation MySQL *case-insensitive*.
- Respons halaman HRD mengirim header `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, dan `Cache-Control: private, no-store, max-age=0`.
- Password SMTP dan Secret Token Google Apps Script disimpan terenkripsi menggunakan `APP_KEY` (`Crypt::encryptString`), file sesi dienkripsi saat disimpan (`SESSION_ENCRYPT=true`), sedangkan password akun pengguna di-hash menggunakan Bcrypt (`BCRYPT_ROUNDS=12`).

### 3. Perlindungan Injeksi & XSS (A03)
- Seluruh query menggunakan Eloquent / parameterized bindings dengan escaping wildcard `LIKE` (`addcslashes(..., '%_\\')`), pembatasan panjang pencarian publik (maks 100 karakter), serta whitelist nilai filter (`category`, `type`, `school_id`).
- Seluruh ekspor Excel `.xlsx` (`SimpleXlsxWriter`, `AnalyticsReportService`, `TracerExcelExporter`) menetralisir potensi **CSV/Excel Formula Injection** (`=`, `+`, `-`, `@`, tab, CR) dengan awalan `'` dan sanitasi karakter kontrol XML.
- Validasi ketat format tanggal `Y-m-d` pada filter analitik mencegah error SQL *strict mode*, serta validasi skema URL (`http`/`https`) pada profil alumni memblokir skema `javascript:` atau `ftp:`.
- Dokumen CV/resume disajikan dengan `X-Content-Type-Options: nosniff`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'self'`, serta `Content-Disposition: attachment` untuk format non-PDF.

### 4. Autentikasi, Sesi & Anti-Brute Force (A07)
- Login menerapkan per-identifier + IP `RateLimiter` (maksimal 5 gagal/menit) serta perbandingan *constant-time* dengan dummy bcrypt hash untuk mengurangi *timing enumeration*.
- Verifikasi OTP 6-digit dibatasi maksimal 5 percobaan (`OtpService::MAX_VERIFY_ATTEMPTS`) dengan `hash_equals()`, TTL 5 menit, dan pencabutan otomatis setelah batas terlampaui.
- Regenerasi sesi saat login & verifikasi OTP, rotasi `remember_token`, serta pembersihan sesi database saat reset/ganti kata sandi.
- Seluruh halaman terautentikasi dan sensitif mengirim `Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0` dan `Pragma: no-cache` untuk mencegah kebocoran data PII lewat tombol *Back* pada komputer lab sekolah bersama.

### 5. Konfigurasi Aman, Anti-Flood & Anti-SSRF (A05 / A10)
- Header keamanan global melalui `SecurityHeadersMiddleware`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'`, `X-Permitted-Cross-Domain-Policies: none`, `Cross-Origin-Opener-Policy: same-origin`, `Permissions-Policy`, dan `Strict-Transport-Security` (saat HTTPS).
- Pengaturan email memvalidasi hostname/IP SMTP secara ketat (memblokir `169.254.0.0/16`, `0.0.0.0`, `metadata.google.internal`), memaksa driver Google Apps Script (`AppscriptTransport`) hanya mengarah ke `https://script.google.com` dengan pembatasan redirect HTTPS-only (anti-SSRF), membersihkan karakter `\r\n`, membatasi kirim tes (`throttle:5,1`), serta memotong/menyembunyikan detail error mentah.
- Pembacaan `TRUSTED_PROXIES` dilakukan ketat lewat `config('app.trusted_proxies')` (mis. `127.0.0.1,::1`) dan header proxy (`X-Forwarded-Proto` / `CF-Visitor`) hanya dipercaya jika `REMOTE_ADDR` berasal dari proxy terpercaya — mencegah pemalsuan IP untuk bypass rate limiter.
- Proteksi *rate-limit* berlapis berbasis penyimpanan atomik (`CACHE_LIMITER=database`) dan dapat dikonfigurasi via `.env` (`config/rate_limit.php`): halaman publik (default `60/menit`), pencarian publik `?search=` (default `25/menit`), kuota per `user_id` untuk pengguna terautentikasi dan `RATE_LIMIT_TRUSTED_IPS` untuk jaringan Wi-Fi sekolah bersama, ekspor/cetak berat (`15-20/menit`), interaksi berita, pendaftaran/lamaran, dan aksi massal dibatasi maksimal `500` baris per permintaan.
- Hardening web server: `public/.htaccess` memblokir akses langsung ke dotfile (`.env`, `.git`) serta berkas `.bak`/`.sql`/`.log`/`.ini`, `expose_php = Off` menghilangkan `X-Powered-By`, dan `ServerTokens Prod` + `ServerSignature Off` menyembunyikan versi Apache/OpenSSL/PHP.

---

## Pelaporan Kerentanan

Jika Anda menemukan celah keamanan pada instalasi Lacak.app, jangan memublikasikannya secara terbuka sebelum perbaikan diterapkan. Laporkan secara privat kepada pengelola sistem / tim IT sekolah beserta langkah reproduksi, endpoint terkait, dan dampaknya agar dapat segera ditangani.

---

**Dokumen terkait:** [README.md](README.md) · [CONFIGURATION.md](CONFIGURATION.md) · [DEPLOYMENT.md](DEPLOYMENT.md) · [TROUBLESHOOTING.md](TROUBLESHOOTING.md) · [LICENSE](LICENSE)
