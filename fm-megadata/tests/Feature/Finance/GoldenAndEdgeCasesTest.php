<?php

/**
 * Golden test dengan database (alur jurnal, pajak, tutup buku, penyusutan, saldo awal) dan edge case.
 * Setiap angka dihitung manual di komentar. Aturan pajak hanya contoh hitungan; verifikasi ke konsultan pajak.
 */

use App\Models\Asset;
use App\Models\Journal;
use App\Models\Period;
use App\Models\TaxRate;
use App\Models\User;
use App\Services\ClosingService;
use App\Services\DepreciationService;
use App\Services\IncomeStatementService;
use App\Services\JournalService;
use App\Services\OpeningBalanceService;
use App\Services\TaxCalculationService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Finance\FinanceFixtures as Fx;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->a = Fx::chart();
    $this->march = Period::create(['year' => 2026, 'month' => 3, 'status' => 'open']);
    $this->approve = fn (Journal $j) => tap($j)->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);
});

// ---------- GOLDEN ----------

test('golden: penjualan jasa Rp 1.110.000 inklusif PPN 11% menjadi jurnal Kas 1.110.000 / Pendapatan 1.000.000 / PPN Keluaran 110.000', function () {
    TaxRate::create(['name' => 'PPN', 'rate' => 0.11, 'effective_from' => '2022-04-01', 'is_active' => true]);

    // 1.110.000 / 1,11 = 1.000.000 (DPP) ; PPN = 110.000
    $result = app(TaxCalculationService::class)->calculate('ppn_inclusive', 1110000, Carbon::parse('2026-03-10'), 'keluaran', $this->a['revenue']->id, $this->a['cash']->id);
    $journal = app(JournalService::class)->create([
        'transaction_date' => '2026-03-10', 'type' => 'transaction', 'description' => 'Golden PPN', 'year' => 2026, 'month' => 3,
        // Kalkulator pajak tidak memilih Kode Arus Kas; pengguna mengisinya di baris kas.
        'lines' => array_map(fn ($l) => $l + ['cash_flow_code_id' => (int) $l['account_id'] === $this->a['cash']->id ? Fx::cashFlowCode()->id : null], $result['lines']),
    ], $this->admin->id);

    $byAccount = $journal->lines->mapWithKeys(fn ($l) => [$l->account_id => [(string) $l->debit, (string) $l->credit]]);

    expect($byAccount[$this->a['cash']->id])->toBe(['1110000.00', '0.00'])
        ->and($byAccount[$this->a['revenue']->id])->toBe(['0.00', '1000000.00'])
        ->and($byAccount[$this->a['ppnOut']->id])->toBe(['0.00', '110000.00'])
        ->and($journal->isBalanced())->toBeTrue();
});

test('golden: BHP 1,75% + USO 0,5% dari pendapatan Rp 10.000.000 = 175.000 + 50.000 = 225.000', function () {
    TaxRate::create(['name' => 'BHP USO', 'rate' => 0.0175, 'effective_from' => '2023-01-01', 'is_active' => true]);
    TaxRate::create(['name' => 'USO', 'rate' => 0.005, 'effective_from' => '2023-01-01', 'is_active' => true]);

    $r = app(TaxCalculationService::class)->bhpUso(10000000, Carbon::parse('2026-03-31'));

    expect($r['bhp'])->toBe(175000.0)->and($r['uso'])->toBe(50000.0)->and($r['total'])->toBe(225000.0);
});

test('golden: Laba Rugi dan jurnal penutup (pendapatan 10jt, HPP 4jt, beban 3jt, bunga 200rb => laba 3,2jt)', function () {
    $a = $this->a;
    // Pendapatan 10.000.000 ; HPP 4.000.000 ; Beban gaji 3.000.000 ; Pendapatan bunga 200.000
    Fx::post($this->march, '2026-03-05', [[$a['cash'], '10000000.00', '0'], [$a['revenue'], '0', '10000000.00']]);
    Fx::post($this->march, '2026-03-06', [[$a['cogs'], '4000000.00', '0'], [$a['cash'], '0', '4000000.00']]);
    Fx::post($this->march, '2026-03-07', [[$a['opex'], '3000000.00', '0'], [$a['cash'], '0', '3000000.00']]);
    Fx::post($this->march, '2026-03-08', [[$a['bank'], '200000.00', '0'], [$a['otherIncome'], '0', '200000.00']]);

    // Laba kotor 6.000.000 ; laba operasional 3.000.000 ; laba bersih 3.200.000
    $t = app(IncomeStatementService::class)->ytdTotals(2026, 3);
    expect($t)->toBe(['revenue' => 10000000.0, 'cogs' => 4000000.0, 'opex' => 3000000.0, 'otherIncome' => 200000.0, 'otherExpense' => 0.0]);

    // Keputusan Q2: tutup bulan hanya mengunci; jurnal penutup dibuat oleh Tutup Buku Tahun.
    expect(app(ClosingService::class)->closePeriod($this->march, $this->admin->id))->toBeNull();
    $closing = app(ClosingService::class)->closeYear(2026, $this->admin->id);
    $lines = $closing->lines->mapWithKeys(fn ($l) => [$l->account_id => [(string) $l->debit, (string) $l->credit]]);

    // Pendapatan & pendapatan lain di-debit; HPP & beban di-kredit; Laba Ditahan di-kredit 3.200.000
    expect($closing->type)->toBe('closing')
        ->and($lines[$a['revenue']->id])->toBe(['10000000.00', '0.00'])
        ->and($lines[$a['otherIncome']->id])->toBe(['200000.00', '0.00'])
        ->and($lines[$a['cogs']->id])->toBe(['0.00', '4000000.00'])
        ->and($lines[$a['opex']->id])->toBe(['0.00', '3000000.00'])
        ->and($lines[$a['retained']->id])->toBe(['0.00', '3200000.00'])
        ->and($this->march->fresh()->status)->toBe('closed');

    // Laba Rugi tetap 3,2 juta setelah ditutup (jurnal penutup dikecualikan)
    expect(app(IncomeStatementService::class)->ytdTotals(2026, 3)['revenue'])->toBe(10000000.0);
});

test('golden: penyusutan (12.000.000 - 1.200.000)/36 = 300.000; 2 bulan = 600.000; nilai buku 11.400.000', function () {
    $feb = Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']);
    $asset = Asset::create([
        'code' => 'AST-G1', 'name' => 'Laptop', 'asset_account_id' => $this->a['equipment']->id,
        'accumulated_depreciation_account_id' => $this->a['accum']->id, 'expense_account_id' => $this->a['depExpense']->id,
        'acquisition_cost' => 12000000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 36,
        'salvage_value' => 1200000, 'is_active' => true,
    ]);

    foreach ([$feb, $this->march] as $period) {
        ($this->approve)(app(DepreciationService::class)->createMonthlyJournal($asset, $period, $this->admin->id));
    }

    expect($asset->accumulatedDepreciation())->toEqualWithDelta(600000.0, 0.001)
        ->and($asset->bookValue())->toEqualWithDelta(11400000.0, 0.001);
});

test('golden: saldo awal Kas 5jt (D) dan Hutang 2jt (K) => Laba Ditahan penyeimbang 3jt, Neraca Saldo seimbang', function () {
    $jan = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $this->a['cash']->update(['opening_balance' => '5000000.00']);
    $this->a['payable']->update(['opening_balance' => '2000000.00']);

    $journal = app(OpeningBalanceService::class)->sync($this->admin->id);

    expect($journal->type)->toBe('opening')->and($journal->status)->toBe('approved')
        ->and((string) $journal->total_debit)->toBe('5000000.00')
        ->and((string) $journal->total_credit)->toBe('5000000.00')
        ->and((string) $this->a['retained']->fresh()->opening_balance)->toBe('3000000.00');

    $tb = $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=1')->assertOk();
    expect($tb->viewData('totalDebit'))->toEqualWithDelta(5000000.0, 0.005)
        ->and($tb->viewData('totalCredit'))->toEqualWithDelta(5000000.0, 0.005);
});

test('golden: reversal meniadakan jurnal asli setelah di-approve', function () {
    $a = $this->a;
    $original = Fx::post($this->march, '2026-03-10', [[$a['opex'], '500000.00', '0'], [$a['cash'], '0', '500000.00']]);

    $reversal = app(JournalService::class)->reverse($original, $this->admin->id, 'salah akun');
    expect($reversal->status)->toBe('draft')->and($reversal->reversed_journal_id)->toBe($original->id);

    ($this->approve)($reversal);

    $tb = $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=3')->assertOk();
    $rows = $tb->viewData('rows')->keyBy('code');
    expect($rows['6-60100']->debit + $rows['6-60100']->credit)->toEqualWithDelta(0.0, 0.005)
        ->and($rows['1-10100']->debit + $rows['1-10100']->credit)->toEqualWithDelta(0.0, 0.005);
});

// ---------- EDGE CASES ----------

test('edge: periode tertutup menolak jurnal baru', function () {
    $this->march->update(['status' => 'closed']);

    expect(fn () => app(JournalService::class)->create(Fx::payload([[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']]), $this->admin->id))
        ->toThrow(ValidationException::class);
});

test('edge: tanggal di luar bulan periode ditolak', function () {
    expect(fn () => app(JournalService::class)->create(Fx::payload([[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']], '2026-04-01'), $this->admin->id))
        ->toThrow(ValidationException::class);
});

test('edge: 31 Desember 23:59 masuk tahun itu, 1 Januari masuk tahun berikutnya', function () {
    $dec = Period::create(['year' => 2026, 'month' => 12, 'status' => 'open']);
    $jan = Period::create(['year' => 2027, 'month' => 1, 'status' => 'open']);
    $a = $this->a;
    Fx::post($dec, '2026-12-31', [[$a['cash'], '500.00', '0'], [$a['revenue'], '0', '500.00']]);
    Fx::post($jan, '2027-01-01', [[$a['cash'], '300.00', '0'], [$a['revenue'], '0', '300.00']]);

    expect(app(IncomeStatementService::class)->ytdTotals(2026, 12)['revenue'])->toBe(500.0)
        ->and(app(IncomeStatementService::class)->ytdTotals(2027, 1)['revenue'])->toBe(300.0);

    // Kas Januari 2027 membawa saldo Desember: 500 + 300
    $bs = $this->actingAs($this->admin)->get('/reports/balance-sheet?year=2027&month=1')->assertOk();
    expect($bs->viewData('totalAssets'))->toEqualWithDelta(800.0, 0.005);
});

test('edge: pembulatan tiga baris @33,33 tersimpan tepat 99,99', function () {
    $a = $this->a;
    $journal = app(JournalService::class)->create(Fx::payload([
        [$a['cash'], '33.33', '0'], [$a['bank'], '33.33', '0'], [$a['receivable'], '33.33', '0'], [$a['revenue'], '0', '99.99'],
    ]), $this->admin->id);

    expect((string) $journal->fresh()->total_debit)->toBe('99.99')->and((string) $journal->fresh()->total_credit)->toBe('99.99');
});

test('edge: buku historis (periode archived) tidak ikut saldo berjalan', function () {
    $old = Period::create(['year' => 2025, 'month' => 12, 'status' => 'archived']);
    Fx::post($old, '2025-12-15', [[$this->a['cash'], '100.00', '0'], [$this->a['capital'], '0', '100.00']]);
    Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '1000.00', '0'], [$this->a['revenue'], '0', '1000.00']]);

    $tb = $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=3')->assertOk();

    expect($tb->viewData('totalDebit'))->toEqualWithDelta(1000.0, 0.005);
});

test('edge: jurnal approved tidak bisa dihapus', function () {
    $journal = Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']]);

    $this->actingAs($this->admin)->delete("/journals/{$journal->id}")->assertForbidden();

    expect(Journal::find($journal->id))->not->toBeNull();
});

test('edge: mengedit jurnal approved menyimpan log sebelum & sesudah (keputusan CTL-02)', function () {
    $a = $this->a;
    $journal = Fx::post($this->march, '2026-03-10', [[$a['cash'], '100.00', '0'], [$a['revenue'], '0', '100.00']]);

    $this->actingAs($this->admin)->put("/journals/{$journal->id}", Fx::payload([[$a['cash'], '150.00', '0'], [$a['revenue'], '0', '150.00']]))->assertRedirect();

    $log = Activity::where('description', 'like', 'Mengubah jurnal terkonfirmasi%')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->properties->has('sebelum'))->toBeTrue()
        ->and($log->properties->has('sesudah'))->toBeTrue();
});

test('edge: pembuat boleh menyetujui jurnalnya sendiri (CTL-01, risiko diterima pemilik)', function () {
    $journal = Fx::post($this->march, '2026-03-10', [[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']], 'draft', 'transaction', null, $this->admin->id);

    $this->actingAs($this->admin)->post("/journals/{$journal->id}/approve")->assertRedirect();

    expect($journal->fresh()->status)->toBe('approved');
});

test('edge: hak akses - owner tidak bisa menulis jurnal; admin tidak bisa membuka platform', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->post('/journals', Fx::payload([[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']]))->assertForbidden();
    $this->actingAs($this->admin)->get('/platform/tenants')->assertForbidden();
    expect(Journal::count())->toBe(0);
});

test('edge: akun tidak aktif ditolak pada jurnal baru', function () {
    $this->a['cash']->update(['is_active' => false]);

    expect(fn () => app(JournalService::class)->create(Fx::payload([[$this->a['cash'], '100.00', '0'], [$this->a['revenue'], '0', '100.00']]), $this->admin->id))
        ->toThrow(ValidationException::class);
});
