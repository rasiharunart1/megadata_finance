<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use App\Services\ChartOfAccountsTemplateService;
use App\Services\InvoiceService;
use App\Services\JournalService;
use App\Services\OpeningBalanceService;
use App\Services\TenantOnboardingService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Skenario uji template Excel (Agustus–September 2026), data fiktif:
 *
 * Saldo awal: Kas 1.000.000; Modal Awal 1.000.000.
 * 01-08 BKM  D Kas 2.000.000 / K Tambahan Modal disetor 2.000.000            (FIN-001)
 * 22-08 INV  D Piutang Usaha 2.650.000 / K Pendapatan Jasa 900.000 / K Deposit Pelanggan 1.750.000
 * 25-08 BKM  D Bank ICBC 2.650.000 / K Piutang Usaha 2.650.000               (OPR-001)
 * 28-08 BKK  D Biaya Admin Bank 10.000 / K Bank ICBC 10.000                  (OPR-004)
 * 31-08 AJP  D Gaji Karyawan 1.000.000 / K Hutang Pajak 50.000 / K Hutang Gaji 950.000
 * 04-09 BKK  D Hutang Gaji Karyawan 950.000 / K Bank ICBC 950.000            (OPR-003)
 *
 * Semua jurnal di-approve. Hasil yang diharapkan: lihat tests/Feature/Finance/TemplateScenarioTest.php.
 *
 * Pemakaian dev: php artisan db:seed --class=FinanceScenarioSeeder  (membuat perusahaan baru "PT. Maju Mundur").
 */
class FinanceScenarioSeeder extends Seeder
{
    public function run(): void
    {
        if (TenantContext::id() === null) {
            $slug = 'maju-mundur-'.Str::lower(Str::random(5));
            $tenant = app(TenantOnboardingService::class)->createTenant([
                'name' => 'PT. Maju Mundur',
                'company_name' => 'PT. Maju Mundur',
                'city' => 'Jakarta',
                'slug' => $slug,
                'admin_name' => 'Admin Maju Mundur',
                'admin_email' => "admin+{$slug}@example.test",
                'admin_password' => Str::password(16),
                'coa_template' => true,
            ]);
            TenantContext::set($tenant->id);
            $userId = User::where('tenant_id', $tenant->id)->value('id');
            try {
                self::scenario($userId);
            } finally {
                TenantContext::forget();
            }

            $this->command?->info("Skenario dibuat untuk perusahaan {$tenant->name} (slug {$slug}).");

            return;
        }

        self::scenario(User::where('tenant_id', TenantContext::id())->value('id'));
    }

    /**
     * Jalankan skenario untuk perusahaan dalam konteks aktif. COA template & kode arus kas dipasang bila belum ada.
     *
     * @return array<string, Journal> jurnal per kunci skenario
     */
    public static function scenario(?int $userId): array
    {
        if (! Account::query()->exists()) {
            app(ChartOfAccountsTemplateService::class)->install();
        }
        CashFlowCode::seedDefaults();

        foreach ([8, 9] as $month) {
            Period::firstOrCreate(['year' => 2026, 'month' => $month], ['status' => 'open']);
        }

        $acc = Account::pluck('id', 'code');
        $code = CashFlowCode::pluck('id', 'code');
        $userId ??= 0;

        Account::whereKey($acc['111001'])->update(['opening_balance' => '1000000']);
        Account::whereKey($acc['300001'])->update(['opening_balance' => '1000000']);
        app(OpeningBalanceService::class)->sync($userId ?: null);

        $journals = app(JournalService::class);
        $created = [];

        $created['setor_modal'] = $journals->create([
            'transaction_date' => '2026-08-01', 'year' => 2026, 'month' => 8, 'voucher_type' => 'BKM',
            'description' => 'Setor modal pemilik', 'counterparty' => 'Pemilik',
            'cash_account_id' => $acc['111001'], 'cash_flow_code_id' => $code['FIN-001'],
            'lines' => [['account_id' => $acc['300002'], 'credit' => '2000000', 'description' => 'setor modal pemilik']],
        ], $userId);

        $invoice = app(InvoiceService::class)->create([
            'invoice_date' => '2026-08-22', 'customer_name' => 'Rieska Dwi Rifayanti', 'order_no' => 'OI216867316280016896',
            'receivable_account_id' => $acc['113001'],
            'items' => [
                ['description' => 'Jasa Sewa Iphone 13 128GB - 12 Bulan', 'quantity' => '1', 'unit_price' => '900000', 'account_id' => $acc['400001']],
                ['description' => 'Deposit', 'quantity' => '1', 'unit_price' => '1750000', 'account_id' => $acc['220001']],
            ],
        ], $userId);
        $created['invoice'] = $invoice->journal;

        $created['pelunasan'] = $journals->create([
            'transaction_date' => '2026-08-25', 'year' => 2026, 'month' => 8, 'voucher_type' => 'BKM',
            'description' => 'Pelunasan '.$invoice->invoice_no, 'counterparty' => 'Rieska Dwi Rifayanti', 'invoice_id' => $invoice->id,
            'cash_account_id' => $acc['112001'], 'cash_flow_code_id' => $code['OPR-001'],
            'lines' => [['account_id' => $acc['113001'], 'credit' => '2650000']],
        ], $userId);

        $created['admin_bank'] = $journals->create([
            'transaction_date' => '2026-08-28', 'year' => 2026, 'month' => 8, 'voucher_type' => 'BKK',
            'description' => 'Biaya admin bank Agustus', 'counterparty' => 'Bank ICBC',
            'cash_account_id' => $acc['112001'], 'cash_flow_code_id' => $code['OPR-004'],
            'lines' => [['account_id' => $acc['600010'], 'debit' => '10000']],
        ], $userId);

        $created['akrual_gaji'] = $journals->create([
            'transaction_date' => '2026-08-31', 'year' => 2026, 'month' => 8, 'voucher_type' => 'AJP',
            'description' => 'Akrual gaji Agustus 2026',
            'lines' => [
                ['account_id' => $acc['600001'], 'debit' => '1000000', 'description' => 'gaji karyawan bulan Agustus 2026'],
                ['account_id' => $acc['240001'], 'credit' => '50000', 'description' => 'pph 21 gaji karyawan bulan Agustus 2026'],
                ['account_id' => $acc['230001'], 'credit' => '950000', 'description' => 'utang gaji karyawan bulan Agustus 2026'],
            ],
        ], $userId);

        $created['bayar_gaji'] = $journals->create([
            'transaction_date' => '2026-09-04', 'year' => 2026, 'month' => 9, 'voucher_type' => 'BKK',
            'description' => 'Gaji karyawan bulan Agustus 26', 'counterparty' => 'Karyawan',
            'cash_account_id' => $acc['112001'], 'cash_flow_code_id' => $code['OPR-003'],
            'lines' => [['account_id' => $acc['230001'], 'debit' => '950000']],
        ], $userId);

        foreach ($created as $journal) {
            $journal->update(['status' => 'approved', 'approved_by' => $userId ?: null, 'approved_at' => now()]);
        }

        return $created;
    }
}
