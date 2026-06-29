<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas Portal
    |--------------------------------------------------------------------------
    */
    'name' => env('PORTAL_NAME', 'Portal Roudhatul Quran Mojokerto'),

    /*
    |--------------------------------------------------------------------------
    | Daftar Aplikasi / Menu Portal
    |--------------------------------------------------------------------------
    |
    | Setiap menu yang ditampilkan pada dashboard portal. Menu dengan "sso"
    | bernilai true akan diarahkan melewati jembatan SSO terlebih dahulu
    | sehingga identitas pengguna ikut dikirim ke aplikasi tujuan.
    |
    */
    'apps' => [
        'sikeu' => [
            'name' => 'SIKEU',
            'description' => 'Sistem Informasi Keuangan',
            'icon' => 'wallet',
            'color' => '#0ea5e9',
            'url' => env('SIKEU_URL', '#'),
            'sso' => false,
        ],
        'chassless' => [
            'name' => 'Chassless',
            'description' => 'Sistem Kas & Pembayaran Non-Tunai',
            'icon' => 'card',
            'color' => '#8b5cf6',
            'url' => env('CHASSLESS_URL', '#'),
            'sso' => false,
        ],
        'absensi' => [
            'name' => 'Absensi',
            'description' => 'Sistem Presensi Digital',
            'icon' => 'fingerprint',
            'color' => '#22c55e',
            'url' => env('ABSENSI_SSO_URL', 'https://presensi-raudhatulquran.smartpayment.co.id/login.php'),
            'sso' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi SSO Absensi
    |--------------------------------------------------------------------------
    |
    | "secret" dipakai untuk menandatangani token SSO agar aplikasi Absensi
    | dapat memverifikasi bahwa permintaan login benar berasal dari portal.
    | "ttl" adalah masa berlaku token dalam detik.
    |
    */
    'sso' => [
        'secret' => env('SSO_SHARED_SECRET', 'ganti-dengan-secret-yang-aman'),
        'ttl' => env('SSO_TOKEN_TTL', 300),
    ],

];
