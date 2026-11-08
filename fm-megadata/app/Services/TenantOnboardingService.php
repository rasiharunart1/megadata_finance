<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalTemplate;
use App\Models\JournalTemplateLine;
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
 * Onboarding tenant baru: tenant + admin + CoA + tarif pajak
 * + template jurnal + periode bulan berjalan.
 */
class TenantOnboardingService
{
    public function createTenant(array $data): Tenant
    {
        return DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['name'],
                            'company_name' => $data['company_name'] ?? null,
                            'slug' => $data['slug'] ?? Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
                            'plan_id' => $data['plan_id'] ?? Plan::where('slug', 'trial')->value('id'),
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
         * Seed data default tenant: admin + CoA + tarif pajak
     * + template jurnal + periode bulan berjalan.
     *
     * Dipakai saat onboarding tenant baru dan saat reset tenant
     * (TenantResetService) supaya tidak ada duplikasi logika seed.
     */
    public function seedDefaults(Tenant $tenant, array $data): void
    {
        // Set context agar semua create di bawah auto-assign tenant_id
        TenantContext::set($tenant->id);

        try {
                $this->createAdmin($tenant, $data);
            $this->seedChartOfAccounts();
            $this->seedTaxRates();
            $this->seedJournalTemplates();
            $this->seedInitialPeriod();
        } finally {
            TenantContext::forget();
        }
    }

    protected function createAdmin(Tenant $tenant, array $data): User
    {
        return User::create([
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            'password' => Hash::make($data['admin_password']),
                'role' => 'admin',
            'is_active' => true,
            'tenant_id' => $tenant->id,
            'email_verified_at' => now(),
        ]);
    }

    protected function seedChartOfAccounts(): void
    {
        $accounts = json_decode(
            file_get_contents(database_path('seeders/json/accounts.json')),
            true
        );

        $idByCode = [];

        foreach ($accounts as $acc) {
            $model = Account::create([
                'code' => $acc['code'],
                'name' => $acc['name'],
                'category' => $acc['category'],
                'normal_balance' => $acc['normal_balance'],
                'is_active' => true,
            ]);
            $idByCode[$acc['code']] = $model->id;
        }

        foreach ($accounts as $acc) {
            if (! empty($acc['parent_code'])) {
                Account::where('code', $acc['code'])->update(['parent_id' => $idByCode[$acc['parent_code']]]);
            }
        }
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

    protected function seedJournalTemplates(): void
    {
        $templates = [
            [
                'name' => 'Pembayaran Upstream',
                'description' => 'Pembayaran tagihan bandwidth upstream (hutang usaha -> kas/bank)',
                'lines' => [
                    ['code' => '2-20103', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Hutang upstream'],
                    ['code' => '1-10001', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                ],
            ],
            [
                'name' => 'Pendapatan Internet + PPN Keluaran',
                'description' => 'Penerimaan pelanggan internet (kas/bank + PPN keluaran -> pendapatan)',
                'lines' => [
                    ['code' => '1-10001', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                    ['code' => '2-20500', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 11, 'description' => 'PPN Keluaran'],
                    ['code' => '4-40101', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Pendapatan broadband'],
                ],
            ],
            [
                'name' => 'Pembelian + PPN Masukan',
                'description' => 'Pembelian perlengkapan dengan PPN masukan',
                'lines' => [
                    ['code' => '1-10200', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Persediaan barang'],
                    ['code' => '1-10500', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 11, 'description' => 'PPN Masukan'],
                    ['code' => '1-10001', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 111, 'description' => 'Kas'],
                ],
            ],
            [
                'name' => 'Pembayaran Gaji',
                'description' => 'Pembayaran gaji karyawan (beban gaji -> kas)',
                'lines' => [
                    ['code' => '6-60101', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Beban gaji'],
                    ['code' => '1-10001', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                ],
            ],
            [
                'name' => 'Beban Listrik & Operasional',
                'description' => 'Pembayaran listrik dan operasional kantor',
                'lines' => [
                    ['code' => '6-60217', 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Beban listrik'],
                    ['code' => '1-10001', 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 100, 'description' => 'Kas'],
                ],
            ],
        ];

        foreach ($templates as $tpl) {
            $resolved = [];
            $missing = [];

            foreach ($tpl['lines'] as $line) {
                $account = Account::where('code', $line['code'])->first();
                if (! $account) {
                    $missing[] = $line['code'];
                    continue;
                }
                $resolved[] = [$account->id, $line];
            }

            if ($missing !== []) {
                continue;
            }

            $template = JournalTemplate::create([
                'name' => $tpl['name'],
                'description' => $tpl['description'],
                'is_active' => true,
            ]);

            foreach ($resolved as $index => [$accountId, $line]) {
                JournalTemplateLine::create([
                    'journal_template_id' => $template->id,
                    'account_id' => $accountId,
                    'side' => $line['side'],
                    'amount_type' => $line['amount_type'],
                    'amount' => $line['amount'],
                    'description' => $line['description'],
                    'line_order' => $index + 1,
                ]);
            }
        }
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
