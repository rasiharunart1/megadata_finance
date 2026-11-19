<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy
    |--------------------------------------------------------------------------
    |
    | CSP_MODE: 'enforce' (default), 'report-only' (hanya melaporkan pelanggaran di
    | konsol browser, tidak memblokir), atau 'off'. Skrip inline dan eval masih
    | diizinkan karena Alpine.js dan sebagian halaman memakainya; pembatasan utama
    | ada pada asal sumber (script/style/font/img/connect), frame, base-uri,
    | form-action, dan object.
    |
    */

    'csp' => [
        'mode' => env('CSP_MODE', 'enforce'),

        // Asal eksternal yang dipakai aplikasi (Leaflet, font, peta OpenStreetMap, pencarian alamat).
        'script_src' => ['https://unpkg.com'],
        'style_src' => ['https://unpkg.com', 'https://fonts.bunny.net'],
        'font_src' => ['https://fonts.bunny.net'],
        'img_src' => ['https://unpkg.com', 'https://tile.openstreetmap.org', 'https://*.tile.openstreetmap.org'],
        'connect_src' => ['https://nominatim.openstreetmap.org'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Row Level Security PostgreSQL
    |--------------------------------------------------------------------------
    |
    | Lapis kedua isolasi antar perusahaan di tingkat database. RLS_ENABLED=true membuat aplikasi
    | mengirim konteks perusahaan ke database di setiap request; kebijakan sendiri dipasang dengan
    | `php artisan rls:enable`. Efektif hanya bila aplikasi terhubung memakai role database yang BUKAN
    | superuser dan tanpa BYPASSRLS (lihat tools/ops/postgres-roles.sql). Tabel `users` dikecualikan
    | karena dibaca sebelum konteks perusahaan diketahui (proses login).
    |
    */

    'rls' => [
        'enabled' => (bool) env('RLS_ENABLED', false),
        'excluded_tables' => ['users'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Autentikasi dua faktor (TOTP) — saat ini NONAKTIF (TWO_FACTOR_ENABLED=false)
    |--------------------------------------------------------------------------
    |
    | Role yang WAJIB mengaktifkan 2FA (dipisah koma). Pengguna role ini akan
    | diarahkan ke halaman pengaturan 2FA sampai selesai. Kosongkan untuk
    | menonaktifkan kewajiban (2FA tetap bisa diaktifkan sukarela oleh semua role).
    |
    */

    'two_factor' => [
        // Saklar utama fitur 2FA. false = 2FA tidak diminta di mana pun (login web, API, kewajiban role),
        // menu 2FA tersembunyi, dan halaman /two-factor tidak tersedia. Data 2FA yang sudah ada tetap tersimpan
        // dan berlaku lagi saat saklar dinyalakan.
        'enabled' => (bool) env('TWO_FACTOR_ENABLED', false),

        'required_roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('TWO_FACTOR_REQUIRED_ROLES', 'super_admin,admin'))))),
        'issuer' => env('TWO_FACTOR_ISSUER', env('BRAND_NAME', 'NHMedia Finance')),
        'window' => 1,
    ],

];
