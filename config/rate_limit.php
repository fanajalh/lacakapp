<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Rate Limit Halaman Publik (per menit)
    |--------------------------------------------------------------------------
    | - User yang sudah login dibatasi per User ID (aman dipakai bersama di 1 Wi-Fi).
    | - Tamu (belum login) dibatasi per IP.
    | - IP pada trusted_ips (mis. IP publik Wi-Fi sekolah saat event/Job Fair)
    |   mendapat kuota khusus agar banyak tamu di 1 jaringan tidak saling memblokir.
    */
    'public_per_minute' => max(1, (int) env('RATE_LIMIT_PUBLIC_PER_MINUTE', 60)),
    'search_per_minute' => max(1, (int) env('RATE_LIMIT_SEARCH_PER_MINUTE', 25)),

    'trusted_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('RATE_LIMIT_TRUSTED_IPS', '')),
    ))),
    'trusted_public_per_minute' => max(1, (int) env('RATE_LIMIT_TRUSTED_PUBLIC_PER_MINUTE', 300)),
    'trusted_search_per_minute' => max(1, (int) env('RATE_LIMIT_TRUSTED_SEARCH_PER_MINUTE', 100)),
];
