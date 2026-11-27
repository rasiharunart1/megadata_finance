<?php

namespace Database\Seeders;

use App\Models\CashFlowCode;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Kode Arus Kas bawaan (OPR/INV/FIN + TRF-001). Idempotent per kode.
 * Bila konteks perusahaan aktif, hanya perusahaan itu; selain itu semua perusahaan.
 */
class CashFlowCodesSeeder extends Seeder
{
    public function run(): void
    {
        if (TenantContext::id() !== null) {
            CashFlowCode::seedDefaults();

            return;
        }

        foreach (Tenant::pluck('id') as $tenantId) {
            TenantContext::set($tenantId);
            CashFlowCode::seedDefaults();
        }
        TenantContext::forget();
    }
}
