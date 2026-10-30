<?php

namespace Database\Seeders;

use App\Models\TaxRate;
use Illuminate\Database\Seeder;

/**
 * Seeder production: tarif pajak dasar (bukan data transaksi).
 * PPN 11% efektif 2022-04-01 (tarif umum saat ini).
 */
class TaxRatesBaseSeeder extends Seeder
{
    public function run(): void
    {
        TaxRate::updateOrCreate(
            ['name' => 'PPN', 'effective_from' => '2022-04-01'],
            ['rate' => 0.11, 'is_active' => true]
        );

        $this->command?->info('TaxRatesBaseSeeder: PPN 11%.');
    }
}
