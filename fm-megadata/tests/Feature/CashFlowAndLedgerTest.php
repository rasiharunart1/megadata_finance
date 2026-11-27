<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use App\Services\CashFlowService;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1-10001', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_cash' => true, 'is_active' => true]);
    $this->equipment = Account::create(['code' => '1-20001', 'name' => 'Peralatan', 'category' => 'aset_tidak_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->equity = Account::create(['code' => '3-30001', 'name' => 'Modal', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4-40001', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->expense = Account::create(['code' => '6-60001', 'name' => 'Beban Listrik', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
});

function cashJournal(Period $period, string $date, array $lines, string $type = 'transaction'): Journal
{
    $journal = Journal::create([
        'journal_no' => 'J-2026-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => $date,
        'type' => $type,
        'status' => 'approved',
        'description' => 'Uji arus kas',
        'total_debit' => collect($lines)->sum('debit'),
        'total_credit' => collect($lines)->sum('credit'),
        'created_by' => 1,
    ]);
    foreach ($lines as $i => $line) {
        $journal->lines()->create($line + ['line_order' => $i + 1]);
    }

    return $journal;
}

test('cash flow classifies movements by activity from the counter account', function () {
    cashJournal($this->period, '2026-01-02', [
        ['account_id' => $this->cash->id, 'debit' => 10000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 10000000],
    ]);
    cashJournal($this->period, '2026-01-10', [
        ['account_id' => $this->cash->id, 'debit' => 3000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 3000000],
    ]);
    cashJournal($this->period, '2026-01-15', [
        ['account_id' => $this->expense->id, 'debit' => 500000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 500000],
    ]);
    cashJournal($this->period, '2026-01-20', [
        ['account_id' => $this->equipment->id, 'debit' => 4000000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 4000000],
    ]);

    $report = app(CashFlowService::class)->forMonth(2026, 1);

    expect($report['opening'])->toBe(0.0)
        ->and($report['activities']['operasi']['net'])->toBe(2500000.0)
        ->and($report['activities']['investasi']['net'])->toBe(-4000000.0)
        ->and($report['activities']['pendanaan']['net'])->toBe(10000000.0)
        ->and($report['net'])->toBe(8500000.0)
        ->and($report['closing'])->toBe(8500000.0);
});

test('opening journals count as opening cash and later months carry the closing balance', function () {
    cashJournal($this->period, '2026-01-01', [
        ['account_id' => $this->cash->id, 'debit' => 5000000, 'credit' => 0],
        ['account_id' => $this->equity->id, 'debit' => 0, 'credit' => 5000000],
    ], 'opening');

    $february = Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']);
    cashJournal($february, '2026-02-05', [
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $january = app(CashFlowService::class)->forMonth(2026, 1);
    $feb = app(CashFlowService::class)->forMonth(2026, 2);

    expect($january['opening'])->toBe(5000000.0)
        ->and($january['net'])->toBe(0.0)
        ->and($feb['opening'])->toBe(5000000.0)
        ->and($feb['closing'])->toBe(6000000.0);
});

test('forecast projects with a three month moving average', function () {
    foreach ([[1, '2026-01-10', 3000000], [2, '2026-02-10', 6000000], [3, '2026-03-10', 9000000]] as [$m, $date, $amount]) {
        $period = $m === 1 ? $this->period : Period::create(['year' => 2026, 'month' => $m, 'status' => 'open']);
        cashJournal($period, $date, [
            ['account_id' => $this->cash->id, 'debit' => $amount, 'credit' => 0],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => $amount],
        ]);
    }

    $forecast = app(CashFlowService::class)->forecast(2026, 3);

    expect($forecast['average_receipts'])->toBe(6000000.0)
        ->and($forecast['forecast'])->toHaveCount(3)
        ->and($forecast['forecast'][0]['opening'])->toBe(18000000.0)
        ->and($forecast['forecast'][0]['closing'])->toBe(24000000.0)
        ->and($forecast['forecast'][2]['closing'])->toBe(36000000.0);
});

test('cash flow page renders for owner and admin', function () {
    cashJournal($this->period, '2026-01-10', [
        ['account_id' => $this->cash->id, 'debit' => 3000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 3000000],
    ]);

    foreach ([User::factory()->owner()->create(), $this->admin] as $user) {
        $this->actingAs($user)->get('/reports/cash-flow?year=2026&month=1')
            ->assertOk()
            ->assertSee('Laporan Arus Kas')
            ->assertSee('Proyeksi Kas 3 Bulan')
            // Jurnal ini dibuat tanpa Kode Arus Kas (data lama): saldo kas tetap tampil di rekonsiliasi
            // dan barisnya didaftar sebagai "tanpa Kode Arus Kas".
            ->assertSee('Rp 3.000.000')
            ->assertSee('TIDAK COCOK')
            ->assertSee('tanpa Kode Arus Kas');
    }
});

test('general ledger lists every account with transactions and links account codes', function () {
    cashJournal($this->period, '2026-01-10', [
        ['account_id' => $this->cash->id, 'debit' => 3000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 3000000],
    ]);

    $response = $this->actingAs($this->admin)->get('/ledger?year=2026&month=1');

    $response->assertOk()
        ->assertSee('1-10001')
        ->assertSee('4-40001')
        ->assertDontSee('6-60001')
        ->assertSee(e(route('ledger.account', ['account' => $this->cash, 'year' => 2026, 'month' => 1])), false)
        ->assertSee('J-2026-0001');
});

test('account ledger links journal numbers to the journal detail page', function () {
    $journal = cashJournal($this->period, '2026-01-10', [
        ['account_id' => $this->cash->id, 'debit' => 3000000, 'credit' => 0],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 3000000],
    ]);

    $this->actingAs($this->admin)->get("/ledger/accounts/{$this->cash->id}?year=2026&month=1")
        ->assertOk()
        ->assertSee(route('journals.show', $journal), false);
});

test('is_cash flag can be set from the account form and ignores non asset accounts', function () {
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '1-10050', 'name' => 'Bank BCA', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_cash' => '1', 'is_active' => '1',
    ])->assertRedirect();

    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '4-40050', 'name' => 'Pendapatan Lain Kas', 'category' => 'pendapatan',
        'normal_balance' => 'K', 'is_cash' => '1', 'is_active' => '1',
    ])->assertRedirect();

    expect(Account::where('code', '1-10050')->value('is_cash'))->toBeTrue()
        ->and(Account::where('code', '4-40050')->value('is_cash'))->toBeFalse();
});

test('long term loan with cash flow override is reported as financing activity', function () {
    $loan = Account::create(['code' => '2-20500', 'name' => 'Pinjaman Bank', 'category' => 'hutang', 'normal_balance' => 'K', 'cash_flow_activity' => 'pendanaan', 'is_active' => true]);
    $supplier = Account::create(['code' => '2-20100', 'name' => 'Hutang Usaha', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);

    cashJournal($this->period, '2026-01-05', [
        ['account_id' => $this->cash->id, 'debit' => 20000000, 'credit' => 0],
        ['account_id' => $loan->id, 'debit' => 0, 'credit' => 20000000],
    ]);
    cashJournal($this->period, '2026-01-06', [
        ['account_id' => $supplier->id, 'debit' => 1000000, 'credit' => 0],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 1000000],
    ]);

    $report = app(CashFlowService::class)->forMonth(2026, 1);

    expect($report['activities']['pendanaan']['net'])->toBe(20000000.0)
        ->and($report['activities']['operasi']['net'])->toBe(-1000000.0);
});

test('cash flow activity can be saved from the account form', function () {
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '2-20600', 'name' => 'Pinjaman Leasing', 'category' => 'hutang',
        'normal_balance' => 'K', 'cash_flow_activity' => 'pendanaan', 'is_active' => '1',
    ])->assertRedirect();

    expect(Account::where('code', '2-20600')->value('cash_flow_activity'))->toBe('pendanaan');
});
