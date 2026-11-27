<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

/**
 * Regression test: dua buku terputus (buku historis archived + buku berjalan)
 * tidak boleh dijumlahkan kumulatif pada saldo berjalan (neraca, neraca saldo,
 * kertas kerja). Buku archived dikecualikan via Journal::applyBookBoundary().
 */
beforeEach(function () {
    $this->user = User::factory()->create();

    // Buku historis 2023 (archived) — jurnalnya TIDAK boleh masuk saldo berjalan
    $this->oldPeriod = Period::create(['year' => 2023, 'month' => 7, 'status' => 'archived']);

    // Buku berjalan 2025 (closed) — sumber saldo berjalan
    $this->newPeriod = Period::create(['year' => 2025, 'month' => 10, 'status' => 'closed']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->expense = Account::create(['code' => '5010', 'name' => 'Biaya Upstream', 'category' => 'biaya_produksi', 'normal_balance' => 'D', 'is_active' => true]);
    $this->equity = Account::create(['code' => '3010', 'name' => 'Modal', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);
});

function createBoundaryJournal($period, $lines, $date, $type = 'transaction', $status = 'approved')
{
    $journal = Journal::create([
        'journal_no' => 'J-'.$period->year.'-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => $date,
        'type' => $type,
        'status' => $status,
        'description' => 'Test boundary',
        'total_debit' => collect($lines)->sum('debit'),
        'total_credit' => collect($lines)->sum('credit'),
        'created_by' => 1,
    ]);
    foreach ($lines as $i => $line) {
        $journal->lines()->create([
            'account_id' => $line['account_id'],
            'debit' => $line['debit'],
            'credit' => $line['credit'],
            'line_order' => $i + 1,
        ]);
    }

    return $journal;
}

test('balance sheet excludes archived book journals', function () {
    // Buku 2023: kas 5.000.000 (archived — harus dikecualikan)
    createBoundaryJournal($this->oldPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 5000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 5000000],
    ], '2023-07-15');

    // Buku 2025: kas 2.000.000
    createBoundaryJournal($this->newPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ], '2025-10-15');

    $response = $this->actingAs($this->user)->get('/reports/balance-sheet?year=2025&month=10');

    $response->assertOk();
    $response->assertSee('Rp 2.000.000');   // kas buku berjalan
    $response->assertDontSee('7.000.000,00'); // 5jt + 2jt = double-count
    $response->assertDontSee('5.000.000,00'); // saldo buku archived tidak muncul
});

test('balance sheet identity holds: assets = liabilities + equity + retained earnings', function () {
    createBoundaryJournal($this->oldPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 5000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 5000000],
    ], '2023-07-15');

    // Buku 2025 (semua jurnal seimbang D=K):
    // kas 2jt / modal 2jt; kas 2jt / pendapatan 2jt; beban 500rb / kas 500rb
    createBoundaryJournal($this->newPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 2000000],
    ], '2025-10-01');
    createBoundaryJournal($this->newPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ], '2025-10-15');
    createBoundaryJournal($this->newPeriod, [
        ['account_id' => $this->expense->id, 'debit' => 500000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 500000],
    ], '2025-10-20');

    $response = $this->actingAs($this->user)->get('/reports/balance-sheet?year=2025&month=10');

    $response->assertOk();
    // Aktiva kas = 2jt + 2jt - 500rb = 3.5jt
    $response->assertSee('Rp 3.500.000');
    // Ekuitas modal 2jt + LR net (2jt - 500rb = 1.5jt) = 3.5jt → identitas hold
    $response->assertSee('Rp 1.500.000');
    // Total pasiva tidak boleh 8.5jt (double-count buku 2023: +5jt)
    $response->assertDontSee('8.500.000,00');
});

test('trial balance excludes archived book and does not crash', function () {
    createBoundaryJournal($this->oldPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 5000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 5000000],
    ], '2023-07-15');

    createBoundaryJournal($this->newPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 2000000],
    ], '2025-10-15');

    $response = $this->actingAs($this->user)->get('/ledger/trial-balance?year=2025&month=10');

    $response->assertOk();
    $response->assertSee('2.000.000,00');
    $response->assertDontSee('7.000.000,00');
});

test('worksheet adjustment column is not double counted', function () {
    // Neraca saldo: kas 2jt / pendapatan 2jt (transaction)
    createBoundaryJournal($this->newPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ], '2025-10-10');

    // Adjustment periode berjalan: beban 500rb / hutang 500rb
    $hutang = Account::create(['code' => '2010', 'name' => 'Hutang Usaha', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    createBoundaryJournal($this->newPeriod, [
        ['account_id' => $this->expense->id, 'debit' => 500000, 'credit' => 0],
        ['account_id' => $hutang->id, 'debit' => 0, 'credit' => 500000],
    ], '2025-10-25', 'adjustment');

    $response = $this->actingAs($this->user)->get('/reports/worksheet?year=2025&month=10');

    $response->assertOk();
    // TB kas tetap 2jt (adjustment tidak menyentuh kas)
    $response->assertSee('2.000.000,00');
    // Kolom adjustment menampilkan 500rb sekali saja (bukan dobel di final)
    // Saldo disesuaikan hutang = 500rb (TB 0 + adj 500rb), bukan 1jt
    $response->assertDontSee('1.000.000,00');
});

test('archived book still viewable when explicitly requested', function () {
    createBoundaryJournal($this->oldPeriod, [
        ['account_id' => $this->cash->id, 'debit' => 5000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 5000000],
    ], '2023-07-15');

    // Meminta periode archived itu sendiri → jurnalnya tetap tampil (bukan boundary target)
    $response = $this->actingAs($this->user)->get('/reports/balance-sheet?year=2023&month=7');

    $response->assertOk();
    $response->assertSee('Rp 5.000.000');
});
