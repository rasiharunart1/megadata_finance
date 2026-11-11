<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Password Akun Seeding Awal
    |--------------------------------------------------------------------------
    |
    | Password default untuk akun master platform yang dibuat oleh UsersSeeder.
    | Nilai dibaca dari environment (SEED_PASSWORD_SUPER_ADMIN) agar tidak ada
    | hardcoded credential yang bocor ke source control. Pada production,
    | nilai ini WAJIB di-set; UsersSeeder akan menolak dijalankan bila masih
    | kosong.
    |
    | Catatan: dibaca lewat config() (bukan env() langsung) supaya tetap
    | berfungsi ketika production menjalankan `php artisan config:cache`.
    |
    */

    'passwords' => [
            'super_admin' => env('SEED_PASSWORD_SUPER_ADMIN'),
        ],

];