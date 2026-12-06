<?php

namespace App\Services;

use App\Models\CashFlowCode;
use App\Models\Period;
use App\Models\Plan;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Onboarding tenant baru: tenant + admin + tarif pajak
 * + periode bulan berjalan.
 *
 * CoA dan template jurnal TIDAK di-seed — setiap tenant
 * mengisi sendiri karena struktur akun bisa berbeda-beda.
 */
class TenantOnboardingService
{
    public function createTenant(array $data): Tenant
    {
        return DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['name'],
                'company_name' => $data['company_name'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'province' => $data['province'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'slug' => $data['slug'] ?? Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
                'plan_id' => $data['plan_id'] ?? Plan::where('slug', Plan::DEFAULT_SLUG)->value('id'),
                'is_active' => true,
                'trial_ends_at' => ($data['trial_days'] ?? null) ? now()->addDays((int) $data['trial_days']) : null,
                'contact_email' => $data['contact_email'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if (! empty($data['logo'])) {
                $tenant->update([
                    'logo' => $data['logo']->store('tenant-logos', 'public'),
                ]);
            }

            $this->seedDefaults($tenant, $data);

            return $tenant;
        });
    }

    /**
     * Seed data default tenant: admin + tarif pajak + periode bulan berjalan + Kode Arus Kas bawaan.
     *
     * COA hanya dipasang bila diminta (`coa_template` = true): template 39 akun UMKM jasa
     * (ChartOfAccountsTemplateService). Tanpa itu admin mengisi sendiri via form atau import Excel.
     *
     * Dipakai saat onboarding tenant baru dan saat reset tenant
     * (TenantResetService) supaya tidak ada duplikasi logika seed.
     */
    public function seedDefaults(Tenant $tenant, array $data): void
    {
        TenantContext::set($tenant->id);

        try {
            $this->createAdmin($tenant, $data);
            $this->seedTaxRates();
            $this->seedInitialPeriod();
            CashFlowCode::seedDefaults();

            if (! empty($data['coa_template'])) {
                app(ChartOfAccountsTemplateService::class)->install();
            }
        } finally {
            TenantContext::forget();
        }
    }

    protected function createAdmin(Tenant $tenant, array $data): User
    {
        return User::create([
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            // Pendaftaran mandiri mengirim password yang sudah di-hash (teks asli tidak disimpan selama menunggu OTP).
            'password' => $data['admin_password_hash'] ?? Hash::make($data['admin_password']),
            'role' => 'admin',
            'is_active' => true,
            'tenant_id' => $tenant->id,
            'email_verified_at' => now(),
        ]);
    }

    protected function seedTaxRates(): void
    {
        TaxRate::create([
            'name' => 'PPN',
            'rate' => 0.11,
            'effective_from' => '2022-04-01',
            'is_active' => true,
        ]);
    }

    protected function seedInitialPeriod(): void
    {
        Period::create([
            'year' => now()->year,
            'month' => now()->month,
            'status' => 'open',
        ]);
    }
}
