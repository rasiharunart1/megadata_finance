<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeder DEV OPSIONAL: data historis lengkap dari file Excel Pusko ISP.
 * JANGAN dijalankan di production — hanya untuk verifikasi angka laporan.
 *
 *   php artisan migrate:fresh --seed --class=DevExcelSeeder
 */
class DevExcelSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UsersSeeder::class,
            TaxRatesSeeder::class,
            AccountsSeeder::class,
            PeriodsSeeder::class,
            OpeningBalancesSeeder::class,
            JournalsSeeder::class,
            AdjustmentJournalsSeeder::class,
            VendorsSeeder::class,
            JournalTemplatesSeeder::class,
        ]);
    }
}
