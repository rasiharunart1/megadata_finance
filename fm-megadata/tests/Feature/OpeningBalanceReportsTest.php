<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use App\Services\CashFlowService;
use Carbon\Carbon;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->period = Period::create(['year' => now()->year, 'month' => now()->month, 'status' => 'open']);
    $this->year = now()->year;
    $this->month = now()->month;

    // Input COA beserta saldo awal, persis seperti yang dilakukan pengguna
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '1-10001', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D',
        'opening_balance' => '5000000', 'is_cash' => '1', 'is_active' => '1',
    ])->assertRedirect();
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '2-20001', 'name' => 'Hutang Usaha', 'category' => 'hutang', 'normal_balance' => 'K',
        'opening_balance' => '2000000', 'is_active' => '1',
    ])->assertRedirect();
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '4-40001', 'name' => 'Pendapatan', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => '1',
    ])->assertRedirect();

    $this->cash = Account::where('code', '1-10001')->first();
    $this->payable = Account::where('code', '2-20001')->first();
    $this->revenue = Account::where('code', '4-40001')->first();
});

function monthlyJournal(Period $period, Account $debit, Account $credit, int $amount, string $no): Journal
{
    $journal = Journal::create([
        'journal_no' => $no, 'period_id' => $period->id, 'transaction_date' => Carbon::create($period->year, $period->month, 15)->toDateString(),
        'type' => 'transaction', 'status' => 'approved', 'description' => 'Transaksi '.$no,
        'total_debit' => $amount, 'total_credit' => $amount, 'created_by' => 1,
    ]);
    $journal->lines()->create(['account_id' => $debit->id, 'debit' => $amount, 'credit' => 0, 'line_order' => 1]);
    $journal->lines()->create(['account_id' => $credit->id, 'debit' => 0, 'credit' => $amount, 'line_order' => 2]);

    return $journal;
}

test('the opening balance entered in the coa appears as saldo awal in the worksheet, not as mutasi', function () {
    $rows = $this->actingAs($this->admin)->get("/reports/worksheet?year={$this->year}&month={$this->month}")
        ->assertOk()->viewData('rows');

    $cash = $rows->firstWhere('code', '1-10001');
    expect($cash->open_debit)->toBe(5000000.0)
        ->and($cash->mut_debit)->toBe(0.0)
        ->and($cash->mut_credit)->toBe(0.0)
        ->and($cash->end_debit)->toBe(5000000.0);

    $payable = $rows->firstWhere('code', '2-20001');
    expect($payable->open_credit)->toBe(2000000.0)
        ->and($payable->mut_credit)->toBe(0.0)
        ->and($payable->end_credit)->toBe(2000000.0);
});

test('later transactions in the same month are mutasi on top of the opening balance', function () {
    monthlyJournal($this->period, $this->cash, $this->revenue, 1500000, 'J-9001');

    $rows = $this->actingAs($this->admin)->get("/reports/worksheet?year={$this->year}&month={$this->month}")
        ->assertOk()->viewData('rows');

    $cash = $rows->firstWhere('code', '1-10001');
    expect($cash->open_debit)->toBe(5000000.0)
        ->and($cash->mut_debit)->toBe(1500000.0)
        ->and($cash->end_debit)->toBe(6500000.0);
});

test('the following month carries the opening balance and the previous mutations forward', function () {
    monthlyJournal($this->period, $this->cash, $this->revenue, 1500000, 'J-9001');

    $next = Carbon::create($this->year, $this->month, 1)->addMonth();
    $rows = $this->actingAs($this->admin)->get("/reports/worksheet?year={$next->year}&month={$next->month}")
        ->assertOk()->viewData('rows');

    expect($rows->firstWhere('code', '1-10001')->open_debit)->toBe(6500000.0);
});

test('the account ledger shows the opening balance as saldo awal and lists only real transactions', function () {
    monthlyJournal($this->period, $this->cash, $this->revenue, 1500000, 'J-9001');

    $response = $this->actingAs($this->admin)->get("/ledger/accounts/{$this->cash->id}?year={$this->year}&month={$this->month}")->assertOk();

    expect($response->viewData('openingBalance'))->toBe(5000000.0)
        ->and($response->viewData('rows'))->toHaveCount(1)
        ->and($response->viewData('closingBalance'))->toBe(6500000.0);
    $response->assertSee('J-9001')->assertDontSee('Saldo Awal (input Chart of Accounts)');
});

test('the account ledger keeps credit normal balances positive', function () {
    monthlyJournal($this->period, $this->cash, $this->payable, 1000000, 'J-9002');

    $response = $this->actingAs($this->admin)->get("/ledger/accounts/{$this->payable->id}?year={$this->year}&month={$this->month}")->assertOk();

    // hutang: saldo awal 2.000.000 (kredit) + tambahan 1.000.000 (kredit) = 3.000.000, bukan -1.000.000
    expect($response->viewData('openingBalance'))->toBe(2000000.0)
        ->and($response->viewData('closingBalance'))->toBe(3000000.0);
});

test('the general ledger shows the opening balance per account without listing the opening journal as a transaction', function () {
    monthlyJournal($this->period, $this->cash, $this->revenue, 1500000, 'J-9001');

    $sections = $this->actingAs($this->admin)->get("/ledger?year={$this->year}&month={$this->month}")
        ->assertOk()->viewData('sections');

    $cash = $sections->first(fn ($section) => $section->account->code === '1-10001');
    expect($cash->opening)->toBe(5000000.0)
        ->and($cash->rows)->toHaveCount(1)
        ->and($cash->closing)->toBe(6500000.0);

    $payable = $sections->first(fn ($section) => $section->account->code === '2-20001');
    expect($payable->opening)->toBe(2000000.0)->and($payable->rows)->toHaveCount(0);
});

test('the trial balance and cash flow still agree with the worksheet', function () {
    $tb = $this->actingAs($this->admin)->get("/ledger/trial-balance?year={$this->year}&month={$this->month}")
        ->assertOk()->viewData('rows');

    expect($tb->firstWhere('code', '1-10001')->debit)->toBe(5000000.0);

    $cashFlow = app(CashFlowService::class)->forMonth($this->year, $this->month);
    expect($cashFlow['opening'])->toBe(5000000.0)->and($cashFlow['net'])->toBe(0.0);
});
