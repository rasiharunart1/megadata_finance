<?php

use App\Models\TaxRate;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('database seeder default hanya membuat akun master platform', function () {
    (new DatabaseSeeder())->run();

    expect(User::count())->toBe(1);
    expect(User::where('email', 'master@megadata.local')->where('role', 'super_admin')->whereNull('tenant_id')->exists())->toBeTrue();

    // Konfigurasi tenant (tarif pajak, template jurnal) tidak di-seed di level
    // platform — dibuat per-tenant saat onboarding atau diinput manual tenant.
    expect(TaxRate::count())->toBe(0);
});
