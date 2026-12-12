# Panduan Deployment & Optimasi Produksi Lacak.app

Dokumen ini berisi langkah deploy produksi untuk **server sekolah Windows (Laragon / Apache)** maupun **VPS Linux (Nginx + PHP-FPM)** agar aplikasi berjalan cepat dan stabil menghadapi ribuan alumni serta banjir trafik.

---

## 1. Checklist Konfigurasi `.env` Produksi

Pastikan variabel berikut sudah diatur dengan benar pada file `.env` server produksi:

```env
APP_NAME="Lacak.app"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://bkk.sekolahanda.sch.id

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_lacakap
DB_USERNAME=lacak_user
DB_PASSWORD=ganti_dengan_password_kuat

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
# Aktifkan true jika domain sudah menggunakan HTTPS:
SESSION_SECURE_COOKIE=true

QUEUE_CONNECTION=database
CACHE_STORE=file
# Wajib database atau redis agar rate-limiter anti-flood bersifat atomik saat multi-thread:
CACHE_LIMITER=database

# Isi daftar IP reverse proxy (Cloudflare/Nginx) jika berada di belakang proxy:
TRUSTED_PROXIES=
```

> **Catatan SMTP Email:** Konfigurasi SMTP dapat diubah langsung oleh Super Admin melalui menu **Pengaturan SMTP** (`/admin/smtp`) tanpa perlu mengedit `.env` berulang kali. Password SMTP disimpan dalam bentuk terenkripsi (`Crypt::encryptString`).

---

## 2. Perintah Deploy / Update Kode

Jalankan urutan perintah berikut setiap kali melakukan pembaruan kode di server:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan optimize:clear
php artisan optimize
```

> Jika `QUEUE_CONNECTION=database`, jalankan worker untuk memproses pengiriman email OTP secara asinkron:
> ```bash
> php artisan queue:work --sleep=3 --tries=3 --max-time=3600
> ```

---

## 3. Optimasi Server Sekolah Windows (Laragon / Apache)

1. **Jangan gunakan `php artisan serve` untuk operasional.** `artisan serve` di Windows bersifat *single-threaded* (~5 req/detik). Gunakan **Apache** atau **Nginx** di Laragon yang bersifat *multi-threaded*.
2. **Arahkan DocumentRoot VirtualHost ke folder `public/`** (`C:/laragon/www/lacakapp/public`), bukan root proyek, agar file `.env` dan `storage/` tidak pernah dapat diakses langsung dari web.
3. **Aktifkan Zend OPcache di `php.ini` Laragon** (berdampak sangat besar pada kecepatan PHP di Windows):
   ```ini
   zend_extension=opcache
   opcache.enable=1
   opcache.memory_consumption=128
   opcache.interned_strings_buffer=16
   opcache.max_accelerated_files=10000
   opcache.validate_timestamps=0
   ```
   Setelah mengubah `php.ini`, restart Apache dari panel Laragon. (Jika nanti melakukan update kode PHP saat `validate_timestamps=0`, restart Apache agar cache bytecode diperbarui.)
4. **Pastikan izin tulis folder `storage/` dan `bootstrap/cache/`** tersedia untuk user layanan Apache/IIS.

---

## 4. Deploy Produksi di VPS Linux (Nginx + PHP-FPM + Anti-Flood)

Untuk kapasitas ratusan hingga ribuan request/detik dan ketahanan tinggi terhadap flood, gunakan Nginx + PHP 8.3-FPM + OPcache + Redis/MySQL.

### Contoh Konfigurasi Nginx dengan Rate Limiting (`limit_req_zone`)

Tambahkan di blok `http { ... }` pada `/etc/nginx/nginx.conf`:
```nginx
limit_req_zone $binary_remote_addr zone=lacak_web:10m rate=15r/s;
limit_req_zone $binary_remote_addr zone=lacak_auth:10m rate=5r/m;
```

Contoh Server Block (`/etc/nginx/sites-available/lacakapp`):
```nginx
server {
    listen 80;
    server_name bkk.sekolahanda.sch.id;
    root /var/www/lacakapp/public;
    index index.php;

    client_max_body_size 10M;
    server_tokens off;

    gzip on;
    gzip_comp_level 4;
    gzip_min_length 1024;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml text/javascript image/svg+xml;

    location / {
        limit_req zone=lacak_web burst=30 nodelay;
        limit_req_status 429;
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/(login|register|verify-otp|forgot-password|reset-password) {
        limit_req zone=lacak_auth burst=10 nodelay;
        limit_req_status 429;
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 5. Proteksi DDoS Skala Internet (Cloudflare)

Rate limiter di Laravel (`throttle:public-web`) melindungi level aplikasi dari banjir 1 IP atau query pencarian berat, namun serangan DDoS volumetrik (ribuan IP/botnet) harus disaring di lapisan edge sebelum menyentuh server:

1. Arahkan DNS domain sekolah melalui **Cloudflare** (status *Proxied* / awan oranye).
2. Aktifkan **SSL/TLS Full (Strict)** dan **Always Use HTTPS**.
3. Aktifkan **Bot Fight Mode** serta **WAF Rate Limiting Rule** (misalnya batasi `/login`, `/register`, `/berita/*/komentar`, dan query `?search=`).
4. Set `TRUSTED_PROXIES` di `.env` agar `$request->ip()` membaca IP pengunjung asli dari header proxy secara aman (bukan IP Cloudflare).
5. Saat terjadi serangan aktif, aktifkan **Under Attack Mode** di dashboard Cloudflare agar trafik bot langsung disaring di edge sementara alumni dan admin tetap dapat mengakses portal.
