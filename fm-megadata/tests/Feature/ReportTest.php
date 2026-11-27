<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use App\Services\EquityChangeService;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->expense = Account::create(['code' => '5010', 'name' => 'Biaya Upstream', 'category' => 'biaya_produksi', 'normal_balance' => 'D', 'is_active' => true]);
    $this->equity = Account::create(['code' => '3010', 'name' => 'Modal', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);
});

function createJournal($period, $lines, $status = 'approved')
{
    $journal = Journal::create([
        'journal_no' => 'J-2026-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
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

test('income statement shows revenue expense and profit', function () {
    createJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ]);
    createJournal($this->period, [
        ['account_id' => $this->expense->id, 'debit' => 500000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 500000],
    ]);

    $response = $this->actingAs($this->user)->get('/reports/income-statement?year=2026&month=1');

    $response->assertOk();
    // Format template: Rupiah dengan titik ribuan.
    $response->assertSee('Rp 2.000.000');
    $response->assertSee('Rp 500.000');
    $response->assertSee('Rp 1.500.000'); // laba bersih
});

test('income statement ignores draft journals', function () {
    createJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 999999, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 999999],
    ], 'draft');

    $response = $this->actingAs($this->user)->get('/reports/income-statement?year=2026&month=1');

    $response->assertOk();
    $response->assertDontSee('999.999,00');
});

test('balance sheet shows assets liabilities equity', function () {
    createJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $response = $this->actingAs($this->user)->get('/reports/balance-sheet?year=2026&month=1');

    $response->assertOk();
    $response->assertSee('Rp 1.000.000');
    $response->assertSee('BALANCE');
});

test('balance sheet includes retained earnings', function () {
    createJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ]);

    $response = $this->actingAs($this->user)->get('/reports/balance-sheet?year=2026&month=1');

    $response->assertOk();
    $response->assertSee('Laba Periode Berjalan');
    $response->assertSee('Rp 2.000.000');
});

test('reports require authentication', function () {
    $this->get('/reports/income-statement')->assertRedirect('/login');
    $this->get('/reports/balance-sheet')->assertRedirect('/login');
});

test('profit_definitions_are_documented', function () {
    createJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 2000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 2000000],
    ]);

    $incomeResponse = $this->actingAs($this->user)
        ->get('/reports/income-statement?year=2026&month=1');

    $incomeResponse->assertOk();
    $incomeResponse->assertSee('Laba Operasional')->assertSee('Laba/Rugi Bersih');

    $balanceResponse = $this->actingAs($this->user)
        ->get('/reports/balance-sheet?year=2026&month=1');

    $balanceResponse->assertOk();
    $balanceResponse->assertSee('Laba Periode Berjalan')->assertSee('dihitung sistem');
});

test('income statement lists each account and the detail adds up to the section totals', function () {
    $second = Account::create(['code' => '4020', 'name' => 'Pendapatan Instalasi', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $zero = Account::create(['code' => '4030', 'name' => 'Pendapatan Kosong', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $opex = Account::create(['code' => '6010', 'name' => 'Beban Listrik', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);

    createJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 1500000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
        ['account_id' => $second->id, 'debit' => 0, 'credit' => 500000],
    ]);
    createJournal($this->period, [
        ['account_id' => $opex->id, 'debit' => 200000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 200000],
    ]);
    createJournal($this->period, [
        ['account_id' => $this->cash->id, 'debit' => 999, 'credit' => 0],
        ['account_id' => $zero->id, 'debit' => 0, 'credit' => 999],
    ], 'draft');

    $response = $this->actingAs($this->user)->get('/reports/income-statement?year=2026&month=1')->assertOk();
    $groups = $response->viewData('report')['groups'];
    $sum = fn (array $rows) => array_reduce(array_column($rows, 'amount'), fn ($c, $v) => bcadd($c, $v, 2), '0.00');

    // Seperti template, semua akun aktif tampil (akun tanpa mutasi bernilai 0; jurnal draft tidak dihitung).
    expect(array_column($groups['pendapatan']['rows'], 'code'))->toBe(['4010', '4020', '4030'])
        ->and(array_column($groups['pendapatan']['rows'], 'amount'))->toBe(['1000000.00', '500000.00', '0.00'])
        ->and($sum($groups['pendapatan']['rows']))->toBe($response->viewData('revenue'))
        ->and($sum($groups['biaya_operasional']['rows']))->toBe($response->viewData('opex'));

    $response->assertSee('Pendapatan Internet')->assertSee('Pendapatan Instalasi')->assertSee('Beban Listrik');
});

test('balance sheet and trial balance flag accounts with an abnormal balance but not contra accounts', function () {
    $payable = Account::create(['code' => '2010', 'name' => 'Hutang Usaha', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    $accumulated = Account::create(['code' => '1090', 'name' => 'Akumulasi Penyusutan', 'category' => 'aset_tidak_lancar', 'normal_balance' => 'K', 'is_contra' => true, 'is_active' => true]);
    $expense = Account::create(['code' => '6010', 'name' => 'Beban Penyusutan', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);

    // hutang didebit tanpa pernah dikredit: saldo debit pada akun bersaldo normal kredit
    createJournal($this->period, [
        ['account_id' => $payable->id, 'debit' => 100000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 100000],
    ]);
    // akun pengurang bersaldo kredit adalah wajar
    createJournal($this->period, [
        ['account_id' => $expense->id, 'debit' => 50000, 'credit' => 0],
        ['account_id' => $accumulated->id, 'debit' => 0, 'credit' => 50000],
    ]);

    $balanceSheet = $this->actingAs($this->user)->get('/reports/balance-sheet?year=2026&month=1')->assertOk();
    $balanceSheet->assertSee('Saldo tidak wajar');
    expect($balanceSheet->viewData('abnormalCount'))->toBe(2); // hutang debit + kas (kredit tanpa saldo awal)

    $trial = $this->actingAs($this->user)->get('/ledger/trial-balance?year=2026&month=1')->assertOk();
    $abnormalCodes = $trial->viewData('rows')->where('abnormal', true)->pluck('code')->all();
    expect($abnormalCodes)->toContain('2010')->not->toContain('1090');
});

test('equity changes report reconciles opening equity, net profit and drawings to the balance sheet', function () {
    $user = User::factory()->create();
    $period2025 = Period::create(['year' => 2025, 'month' => 12, 'status' => 'open']);
    $period = Period::create(['year' => 2026, 'month' => 3, 'status' => 'open']);

    $cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $capital = Account::create(['code' => '3010', 'name' => 'Modal Pemilik', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);
    $drawing = Account::create(['code' => '3020', 'name' => 'Prive', 'category' => 'ekuitas', 'normal_balance' => 'D', 'is_contra' => true, 'is_active' => true]);
    $revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $expense = Account::create(['code' => '6010', 'name' => 'Beban', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);

    $post = function (Period $p, string $date, array $lines) use ($user) {
        $journal = Journal::create([
            'journal_no' => 'J-'.$date, 'period_id' => $p->id, 'transaction_date' => $date, 'type' => 'transaction',
            'status' => 'approved', 'total_debit' => collect($lines)->sum(1), 'total_credit' => collect($lines)->sum(2), 'created_by' => $user->id,
        ]);
        foreach ($lines as $i => [$account, $debit, $credit]) {
            $journal->lines()->create(['account_id' => $account->id, 'debit' => $debit, 'credit' => $credit, 'line_order' => $i + 1]);
        }
    };

    $post($period2025, '2025-12-10', [[$cash, 1000, 0], [$capital, 0, 1000]]);          // modal awal 1.000
    $post($period, '2026-02-01', [[$cash, 500, 0], [$revenue, 0, 500]]);                // pendapatan 500
    $post($period, '2026-02-02', [[$expense, 120, 0], [$cash, 0, 120]]);                // beban 120 -> laba 380
    $post($period, '2026-03-05', [[$drawing, 80, 0], [$cash, 0, 80]]);                  // prive 80

    $data = app(EquityChangeService::class)->compute(2026, 3);

    expect($data['openingEquity'])->toBe(1000.0)
        ->and($data['netProfit'])->toBe(380.0)
        ->and($data['drawings'])->toBe(80.0)
        ->and($data['otherAdditions'])->toBe(0.0)
        ->and($data['totalAddition'])->toBe(300.0)
        ->and($data['closingEquity'])->toBe(1300.0);

    $this->actingAs($user)->get('/reports/equity-changes?year=2026&month=3')
        ->assertOk()->assertSee('Modal Akhir')->assertSee('Rp 1.300')->assertSee('(Rp 80)'); // prive dalam kurung
    $this->actingAs($user)->get('/exports/equity-changes.pdf?year=2026&month=3')->assertOk()->assertDownload();
});

test('equity changes keep profit moved by monthly closing as profit, not as other equity changes', function () {
    $user = User::factory()->create();
    $jan = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $feb = Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']);

    $cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $capital = Account::create(['code' => '3010', 'name' => 'Modal Pemilik', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);
    $retained = Account::create(['code' => '3200', 'name' => 'Laba Ditahan', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);
    $revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);

    $post = function (Period $p, string $date, string $type, array $lines) use ($user) {
        $journal = Journal::create([
            'journal_no' => 'J-'.uniqid(), 'period_id' => $p->id, 'transaction_date' => $date, 'type' => $type,
            'status' => 'approved', 'total_debit' => collect($lines)->sum(1), 'total_credit' => collect($lines)->sum(2), 'created_by' => $user->id,
        ]);
        foreach ($lines as $i => [$account, $debit, $credit]) {
            $journal->lines()->create(['account_id' => $account->id, 'debit' => $debit, 'credit' => $credit, 'line_order' => $i + 1]);
        }
    };

    $post($jan, '2026-01-02', 'transaction', [[$cash, 1000, 0], [$capital, 0, 1000]]);   // setoran modal tahun berjalan
    $post($jan, '2026-01-10', 'transaction', [[$cash, 400, 0], [$revenue, 0, 400]]);     // laba Januari 400
    $post($jan, '2026-01-31', 'closing', [[$revenue, 400, 0], [$retained, 0, 400]]);     // tutup buku Januari
    $post($feb, '2026-02-10', 'transaction', [[$cash, 100, 0], [$revenue, 0, 100]]);     // laba Februari 100

    $data = app(EquityChangeService::class)->compute(2026, 2);

    expect($data['netProfit'])->toBe(500.0)
        ->and($data['otherAdditions'])->toBe(1000.0)
        ->and($data['closingEquity'])->toBe(1500.0);
});
