<?php

namespace Database\Seeders;

use App\Models\TaxRate;
use Illuminate\Database\Seeder;

class TaxRatesSeeder extends Seeder
{
    public function run(): void
    {
        $rates = json_decode(
            file_get_contents(database_path('seeders/json/tax_rates.json')),
            true
        );

        foreach ($rates as $rate) {
            TaxRate::updateOrCreate(
                ['name' => $rate['name'], 'effective_from' => $rate['effective_from']],
                ['rate' => $rate['rate'], 'is_active' => true]
            );
        }

        $this->command?->info('TaxRatesSeeder: '.count($rates).' tarif.');
    }
}
