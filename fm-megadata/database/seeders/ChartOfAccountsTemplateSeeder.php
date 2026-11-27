<?php

namespace Database\Seeders;

use App\Services\ChartOfAccountsTemplateService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * COA template 39 akun untuk perusahaan dalam konteks aktif (idempotent, updateOrCreate per kode).
 * Contoh: TenantContext::set($id); (new ChartOfAccountsTemplateSeeder)->run();
 * Sengaja tidak menyentuh semua perusahaan sekaligus agar COA perusahaan lama tidak tercampur.
 */
class ChartOfAccountsTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (TenantContext::id() === null) {
            throw new RuntimeException('Set konteks perusahaan (TenantContext::set) sebelum memasang COA template.');
        }

        app(ChartOfAccountsTemplateService::class)->apply();
    }
}
