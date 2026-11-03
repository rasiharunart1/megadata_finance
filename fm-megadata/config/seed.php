<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Password Akun Seeding Awal
    |--------------------------------------------------------------------------
    |
    | Password default untuk akun yang dibuat oleh UsersSeeder. Nilai dibaca
    | dari environment (SEED_PASSWORD_*) agar tidak ada hardcoded credential
    | yang bocor ke source control. Pada production, nilai ini WAJIB di-set;
    | UsersSeeder akan menolak dijalankan bila masih kosong.
    |
    | Catatan: dibaca lewat config() (bukan env() langsung) supaya tetap
    | berfungsi ketika production menjalankan `php artisan config:cache`.
    |
    */

    'passwords' => [
        'master' => env('SEED_PASSWORD_MASTER'),
        'super_admin' => env('SEED_PASSWORD_SUPER_ADMIN'),
        'admin' => env('SEED_PASSWORD_ADMIN'),
        'operator' => env('SEED_PASSWORD_OPERATOR'),
    ],

];