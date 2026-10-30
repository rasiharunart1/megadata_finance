<?php

namespace Database\Seeders;

use App\Models\Period;
use Illuminate\Database\Seeder;

class PeriodsSeeder extends Seeder
{
    public function run(): void
    {
        // 2023: buku historis dari Excel (Jurnal Pusko 2023, saldo awal 2023-07-01)
        // 2025: data Oktober 2025 (NR/LR DISESUAIKAN + JURNAL PUSKO)
        $periods = [
            ['year' => 2023, 'month' => 7, 'status' => 'archived'],
            ['year' => 2023, 'month' => 8, 'status' => 'archived'],
            ['year' => 2023, 'month' => 9, 'status' => 'archived'],
            ['year' => 2025, 'month' => 10, 'status' => 'closed'],
        ];

        foreach ($periods as $p) {
            Period::updateOrCreate(
                ['year' => $p['year'], 'month' => $p['month']],
                ['status' => $p['status']]
            );
        }

        $this->command?->info('PeriodsSeeder: '.count($periods).' periode.');
    }
}
