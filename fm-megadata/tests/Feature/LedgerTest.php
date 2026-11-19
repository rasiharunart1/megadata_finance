<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $this->cash = Account::create([
        'code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->revenue = Account::create([
        'code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan',
        'normal_balance' => 'K', 'is_active' => true,
    ]);
});

function createApprovedJournal($period, $cash, $revenue, $debit = 1000000)
{
    $journal = Journal::create([
        'journal_no' => 'J-2026-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Pendapatan',
        'total_debit' => $debit,
        'total_credit' => $debit,
        'created_by' => 1,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $cash->id, 'debit' => $debit, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $revenue->id, 'debit' => 0, 'credit' => $debit, 'line_order' => 2],
    ]);

    return $journal;
}

test('account ledger shows movements and running balance', function () {
    createApprovedJournal($this->period, $this->cash, $this->revenue, 500000);
    createApprovedJournal($this->period, $this->cash, $this->revenue, 300000);

    $response = $this->actingAs($this->user)
        ->get("/ledger/accounts/{$this->cash->id}?year=2026&month=1");

    $response->assertOk();
    $response->assertSee('500.000,00');
    $response->assertSee('800.000,00');
});

test('account ledger only counts approved journals', function () {
    createApprovedJournal($this->period, $this->cash, $this->revenue, 500000);

    // Draft journal should not appear
    $draft = Journal::create([
        'journal_no' => 'J-2026-0002',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-20',
        'type' => 'transaction',
        'status' => 'draft',
        'description' => 'Draft',
        'total_debit' => 999,
        'total_credit' => 999,
        'created_by' => 1,
    ]);
    $draft->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 999, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 999, 'line_order' => 2],
    ]);

    $response = $this->actingAs($this->user)
        ->get("/ledger/accounts/{$this->cash->id}?year=2026&month=1");

    $response->assertOk();
    $response->assertDontSee('999,00');
});

test('trial balance shows account balances', function () {
    createApprovedJournal($this->period, $this->cash, $this->revenue, 1000000);

    $response = $this->actingAs($this->user)
        ->get('/ledger/trial-balance?year=2026&month=1');

    $response->assertOk();
    $response->assertSee('1010');
    $response->assertSee('1.000.000,00');
});

test('trial balance excludes nominal accounts', function () {
    createApprovedJournal($this->period, $this->cash, $this->revenue, 1000000);

    $response = $this->actingAs($this->user)
        ->get('/ledger/trial-balance?year=2026&month=1');

    $response->assertOk();
    // Pendapatan (nominal) tidak boleh muncul
    $response->assertDontSee('4010');
});

test('ledger requires authentication', function () {
    $response = $this->get('/ledger/trial-balance');

    $response->assertRedirect('/login');
});
