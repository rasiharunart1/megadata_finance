<?php

/**
 * Test pembuktian temuan audit (docs/audit/FINANCE_AUDIT_REPORT.md).
 *
 * Setiap test menyatakan perilaku yang BENAR. Test yang gagal karena bug diberi ->skip('FIN-xxx ...')
 * (jangan diubah agar lulus); hapus ->skip() ketika perbaikannya selesai. Keputusan yang belum diambil
 * pemilik memakai ->todo().
 */

use App\Models\Account;
use App\Models\Asset;
use App\Models\Invoice;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\Plan;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AssetDisposalService;
use App\Services\CashFlowService;
use App\Services\ClosingService;
use App\Services\DepreciationService;
use App\Services\EquityChangeService;
use App\Services\IncomeStatementService;
use App\Services\JournalService;
use App\Services\LedgerService;
use App\Services\OpeningBalanceService;
use App\Services\PlanLimitService;
use App\Services\Reports\BalanceSheetReport;
use App\Services\Reports\CashFlowReport;
use App\Services\Reports\GeneralLedgerReport;
use App\Services\Reports\PeriodFilter;
use App\Services\Reports\TrialBalanceReport;
use App\Services\TaxCalculationService;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Finance\FinanceFixtures as Fx;
use Tests\Feature\Finance\TemplateFixtures;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->a = Fx::chart();
    $this->march = Period::create(['year' => 2026, 'month' => 3, 'status' => 'open']);
    $this->approve = fn (Journal $j) => tap($j)->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);
});

test('FIN-001 jurnal bertipe closing tidak boleh membuat Laba Rugi berbeda dari Neraca', function () {
    $a = $this->a;
    $payload = Fx::payload([[$a['cash'], '1000000.00', '0'], [$a['revenue'], '0', '1000000.00']], '2026-03-10', 3, 'closing');

    // Tipe sistem (closing/opening) ditolak untuk input manual lewat web...
    foreach (['closing', 'opening'] as $type) {
        $this->actingAs($this->admin)->post('/journals', array_replace($payload, ['type' => $type]))
            ->assertSessionHasErrors('type');
    }
    expect(Journal::count())->toBe(0);

    // ...dan lewat API.
    Sanctum::actingAs($this->admin);
    $this->postJson('/api/v1/journals', $payload)->assertUnprocessable()->assertJsonValidationErrors('type');
    expect(Journal::count())->toBe(0);

    // Jurnal biasa tidak bisa diubah menjadi tipe closing lewat edit.
    $normal = Fx::post($this->march, '2026-03-11', [[$a['cash'], '500.00', '0'], [$a['revenue'], '0', '500.00']]);
    $this->actingAs($this->admin)->put("/journals/{$normal->id}", [
        'transaction_date' => '2026-03-11', 'type' => 'closing', 'description' => 'x',
        'lines' => [
            ['account_id' => $a['cash']->id, 'debit' => '500.00', 'credit' => '0'],
            ['account_id' => $a['revenue']->id, 'debit' => '0', 'credit' => '500.00'],
        ],
    ])->assertSessionHasErrors('type');
    expect($normal->fresh()->type)->toBe('transaction');

    // Akibatnya Laba Rugi tetap sama dengan Neraca.
    $t = app(IncomeStatementService::class)->ytdTotals(2026, 3);
    $profit = $t['revenue'] - $t['cogs'] - $t['opex'] + $t['otherIncome'] - $t['otherExpense'];
    $bs = $this->actingAs($this->admin)->get('/reports/balance-sheet?year=2026&month=3')->assertOk();

    expect($profit)->toEqualWithDelta($bs->viewData('currentYearEarnings'), 0.005);
});

test('FIN-002 tarif 0,5 dan 1 (persen) yang diinput lewat form dibaca 0,5% dan 1%', function () {
    foreach (['USO' => '0.5', 'PPN' => '1'] as $name => $percent) {
        $this->actingAs($this->admin)->post('/tax-rates', ['name' => $name, 'rate' => $percent, 'effective_from' => '2026-01-01', 'is_active' => 1]);
    }

    expect(app(TaxCalculationService::class)->rateFor('USO', Carbon::parse('2026-06-01')))->toEqualWithDelta(0.005, 0.000001)
        ->and(app(TaxCalculationService::class)->rateFor('PPN', Carbon::parse('2026-06-01')))->toEqualWithDelta(0.01, 0.000001);
});

test('FIN-003 angka lebih dari 2 desimal ditolak; 2 desimal dan noise float diterima; selisih 1 sen ditolak', function () {
    $a = $this->a;
    $service = app(JournalService::class);

    // 0.006 + 0.006 = 0.012 lolos toleransi lama, tetapi tidak seimbang setelah dibulatkan DB.
    expect(fn () => $service->create(Fx::payload([[$a['cash'], '0.006', '0'], [$a['bank'], '0.006', '0'], [$a['revenue'], '0', '0.012']]), $this->admin->id))
        ->toThrow(ValidationException::class);

    // Selisih 1 sen ditolak (toleransi 0,005 dihapus).
    expect(fn () => $service->create(Fx::payload([[$a['cash'], '100.01', '0'], [$a['revenue'], '0', '100.00']]), $this->admin->id))
        ->toThrow(ValidationException::class);

    // Noise float dari kode internal (0.1 + 0.2) tetap diterima dan tersimpan persis.
    $journal = $service->create(Fx::payload([[$a['cash'], 0.1 + 0.2, '0'], [$a['revenue'], '0', '0.30']]), $this->admin->id);
    expect($journal->total_debit)->toBe('0.30')->and($journal->total_credit)->toBe('0.30');

    // Nominal 2 desimal biasa tetap diterima.
    $ok = $service->create(Fx::payload([[$a['cash'], '1500000.50', '0'], [$a['revenue'], '0', '1500000.50']]), $this->admin->id);
    expect($ok->total_debit)->toBe('1500000.50');
});

test('FIN-004 mengubah keterangan jurnal penyusutan approved tidak boleh mengubah akumulasi penyusutan aset', function () {
    $asset = Asset::create([
        'code' => 'AST-F4', 'name' => 'Laptop', 'asset_account_id' => $this->a['equipment']->id,
        'accumulated_depreciation_account_id' => $this->a['accum']->id, 'expense_account_id' => $this->a['depExpense']->id,
        'acquisition_cost' => 12000000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 36, 'salvage_value' => 0, 'is_active' => true,
    ]);
    $journal = ($this->approve)(app(DepreciationService::class)->createMonthlyJournal($asset, $this->march, $this->admin->id));
    $before = $asset->accumulatedDepreciation();

    $payload = Fx::payload([
        [$this->a['depExpense'], '333333.33', '0'], [$this->a['accum'], '0', '333333.33'],
    ], $journal->transaction_date->toDateString(), 3, 'depreciation');
    $payload['description'] = 'Penyusutan laptop kantor Maret';
    $this->actingAs($this->admin)->put("/journals/{$journal->id}", $payload)->assertRedirect();

    expect($asset->fresh()->accumulatedDepreciation())->toEqualWithDelta($before, 0.005)
        ->and($journal->fresh()->asset_id)->toBe($asset->id);
});

test('FIN-004 aset berkode mirip tidak saling mengambil jurnal penyusutan', function () {
    $make = fn (string $code) => Asset::create([
        'code' => $code, 'name' => "Aset {$code}", 'asset_account_id' => $this->a['equipment']->id,
        'accumulated_depreciation_account_id' => $this->a['accum']->id, 'expense_account_id' => $this->a['depExpense']->id,
        'acquisition_cost' => 1200000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 12, 'salvage_value' => 0, 'is_active' => true,
    ]);
    $one = $make('AST-1');
    $ten = $make('AST-10');
    ($this->approve)(app(DepreciationService::class)->createMonthlyJournal($one, $this->march, $this->admin->id));

    expect($one->fresh()->depreciatedMonths())->toBe(1)->and($ten->fresh()->depreciatedMonths())->toBe(0);
    // Penyusutan ganda untuk aset yang sama pada periode yang sama tetap ditolak.
    expect(fn () => app(DepreciationService::class)->createMonthlyJournal($one, $this->march, $this->admin->id))
        ->toThrow(ValidationException::class);
});

test('FIN-005 saldo awal: boleh diubah (dengan log) saat periode terbuka, ditolak dan tidak menulis ulang setelah periode ditutup', function () {
    $jan = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $cash = $this->a['cash'];
    $cash->update(['opening_balance' => '5000000.00']);
    $opening = app(OpeningBalanceService::class)->sync($this->admin->id);

    $put = fn (array $over) => $this->actingAs($this->admin)->put("/accounts/{$cash->id}", $over + [
        'code' => $cash->code, 'name' => $cash->name, 'category' => $cash->category, 'normal_balance' => 'D',
        'opening_balance' => '5000000.00', 'is_cash' => 1, 'is_active' => 1,
    ]);

    // Periode masih terbuka: perubahan diizinkan dan dicatat sebelum/sesudah di log jurnal.
    $put(['opening_balance' => '5500000.00'])->assertSessionHasNoErrors();
    expect((string) $opening->fresh()->total_debit)->toBe('5500000.00');
    $log = Activity::where('subject_id', $opening->id)->where('description', 'Mengubah jurnal saldo awal')->latest('id')->first();
    expect($log->properties['sebelum'][0]['debit'])->toBe('5000000.00')
        ->and($log->properties['sesudah'][0]['debit'])->toBe('5500000.00');

    // Setelah periode ditutup: ditolak, jurnal tidak ditulis ulang, dan saldo awal akun ikut batal.
    $jan->update(['status' => 'closed']);
    $put(['opening_balance' => '6000000.00'])->assertSessionHasErrors('opening_balance');
    expect((string) $opening->fresh()->total_debit)->toBe('5500000.00')
        ->and((string) $cash->fresh()->opening_balance)->toBe('5500000.00');

    // Ganti nama akun (saldo awal tidak berubah) tetap boleh.
    $put(['name' => 'Kas Besar', 'opening_balance' => '5500000.00'])->assertSessionHasNoErrors();
    expect($cash->fresh()->name)->toBe('Kas Besar');
});

// FIN-006 digantikan penomoran voucher PREFIX-YYYY-MM-NNN (keputusan pemilik Q3, 2026-11-28).
test('FIN-006/Q3 nomor voucher melanjutkan angka terbesar yang sudah ada dan melebar setelah 999', function () {
    Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '1.00', '0'], [$this->a['revenue'], '0', '1.00']], 'approved', 'transaction', 'JU-2026-03-998');
    Fx::post($this->march, '2026-03-11', [[$this->a['cash'], '1.00', '0'], [$this->a['revenue'], '0', '1.00']], 'approved', 'transaction', 'JU-2026-03-999');

    $next = DB::transaction(fn () => app(JournalService::class)->nextJournalNumber('JU', '2026-03-12'));
    expect($next)->toBe('JU-2026-03-1000');
});

test('FIN-006/Q3 penomoran: per awalan, reset tahunan, bulan hanya teks, nomor lama J- tidak mengganggu', function () {
    $line = fn () => [[$this->a['cash'], '1.00', '0'], [$this->a['revenue'], '0', '1.00']];
    Fx::post($this->march, '2026-03-11', $line(), 'approved', 'transaction', 'J-2026-0003');
    $service = app(JournalService::class);

    $first = $service->create(Fx::payload($line()), $this->admin->id);
    $second = $service->create(Fx::payload($line(), '2026-03-20') + ['voucher_type' => 'BKM'], $this->admin->id);
    $third = $service->create(Fx::payload($line(), '2026-03-21'), $this->admin->id);
    expect($first->journal_no)->toBe('JU-2026-03-001')
        ->and($second->journal_no)->toBe('BKM-2026-03-001')
        ->and($third->journal_no)->toBe('JU-2026-03-002');

    // Bulan berikutnya: penghitung berlanjut (reset tahunan). Tahun berikutnya: mulai 001.
    expect(DB::transaction(fn () => $service->nextJournalNumber('JU', '2026-04-02')))->toBe('JU-2026-04-003')
        ->and(DB::transaction(fn () => $service->nextJournalNumber('JU', '2027-01-02')))->toBe('JU-2027-01-001');
});

test('FIN-007 banyak nominal kecil dan nominal besar tetap tepat di buku besar, laporan, dan pajak', function () {
    $a = $this->a;
    // 300 jurnal x Rp 0,10 = Rp 30,00 tepat (float akan bergeser bila dijumlah di PHP).
    for ($i = 0; $i < 300; $i++) {
        Fx::post($this->march, '2026-03-10', [[$a['cash'], '0.10', '0'], [$a['revenue'], '0', '0.10']]);
    }
    // Nominal besar (13 digit penting): 12.345.678.901,23.
    Fx::post($this->march, '2026-03-11', [[$a['bank'], '12345678901.23', '0'], [$a['capital'], '0', '12345678901.23']]);

    $ledger = app(LedgerService::class)->sections(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31'));
    $cash = $ledger->firstWhere('account.id', $a['cash']->id);
    expect($cash->closing)->toBe(30.0)->and($cash->total_debit)->toBe(30.0);

    $bs = app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 3));
    expect($bs['totalAssets'])->toBe('12345678931.23')
        ->and($bs['currentEarnings'])->toBe('30.00')
        ->and($bs['balanced'])->toBeTrue();

    expect(app(CashFlowService::class)->forMonth(2026, 3)['closing'])->toBe(12345678931.23);

    // PPN 11% atas 1.234.567.890,12: DPP = 1.112.223.324,43; PPN = 122.344.565,69 (BCMath, setengah ke atas).
    $split = app(TaxCalculationService::class)->splitInclusive('1234567890.12', '0.11');
    expect($split['dpp'])->toBe(1112223324.43)->and($split['tax'])->toBe(122344565.69)
        ->and(Money::add((string) $split['dpp'], (string) $split['tax']))->toBe('1234567890.12');
});

test('FIN-008 aset tidak boleh tetap berstatus dilepas bila jurnal pelepasannya ditolak', function () {
    $asset = Asset::create([
        'code' => 'AST-F8', 'name' => 'Server', 'asset_account_id' => $this->a['equipment']->id,
        'accumulated_depreciation_account_id' => $this->a['accum']->id, 'expense_account_id' => $this->a['depExpense']->id,
        'acquisition_cost' => 12000000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 36, 'salvage_value' => 0, 'is_active' => true,
    ]);
    $journal = app(AssetDisposalService::class)->dispose($asset, [
        'disposal_date' => '2026-03-15', 'proceeds' => 5000000,
        'cash_account_id' => $this->a['cash']->id, 'gain_loss_account_id' => $this->a['otherExpense']->id,
    ], $this->admin->id);

    $this->actingAs($this->admin)->post("/journals/{$journal->id}/reject", ['rejection_reason' => 'salah nilai'])->assertRedirect();

    expect($asset->fresh()->isDisposed())->toBeFalse()
        ->and($asset->fresh()->is_active)->toBeTrue()
        ->and($asset->fresh()->disposal_journal_id)->toBeNull();
});

test('FIN-008 menghapus draft jurnal pelepasan juga mencabut status dilepas', function () {
    $asset = Asset::create([
        'code' => 'AST-F8B', 'name' => 'Laptop', 'asset_account_id' => $this->a['equipment']->id,
        'accumulated_depreciation_account_id' => $this->a['accum']->id, 'expense_account_id' => $this->a['depExpense']->id,
        'acquisition_cost' => 12000000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 36, 'salvage_value' => 0, 'is_active' => true,
    ]);
    $journal = app(AssetDisposalService::class)->dispose($asset, [
        'disposal_date' => '2026-03-15', 'proceeds' => 5000000,
        'cash_account_id' => $this->a['cash']->id, 'gain_loss_account_id' => $this->a['otherExpense']->id,
    ], $this->admin->id);
    expect($asset->fresh()->isDisposed())->toBeTrue();

    $journal->lines()->delete();
    $journal->delete();

    expect($asset->fresh()->isDisposed())->toBeFalse()->and($asset->fresh()->is_active)->toBeTrue();
});

test('FIN-009 batas jurnal paket tidak memblokir tutup buku, penyusutan, dan reversal; jurnal pengguna tetap dibatasi', function () {
    $plan = Plan::create(['name' => 'Kecil', 'slug' => 'kecil', 'max_users' => 5, 'max_journals_per_month' => 2, 'price_monthly' => 0, 'is_active' => true]);
    $tenant = Tenant::create(['name' => 'Kecil Co', 'slug' => 'kecil-co', 'plan_id' => $plan->id, 'is_active' => true]);
    TenantContext::set($tenant->id);
    $a = Fx::chart();
    $period = Period::create(['year' => 2026, 'month' => 3, 'status' => 'open']);
    $service = app(JournalService::class);

    // Kuota 2 jurnal habis oleh jurnal transaksi pengguna.
    $first = $service->create(Fx::payload([[$a['cash'], '1000.00', '0'], [$a['revenue'], '0', '1000.00']]), $this->admin->id);
    $service->create(Fx::payload([[$a['opex'], '400.00', '0'], [$a['cash'], '0', '400.00']]), $this->admin->id);
    expect(fn () => $service->create(Fx::payload([[$a['opex'], '1.00', '0'], [$a['cash'], '0', '1.00']]), $this->admin->id))
        ->toThrow(ValidationException::class, 'Limit jurnal');

    // Proses sistem tetap jalan: penyusutan, reversal, tutup buku tahunan.
    $depreciation = $service->create(Fx::payload([[$a['depExpense'], '100.00', '0'], [$a['accum'], '0', '100.00']], '2026-03-31', 3, 'depreciation'), $this->admin->id);
    expect($depreciation->type)->toBe('depreciation');

    $first->update(['status' => 'approved']);
    expect($service->reverse($first->fresh('lines'), $this->admin->id)->reversed_journal_id)->toBe($first->id);

    Journal::query()->update(['status' => 'approved']);
    expect(app(ClosingService::class)->closeYear(2026, $this->admin->id))->not->toBeNull();

    // Pemakaian kuota hanya menghitung jurnal pengguna (2), bukan penyusutan/reversal/penutup.
    expect(app(PlanLimitService::class)->journalUsage($tenant)['current'])->toBe(2);
    TenantContext::forget();
});

test('FIN-010 menutup periode tidak boleh lolos bila total jurnal tidak cocok dengan barisnya', function () {
    $journal = Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']]);
    $journal->update(['total_debit' => '999.00']);

    $this->actingAs($this->admin)->post("/periods/{$this->march->id}/close");

    expect($this->march->fresh()->status)->not->toBe('closed');

    // Setelah total diperbaiki, rute yang sama menutup periode (gerbang lolos).
    $journal->update(['total_debit' => '100.00']);
    $this->actingAs($this->admin)->post("/periods/{$this->march->id}/close")->assertRedirect(route('periods.index'));
    expect($this->march->fresh()->status)->toBe('closed');
});

test('FIN-011 periode dibuka kembali berurutan dari yang terbaru dan bisa ditutup ulang', function () {
    $feb = Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']);
    $april = Period::create(['year' => 2026, 'month' => 4, 'status' => 'open']);
    $closing = app(ClosingService::class);
    foreach ([$feb, $this->march, $april] as $period) {
        $closing->closePeriod($period, $this->admin->id);
    }

    // Februari tidak bisa dibuka selama Maret & April masih ditutup.
    $this->actingAs($this->admin)->post("/periods/{$feb->id}/reopen", ['reason' => 'koreksi'])
        ->assertSessionHas('error', fn ($m) => str_contains($m, 'April 2026') && str_contains($m, 'Maret 2026'));
    expect($feb->fresh()->status)->toBe('closed');

    // Dari yang terbaru: April, Maret, lalu Februari.
    foreach ([$april, $this->march, $feb] as $period) {
        $this->actingAs($this->admin)->post("/periods/{$period->id}/reopen", ['reason' => 'koreksi'])->assertSessionHas('success');
        expect($period->fresh()->status)->toBe('open');
    }

    // Periode yang dibuka lagi bisa ditutup ulang (tidak lagi terhalang jurnal penutup bulanan lama).
    Fx::post($feb, '2026-02-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']], 'approved', 'closing');
    $this->actingAs($this->admin)->post("/periods/{$feb->id}/close-book")->assertSessionHasNoErrors();
    expect($feb->fresh()->status)->toBe('closed');
});

test('FIN-012 klik ganda / kirim ulang dengan token yang sama menyimpan satu jurnal saja', function () {
    $a = $this->a;
    $payload = Fx::payload([[$a['cash'], '100.00', '0'], [$a['revenue'], '0', '100.00']]) + ['submission_token' => 'token-uji-1'];

    // Dua kiriman form biasa: kedua diarahkan ke jurnal yang sama.
    $first = $this->actingAs($this->admin)->post('/journals', $payload);
    $journal = Journal::sole();
    $first->assertRedirect(route('journals.show', $journal));
    $this->actingAs($this->admin)->post('/journals', $payload)
        ->assertRedirect(route('journals.show', $journal))
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'kiriman ganda diabaikan'));

    // Kiriman AJAX (form modal) dengan token yang sama juga tidak membuat jurnal baru.
    $this->actingAs($this->admin)->postJson('/journals', $payload)
        ->assertOk()->assertJsonPath('redirect', route('journals.show', $journal));
    expect(Journal::count())->toBe(1);

    // Kiriman pertama yang gagal validasi melepas token: setelah diperbaiki, token yang sama bisa dipakai.
    $bad = Fx::payload([[$a['cash'], '100.00', '0'], [$a['revenue'], '0', '90.00']]) + ['submission_token' => 'token-uji-2'];
    $this->actingAs($this->admin)->post('/journals', $bad)->assertSessionHasErrors('lines');
    $good = Fx::payload([[$a['cash'], '90.00', '0'], [$a['revenue'], '0', '90.00']]) + ['submission_token' => 'token-uji-2'];
    $this->actingAs($this->admin)->post('/journals', $good)->assertSessionHasNoErrors();
    expect(Journal::count())->toBe(2);

    // Tanpa token (klien lama) perilaku tidak berubah.
    $this->actingAs($this->admin)->post('/journals', Fx::payload([[$a['cash'], '5.00', '0'], [$a['revenue'], '0', '5.00']]));
    expect(Journal::count())->toBe(3);

    // API: header Idempotency-Key.
    Sanctum::actingAs($this->admin);
    $api = Fx::payload([[$a['cash'], '7.00', '0'], [$a['revenue'], '0', '7.00']]);
    $created = $this->postJson('/api/v1/journals', $api, ['Idempotency-Key' => 'api-key-1'])->assertCreated();
    $this->postJson('/api/v1/journals', $api, ['Idempotency-Key' => 'api-key-1'])
        ->assertOk()->assertHeader('Idempotent-Replayed', 'true')->assertJsonPath('id', $created->json('id'));
    expect(Journal::count())->toBe(4);
});

test('FIN-012 klik ganda pada form invoice menyimpan satu invoice dan satu jurnal INV', function () {
    [$tenant, $admin] = TemplateFixtures::company('fin012-inv');
    TemplateFixtures::openPeriods($tenant, 2026, [8]);
    $acc = TemplateFixtures::accountIds($tenant);
    $data = [
        'invoice_date' => '2026-08-22', 'customer_name' => 'Pelanggan Uji', 'receivable_account_id' => $acc['113001'],
        'items' => [['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '900000', 'account_id' => $acc['400001']]],
        'submission_token' => 'invoice-token-1',
    ];

    $this->actingAs($admin)->post('/invoices', $data)->assertRedirect();
    $this->actingAs($admin)->post('/invoices', $data)
        ->assertSessionHas('success', fn ($m) => str_contains($m, 'kiriman ganda diabaikan'));

    TemplateFixtures::within($tenant, fn () => expect(Invoice::count())->toBe(1)
        ->and(Journal::where('voucher_type', 'INV')->count())->toBe(1));
});

test('FIN-013 BHP/USO tanpa tarif terdaftar tidak boleh memakai nilai cadangan diam-diam', function () {
    expect(fn () => app(TaxCalculationService::class)->calculate('bhp_uso', 1000000, Carbon::parse('2026-03-10'), 'keluaran', $this->a['revenue']->id, null))
        ->toThrow(ValidationException::class, 'belum terdaftar');

    // Dengan tarif terdaftar, perhitungan memakai tarif itu (bukan angka cadangan lama).
    TaxRate::create(['name' => 'BHP USO', 'rate' => 0.02, 'effective_from' => '2026-01-01', 'is_active' => true]);
    TaxRate::create(['name' => 'USO', 'rate' => 0.01, 'effective_from' => '2026-01-01', 'is_active' => true]);
    $r = app(TaxCalculationService::class)->bhpUso(1000000, Carbon::parse('2026-03-10'));
    expect($r['bhp'])->toBe(20000.0)->and($r['uso'])->toBe(10000.0);
});

test('FIN-014 super admin tanpa memilih perusahaan tidak boleh membuka laporan yang tercampur', function () {
    foreach (['x', 'y'] as $slug) {
        $tenant = Tenant::create(['name' => "T {$slug}", 'slug' => "fin14-{$slug}", 'is_active' => true]);
        TenantContext::set($tenant->id);
        $accounts = Fx::chart();
        $period = Period::create(['year' => 2026, 'month' => 3, 'status' => 'open']);
        Fx::post($period, '2026-03-10', [[$accounts['cash'], '1000.00', '0'], [$accounts['revenue'], '0', '1000.00']]);
        TenantContext::forget();
    }

    $superAdmin = User::factory()->superAdmin()->create();
    $response = $this->actingAs($superAdmin)->get('/ledger/trial-balance?year=2026&month=3');

    expect($response->status())->not->toBe(200);
    $response->assertRedirect(route('platform.tenants.index'));
    $this->actingAs($superAdmin)->get('/reports/balance-sheet?year=2026&month=3')->assertRedirect(route('platform.tenants.index'));
    $this->actingAs($superAdmin)->getJson('/journals')->assertStatus(409);

    // Setelah masuk ke satu perusahaan, hanya data perusahaan itu yang tampil.
    $tenantX = Tenant::where('slug', 'fin14-x')->first();
    $this->actingAs($superAdmin)->withSession(['tenant_context_id' => $tenantX->id])
        ->get('/ledger/trial-balance?year=2026&month=3')->assertOk();
});

test('FIN-015 akun Laba Rugi mulai nol tiap 1 Januari; laba tahun lalu yang belum ditutup tampil di Laba Ditahan', function () {
    $a = $this->a;
    // 2026: laba 600.000 (pendapatan 1.000.000 - gaji 400.000), tahun 2026 BELUM ditutup buku.
    Fx::post($this->march, '2026-03-10', [[$a['cash'], '1000000.00', '0'], [$a['revenue'], '0', '1000000.00']]);
    Fx::post($this->march, '2026-03-20', [[$a['opex'], '400000.00', '0'], [$a['cash'], '0', '400000.00']]);
    $january = Period::create(['year' => 2027, 'month' => 1, 'status' => 'open']);
    Fx::post($january, '2027-01-15', [[$a['cash'], '200000.00', '0'], [$a['revenue'], '0', '200000.00']]);

    $row = fn (array $tb, Account $acc) => $tb['rows']->firstWhere('id', $acc->id);

    // Neraca Saldo Januari 2027: pendapatan hanya 2027, gaji nol, laba 2026 di Laba Ditahan; tetap seimbang.
    $tb = app(TrialBalanceReport::class)->generate(2027, 1);
    expect($row($tb, $a['revenue'])->credit)->toBe(200000.0)
        ->and($row($tb, $a['opex'])->debit)->toBe(0)
        ->and($row($tb, $a['retained'])->credit)->toBe(600000.0)
        ->and($row($tb, $a['cash'])->debit)->toBe(800000.0)
        ->and($tb['totalDebit'])->toBe($tb['totalCredit'])
        ->and($tb['carryForward']->hasUnclosed())->toBeTrue()
        ->and($tb['carryForward']->unclosedProfit())->toBe('600000.00');

    // Buku Besar (halaman umum, laporan template, dan per akun) memakai saldo awal yang sama.
    $sections = app(LedgerService::class)->sections(Carbon::create(2027, 1, 1), Carbon::create(2027, 1, 31))->keyBy(fn ($s) => $s->account->id);
    expect($sections[$a['revenue']->id]->opening)->toBe(0.0)
        ->and($sections[$a['revenue']->id]->closing)->toBe(200000.0)
        ->and($sections[$a['retained']->id]->opening)->toBe(600000.0)
        ->and($sections->has($a['opex']->id))->toBeFalse();

    $gl = app(GeneralLedgerReport::class)->generate($a['revenue'], Carbon::create(2027, 1, 1), Carbon::create(2027, 1, 31));
    expect($gl['opening'])->toBe('0.00')->and($gl['closing'])->toBe('200000.00');

    $this->actingAs($this->admin)->get("/ledger/accounts/{$a['revenue']->id}?year=2027&month=1")
        ->assertOk()->assertViewHas('openingBalance', 0.0)->assertViewHas('closingBalance', 200000.0)
        ->assertSee('Tahun 2026 belum ditutup buku');
    $this->actingAs($this->admin)->get("/ledger/accounts/{$a['revenue']->id}?year=2027&month=1&scope=all")
        ->assertOk()->assertViewHas('closingBalance', 200000.0);
    $this->actingAs($this->admin)->get("/ledger/accounts/{$a['retained']->id}?year=2027&month=1&scope=all")
        ->assertOk()->assertViewHas('closingBalance', 600000.0);
    $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2027&month=1')->assertOk()->assertSee('Tahun 2026 belum ditutup buku');

    // Kertas kerja: kolom Laba Rugi hanya laba 2027.
    $this->actingAs($this->admin)->get('/reports/worksheet?year=2027&month=1')->assertOk()->assertViewHas('netProfit', 200000.0);

    // Tahun 2026 sebelum Januari tidak terpengaruh: pendapatan masih 1.000.000, tanpa peringatan.
    $tb2026 = app(TrialBalanceReport::class)->generate(2026, 3);
    expect($row($tb2026, $a['revenue'])->credit)->toBe(1000000.0)
        ->and($tb2026['carryForward']->hasUnclosed())->toBeFalse();

    // Setelah Tutup Buku Tahunan 2026 angkanya sama dan peringatan hilang (sisa nominal sudah nol).
    app(ClosingService::class)->closeYear(2026, $this->admin->id);
    $closed = app(TrialBalanceReport::class)->generate(2027, 1);
    expect($row($closed, $a['revenue'])->credit)->toBe(200000.0)
        ->and($row($closed, $a['retained'])->credit)->toBe(600000.0)
        ->and($closed['carryForward']->hasUnclosed())->toBeFalse();
    $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2027&month=1')->assertOk()->assertDontSee('belum ditutup buku');
});

test('FIN-015 COA tanpa akun Laba Ditahan: baris Laba Ditahan virtual menjaga Neraca Saldo seimbang', function () {
    $a = $this->a;
    $a['retained']->update(['is_retained_earnings' => false, 'is_active' => false]);
    Fx::post($this->march, '2026-03-10', [[$a['opex'], '250000.00', '0'], [$a['cash'], '0', '250000.00']]);
    Period::create(['year' => 2027, 'month' => 1, 'status' => 'open']);

    $tb = app(TrialBalanceReport::class)->generate(2027, 1);
    $virtual = $tb['rows']->firstWhere('id', null);

    expect($virtual->name)->toBe('Laba Ditahan (laba tahun lalu belum ditutup)')
        ->and($virtual->debit)->toBe(250000.0)
        ->and($tb['totalDebit'])->toBe($tb['totalCredit'])
        ->and($tb['carryForward']->unclosedProfit())->toBe('-250000.00');

    $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2027&month=1')->assertOk()->assertSee('Rugi tahun lalu');
    $this->actingAs($this->admin)->get('/reports/worksheet?year=2027&month=1')->assertOk()->assertViewHas('netProfit', 0.0);
});

test('FIN-016 jurnal yang ditolak tidak boleh mengisi approved_by', function () {
    $journal = Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']], 'draft');

    $this->actingAs($this->admin)->post("/journals/{$journal->id}/reject", ['rejection_reason' => 'tidak lengkap'])->assertRedirect();

    expect($journal->fresh()->approved_by)->toBeNull()
        ->and($journal->fresh()->approved_at)->toBeNull()
        ->and($journal->fresh()->status)->toBe('rejected');

    // Penolak tetap tercatat di log aktivitas.
    $log = Activity::where('subject_id', $journal->id)->where('description', 'like', 'Menolak jurnal%')->latest('id')->first();
    expect($log->causer_id)->toBe($this->admin->id)->and($log->properties['alasan'])->toBe('tidak lengkap');
});

test('FIN-017 status reversed tidak dipakai: jurnal dibalik tetap approved dan berlabel Dibalik', function () {
    $journal = Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']]);
    $reversal = app(JournalService::class)->reverse($journal->fresh('lines'), $this->admin->id);
    $reversal->update(['status' => 'approved']);

    expect($journal->fresh()->status)->toBe('approved');
    $this->actingAs($this->admin)->get('/journals')->assertOk()
        ->assertSee('Dibalik')
        ->assertDontSee('<option value="reversed"', false);
});

test('FIN-018 API: parameter periode tidak valid tidak boleh menghasilkan error 500', function () {
    Sanctum::actingAs($this->admin);

    expect($this->getJson('/api/v1/journals?period=abc')->status())->toBeLessThan(500)
        ->and($this->getJson('/api/v1/journals?period=2026')->status())->toBeLessThan(500);
    $this->getJson('/api/v1/journals?period=2026-03')->assertOk();
    $this->actingAs($this->admin)->get('/journals?period=abc')->assertOk();
});

test('FIN-018b kalkulator pajak menolak akun milik perusahaan lain', function () {
    $other = Tenant::create(['name' => 'Lain', 'slug' => 'fin18-lain', 'is_active' => true]);
    TenantContext::set($other->id);
    $foreign = Fx::chart();
    TenantContext::forget();

    $tenant = Tenant::create(['name' => 'Saya', 'slug' => 'fin18-saya', 'is_active' => true]);
    $user = User::factory()->forTenant($tenant->id)->admin()->create();
    TenantContext::set($tenant->id);
    $mine = Fx::chart();
    TaxRate::create(['name' => 'PPN', 'rate' => 0.11, 'effective_from' => '2022-04-01', 'is_active' => true]);
    TenantContext::forget();

    $response = $this->actingAs($user)->postJson('/journals/calculate', [
        'mode' => 'ppn_exclusive', 'amount' => 100000, 'direction' => 'masukan',
        'main_account_id' => $foreign['opex']->id, 'payment_account_id' => $mine['cash']->id,
    ]);

    expect($response->status())->toBe(422)
        ->and($response->json('errors.main_account_id.0'))->toBe('Akun tidak ditemukan di perusahaan ini.');
});

test('FIN-019 (sesuai desain template) arus kas per Kode Arus Kas bersifat neto dan tetap cocok dengan kas Neraca', function () {
    $code = Fx::cashFlowCode('OPR-004', 'operasi');
    // Satu kode dengan kas masuk 500 dan kas keluar 200 dalam sebulan tampil neto 300, seperti SUMIFS template.
    Fx::post($this->march, '2026-03-05', [[$this->a['cash'], '500.00', '0'], [$this->a['revenue'], '0', '500.00']]);
    Fx::post($this->march, '2026-03-06', [[$this->a['opex'], '200.00', '0'], [$this->a['cash'], '0', '200.00']]);
    JournalLine::where('account_id', $this->a['cash']->id)->update(['cash_flow_code_id' => $code->id]);

    $r = app(CashFlowReport::class)->generate(PeriodFilter::monthly(2026, 3));
    expect(collect($r['sections']['operasi']['rows'])->firstWhere('code', 'OPR-004')['amount'])->toBe('300.00')
        ->and($r['reconciled'])->toBeTrue();
});

test('FIN-020 prive dikenali dari penanda akun kontra, bukan nama', function () {
    // Nama tidak mengandung "prive/penarikan/pengambilan", tetapi akun ekuitas kontra (saldo normal Debit).
    $drawing = Account::create(['code' => '3-30900', 'name' => 'Ambil Pribadi Pemilik', 'category' => 'ekuitas', 'normal_balance' => 'D', 'is_contra' => true, 'is_active' => true]);
    Fx::post($this->march, '2026-03-05', [[$this->a['cash'], '1000.00', '0'], [$this->a['capital'], '0', '1000.00']]);
    Fx::post($this->march, '2026-03-06', [[$drawing, '150.00', '0'], [$this->a['cash'], '0', '150.00']]);

    $equity = app(EquityChangeService::class)->compute(2026, 3);
    expect($equity['drawings'])->toBe(150.0)->and($equity['otherAdditions'])->toBe(1000.0);

    $bs = app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 3));
    expect(collect($bs['equity']['rows'])->firstWhere('code', '3-30900')['amount'])->toBe('-150.00')
        ->and($bs['balanced'])->toBeTrue();
});

test('FIN-021 jurnal draft pada periode tertutup tidak boleh di-approve', function () {
    $journal = Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']], 'draft');
    $this->march->update(['status' => 'closed']);

    $this->actingAs($this->admin)->post("/journals/{$journal->id}/approve");

    expect($journal->fresh()->status)->toBe('draft');

    // Tolak dan hapus draft di periode tertutup juga ditolak; jurnal tetap utuh.
    $this->actingAs($this->admin)->post("/journals/{$journal->id}/reject", ['rejection_reason' => 'x']);
    $this->actingAs($this->admin)->delete("/journals/{$journal->id}");
    expect($journal->fresh()->status)->toBe('draft')->and($journal->fresh()->lines()->count())->toBe(2);

    // Bulk approve melewati jurnal di periode tertutup.
    $this->actingAs($this->admin)->post('/journals/bulk-approve', ['ids' => [$journal->id]])->assertSessionHas('success', fn ($m) => str_contains($m, '1 dilewati'));
    expect($journal->fresh()->status)->toBe('draft');

    // Setelah periode dibuka, approve berjalan dalam transaksi dan mencatat penyetuju.
    $this->march->update(['status' => 'open']);
    $this->actingAs($this->admin)->post("/journals/{$journal->id}/approve")->assertSessionHas('success');
    expect($journal->fresh()->status)->toBe('approved')->and($journal->fresh()->approved_by)->toBe($this->admin->id);
});

test('FIN-021b approve menolak jurnal yang total headernya tidak cocok dengan barisnya', function () {
    $journal = Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']], 'draft');
    $journal->update(['total_debit' => '999.00', 'total_credit' => '999.00']);

    $this->actingAs($this->admin)->post("/journals/{$journal->id}/approve")->assertSessionHas('error', fn ($m) => str_contains($m, 'tidak balance'));
    expect($journal->fresh()->status)->toBe('draft');
});

test('FIN-022 Neraca API memakai layanan yang sama dengan halaman Neraca', function () {
    Fx::post($this->march, '2026-03-05', [[$this->a['cash'], '1000.00', '0'], [$this->a['capital'], '0', '1000.00']]);
    Fx::post($this->march, '2026-03-06', [[$this->a['cash'], '250.00', '0'], [$this->a['revenue'], '0', '250.00']]);
    Sanctum::actingAs($this->admin);

    $api = $this->getJson('/api/v1/reports/balance-sheet?year=2026&month=3')->assertOk();
    $web = app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 3));

    expect($api->json('total_assets'))->toEqual((float) $web['totalAssets'])
        ->and($api->json('total_equity'))->toEqual((float) $web['totalEquity'])
        ->and($api->json('balanced'))->toBeTrue()
        ->and(collect($api->json('equity'))->firstWhere('name', 'Laba Periode Berjalan')['balance'])->toEqual(250);
});

test('FIN-023 penyusutan 10.000.000 selama 3 bulan tepat 10.000.000, tidak ada bulan ke-4', function () {
    $periods = [Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']), Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']), $this->march];
    $asset = Asset::create([
        'code' => 'AST-F23', 'name' => 'Mesin', 'asset_account_id' => $this->a['equipment']->id,
        'accumulated_depreciation_account_id' => $this->a['accum']->id, 'expense_account_id' => $this->a['depExpense']->id,
        'acquisition_cost' => 10000000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 3, 'salvage_value' => 0, 'is_active' => true,
    ]);

    foreach ($periods as $period) {
        ($this->approve)(app(DepreciationService::class)->createMonthlyJournal($asset, $period, $this->admin->id));
    }

    expect($asset->accumulatedDepreciation())->toEqualWithDelta(10000000.0, 0.0001);

    // Bulan ke-4 ditolak karena sudah disusutkan penuh (bukan jurnal Rp 0,01).
    $april = Period::create(['year' => 2026, 'month' => 4, 'status' => 'open']);
    expect(fn () => app(DepreciationService::class)->createMonthlyJournal($asset, $april, $this->admin->id))
        ->toThrow(ValidationException::class);
});

test('FIN-002 form menyimpan persen sebagai pecahan, edit dan tampilan kembali ke persen, migrasi hanya menormalkan nilai > 1', function () {
    $this->actingAs($this->admin)->post('/tax-rates', ['name' => 'PPN', 'rate' => '11', 'effective_from' => '2026-01-01', 'is_active' => 1]);
    $ppn = TaxRate::where('name', 'PPN')->first();

    expect((string) $ppn->rate)->toBe('0.110000')->and($ppn->rate_percent)->toBe('11');
    $this->actingAs($this->admin)->get("/tax-rates/{$ppn->id}/edit")->assertOk()->assertSee('value="11"', false);
    $this->actingAs($this->admin)->get('/tax-rates')->assertOk()->assertSee('11%');

    // Tarif 0,5% dari form menjadi 0.005 dan dihitung 0,5% (USO 10.000.000 = 50.000).
    $this->actingAs($this->admin)->post('/tax-rates', ['name' => 'USO', 'rate' => '0.5', 'effective_from' => '2026-01-01', 'is_active' => 1]);
    $this->actingAs($this->admin)->post('/tax-rates', ['name' => 'BHP USO', 'rate' => '1.75', 'effective_from' => '2026-01-01', 'is_active' => 1]);
    $r = app(TaxCalculationService::class)->bhpUso(10000000, Carbon::parse('2026-06-01'));
    expect($r['uso'])->toBe(50000.0)->and($r['bhp'])->toBe(175000.0);

    // Lebih dari 4 desimal pada persen ditolak.
    $this->actingAs($this->admin)->post('/tax-rates', ['name' => 'X', 'rate' => '1.23456', 'effective_from' => '2026-01-01'])->assertSessionHasErrors('rate');

    // Migrasi data: 11 -> 0.11, 0.0175 tetap, 0.5 (ambigu) tetap.
    TaxRate::query()->delete();
    foreach ([['A', '11'], ['B', '0.0175'], ['C', '0.5'], ['D', '100']] as [$name, $rate]) {
        TaxRate::create(['name' => $name, 'rate' => $rate, 'effective_from' => '2026-01-01', 'is_active' => true]);
    }
    (require database_path('migrations/2026_11_25_000001_normalize_tax_rate_unit_to_fraction.php'))->up();

    expect(TaxRate::orderBy('name')->get()->map(fn ($t) => (string) $t->rate)->all())
        ->toBe(['0.110000', '0.017500', '0.500000', '1.000000']);
});

test('FIN-013 kalkulator pajak memakai akun bertanda peran pajak, bukan kode akun tetap', function () {
    TaxRate::create(['name' => 'PPN', 'rate' => 0.11, 'effective_from' => '2022-04-01', 'is_active' => true]);
    $a = $this->a;

    // Perusahaan dengan COA sendiri: PPN Masukan berkode lain, cukup ditandai perannya lewat form akun.
    $custom = Account::create(['code' => '1-19999', 'name' => 'PPN Masukan (COA sendiri)', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->actingAs($this->admin)->put("/accounts/{$custom->id}", [
        'code' => '1-19999', 'name' => 'PPN Masukan (COA sendiri)', 'category' => 'aset_lancar', 'normal_balance' => 'D',
        'is_active' => '1', 'tax_role' => 'ppn_in',
    ])->assertSessionHasNoErrors();

    expect($custom->fresh()->tax_role)->toBe('ppn_in')
        ->and($a['ppnIn']->fresh()->tax_role)->toBeNull(); // satu akun per peran

    $result = app(TaxCalculationService::class)->calculate('ppn_inclusive', 1110000, Carbon::parse('2026-03-10'), 'masukan', $a['opex']->id, $a['cash']->id);
    expect(collect($result['lines'])->pluck('account_id')->all())->toContain($custom->id)
        ->and(collect($result['lines'])->pluck('account_id')->all())->not->toContain($a['ppnIn']->id);

    // Peran harus cocok kategori: PPN Keluaran tidak boleh di akun aset.
    $this->actingAs($this->admin)->put("/accounts/{$custom->id}", [
        'code' => '1-19999', 'name' => 'PPN Masukan (COA sendiri)', 'category' => 'aset_lancar', 'normal_balance' => 'D',
        'is_active' => '1', 'tax_role' => 'ppn_out',
    ])->assertSessionHasErrors('tax_role');

    // Edit tanpa field peran (mis. ganti nama lewat jalur lain) tidak menghapus perannya.
    $this->actingAs($this->admin)->put("/accounts/{$custom->id}", [
        'code' => '1-19999', 'name' => 'PPN Masukan Baru', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => '1',
    ])->assertSessionHasNoErrors();
    expect($custom->fresh()->tax_role)->toBe('ppn_in');

    // Tanpa akun ber-peran: pesan jelas, bukan memakai kode lama diam-diam.
    Account::where('tax_role', 'ppn_out')->update(['tax_role' => null]);
    expect(fn () => app(TaxCalculationService::class)->calculate('ppn_inclusive', 1110000, Carbon::parse('2026-03-10'), 'keluaran', $a['revenue']->id, $a['cash']->id))
        ->toThrow(ValidationException::class, 'peran pajak "PPN Keluaran"');
});
