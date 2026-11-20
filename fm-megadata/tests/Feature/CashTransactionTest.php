<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1-10001', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_cash' => true, 'is_active' => true]);
    $this->receivable = Account::create(['code' => '1-10100', 'name' => 'Piutang Usaha', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4-40001', 'name' => 'Pendapatan Jasa', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->expense = Account::create(['code' => '6-60001', 'name' => 'Beban Listrik', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
});

function cashPayload(array $overrides = []): array
{
    return array_merge([
        'direction' => 'in',
        'transaction_date' => '2026-01-15',
        'cash_account_id' => test()->cash->id,
        'counter_account_id' => test()->revenue->id,
        'amount' => '1500000',
        'description' => 'Pendapatan jasa pasang baru',
    ], $overrides);
}

test('money in creates a balanced draft journal that debits cash and credits the counter account', function () {
    $response = $this->actingAs($this->admin)->post('/cash-transactions', cashPayload());

    $journal = Journal::latest('id')->first();
    $response->assertRedirect(route('journals.show', $journal));

    expect($journal->status)->toBe('draft')
        ->and($journal->type)->toBe('transaction')
        ->and($journal->isBalanced())->toBeTrue()
        ->and((float) $journal->total_debit)->toBe(1500000.0);
    $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal->id, 'account_id' => $this->cash->id, 'debit' => 1500000, 'credit' => 0]);
    $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal->id, 'account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1500000]);
});

test('money out creates a draft journal that debits the counter account and credits cash', function () {
    $this->actingAs($this->admin)->post('/cash-transactions', cashPayload([
        'direction' => 'out', 'counter_account_id' => $this->expense->id, 'amount' => '200000', 'description' => 'Bayar listrik',
    ]))->assertRedirect();

    $journal = Journal::latest('id')->first();
    $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal->id, 'account_id' => $this->expense->id, 'debit' => 200000, 'credit' => 0]);
    $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal->id, 'account_id' => $this->cash->id, 'debit' => 0, 'credit' => 200000]);
});

test('cash transaction form rejects invalid input', function () {
    $this->actingAs($this->admin)->post('/cash-transactions', cashPayload(['counter_account_id' => $this->cash->id]))->assertSessionHasErrors('counter_account_id');
    $this->actingAs($this->admin)->post('/cash-transactions', cashPayload(['cash_account_id' => $this->receivable->id]))->assertSessionHasErrors('cash_account_id');
    $this->actingAs($this->admin)->post('/cash-transactions', cashPayload(['amount' => '0']))->assertSessionHasErrors('amount');
    $this->actingAs($this->admin)->post('/cash-transactions', cashPayload(['description' => '']))->assertSessionHasErrors('description');

    expect(Journal::count())->toBe(0);
});

test('a closed period is rejected with an error instead of a server error', function () {
    Period::where('year', 2026)->where('month', 1)->update(['status' => 'closed']);

    $this->actingAs($this->admin)->post('/cash-transactions', cashPayload())->assertSessionHasErrors();

    expect(Journal::count())->toBe(0);
});

test('only admins can use the cash transaction form', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get('/cash-transactions/create')->assertStatus(403);
    $this->actingAs($owner)->post('/cash-transactions', cashPayload())->assertStatus(403);
    $this->actingAs($this->admin)->get('/cash-transactions/create')->assertOk()->assertSee('Uang Masuk / Keluar');
});

test('the form warns when no cash or bank account is marked', function () {
    Account::where('is_cash', true)->update(['is_cash' => false]);

    $this->actingAs($this->admin)->get('/cash-transactions/create')->assertOk()->assertSee('Belum ada akun kas/bank');
});
