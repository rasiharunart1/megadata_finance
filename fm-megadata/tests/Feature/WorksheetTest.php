<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->expense = Account::create(['code' => '5010', 'name' => 'Biaya Upstream', 'category' => 'biaya_produksi', 'normal_balance' => 'D', 'is_active' => true]);
});

function createWorksheetJournal($period, $lines, $type = 'transaction', $status = 'approved')
{
    $journal = Journal::create([
        'journal_no' => 'J-2026-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => $type,
        'status' => $status,
        'description' => 'Test',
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

test('worksheet shows opening, mutation and ending balance columns', function () {
    // Transaksi biasa: kas 2jt, pendapatan 2jt
    createWorksheetJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ]);

    // Adjustment: biaya 500rb belum dibayar (beban + hutang)
    $payable = Account::create(['code' => '2010', 'name' => 'Hutang Usaha', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    createWorksheetJournal($this->period, [
        ['account_id' => $this->expense->id, 'debit' => 500000, 'credit' => 0],
        ['account_id' => $payable->id, 'debit' => 0, 'credit' => 500000],
    ], 'adjustment');

    $response = $this->actingAs($this->user)->get('/reports/worksheet?year=2026&month=1');

    $response->assertOk();
    $response->assertSee('Kertas Kerja');
    $response->assertSee('Saldo Awal');
    $response->assertSee('Mutasi');
    $response->assertSee('Saldo Akhir');
    $response->assertDontSee('Saldo Disesuaikan');
    $response->assertSee('2.000.000,00'); // mutasi kas
    $response->assertSee('500.000,00');   // mutasi biaya
});

test('worksheet carries prior balance into opening and keeps period movement separate', function () {
    $december = Period::create(['year' => 2025, 'month' => 12, 'status' => 'open']);
    $prior = createWorksheetJournal($december, [
        ['account_id' => $this->cash->id, 'debit' => 3000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 3000000],
    ]);
    $prior->update(['transaction_date' => '2025-12-20']);

    createWorksheetJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $rows = $this->actingAs($this->user)->get('/reports/worksheet?year=2026&month=1')
        ->assertOk()
        ->viewData('rows');

    $cash = $rows->firstWhere('code', '1010');
    expect($cash->open_debit)->toBe(3000000.0)
        ->and($cash->mut_debit)->toBe(1000000.0)
        ->and($cash->end_debit)->toBe(4000000.0)
        ->and($cash->bs_debit)->toBe(4000000.0)
        ->and($cash->lr_debit)->toBe(0.0); // FIN-007: semua kolom float dari hasil BCMath

    // FIN-015: akun pendapatan mulai nol per 1 Januari; laba Desember 2025 yang belum ditutup pindah ke Laba Ditahan.
    $revenue = $rows->firstWhere('code', '4010');
    expect($revenue->open_credit)->toBe(0.0)
        ->and($revenue->end_credit)->toBe(1000000.0)
        ->and($revenue->lr_credit)->toBe(1000000.0)
        ->and($revenue->bs_credit)->toBe(0.0);

    $retained = $rows->firstWhere('name', 'Laba Ditahan (laba tahun lalu belum ditutup)');
    expect($retained->open_credit)->toBe(3000000.0)
        ->and($retained->bs_credit)->toBe(3000000.0);
});

test('worksheet account code links to the account ledger', function () {
    createWorksheetJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $this->actingAs($this->user)->get('/reports/worksheet?year=2026&month=1')
        ->assertOk()
        ->assertSee(route('ledger.account', $this->cash->id), false);
});

test('worksheet ignores draft adjustment journals', function () {
    createWorksheetJournal($this->period, [
        ['account_id' => $this->expense->id, 'debit' => 777777, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 777777],
    ], 'adjustment', 'draft');

    $response = $this->actingAs($this->user)->get('/reports/worksheet?year=2026&month=1');

    $response->assertOk();
    $response->assertDontSee('777.777,00');
});

test('worksheet net profit equals lr columns', function () {
    createWorksheetJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ]);
    createWorksheetJournal($this->period, [
        ['account_id' => $this->expense->id, 'debit' => 500000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 500000],
    ]);

    $response = $this->actingAs($this->user)->get('/reports/worksheet?year=2026&month=1');

    $response->assertOk();
    $response->assertSee('1.500.000,00'); // laba bersih
});

test('worksheet export downloads xlsx', function () {
    createWorksheetJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $response = $this->actingAs($this->user)->get('/exports/worksheet.xlsx?year=2026&month=1');

    $response->assertOk();
    $response->assertDownload();
});

test('worksheet requires authentication', function () {
    $this->get('/reports/worksheet')->assertRedirect('/login');
});
