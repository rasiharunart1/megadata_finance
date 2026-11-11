<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeder DEFAULT (production): HANYA akun master platform (super_admin).
 * Tidak ada data lain yang di-seed di level platform — tarif pajak, template
 * jurnal, CoA, dan user tenant dibuat per-tenant saat onboarding
 * (TenantOnboardingService) atau diinput manual oleh tenant.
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
        ]);
    }
}
