<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeder DEFAULT (production): users + konfigurasi dasar saja.
 * Data keuangan (CoA, jurnal, saldo) KOSONG - diinput manual via form.
 *
 * Untuk data Excel historis (dev/verifikasi angka laporan):
 *   php artisan db:seed --class=DevExcelSeeder
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UsersSeeder::class,
            TaxRatesBaseSeeder::class,
            JournalTemplatesSeeder::class,
        ]);
    }
}
