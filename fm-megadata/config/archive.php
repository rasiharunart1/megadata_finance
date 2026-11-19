<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Arsip log aktivitas
    |--------------------------------------------------------------------------
    |
    | Log yang lebih tua dari `keep_months` dipindahkan dari tabel activity_log ke
    | berkas JSONL terkompresi (satu berkas per bulan per cakupan: platform atau
    | per perusahaan) beserta manifest berisi jumlah baris dan hash SHA-256.
    | Baris database baru dihapus setelah berkas arsip lolos verifikasi.
    |
    | `disk` menunjuk ke disk filesystem Laravel. Saat ini disk lokal di server
    | (ARCHIVE_PATH, sebaiknya volume terpisah); pindah ke object storage cukup
    | dengan mengganti ARCHIVE_DISK=s3 (atau disk lain) tanpa mengubah kode.
    |
    */

    'enabled' => (bool) env('ARCHIVE_ENABLED', false),

    'disk' => env('ARCHIVE_DISK', 'archive'),

    'keep_months' => (int) env('ARCHIVE_KEEP_MONTHS', 12),

    'chunk' => 1000,

    'path' => 'activity-logs',

    /** Versi skema berkas arsip; dicatat di manifest agar log lama tetap bisa dibaca di masa depan. */
    'schema_version' => 1,

];
