<?php

use App\Models\Account;
use App\Models\BankReconciliation;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->operator = User::factory()->create(['role' => 'operator']);
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->bank = Account::create([
        'code' => '1-10001', 'name' => 'Bank BCA Operasional',
        'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->cash = Account::create([
        'code' => '1-10100', 'name' => 'Kas',
        'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true,
    ]);
});

function createApprovedBankJournal(Period $period, Account $bank, Account $counter, float $amount): void
{
    $journal = Journal::create([
        'journal_no' => 'J-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => '2026-01-10',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Setoran bank',
        'total_debit' => $amount,
        'total_credit' => $amount,
        'created_by' => 1,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $bank->id, 'debit' => $amount, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $counter->id, 'debit' => 0, 'credit' => $amount, 'line_order' => 2],
    ]);
}

test('operator cannot access bank reconciliations', function () {
    $this->actingAs($this->operator)->get('/bank-reconciliations')->assertForbidden();
});

test('admin sees bank reconciliation index', function () {
    $this->actingAs($this->admin)->get('/bank-reconciliations')->assertOk();
});

test('admin can create a bank reconciliation', function () {
    createApprovedBankJournal($this->period, $this->bank, $this->cash, 1000000);

    $this->actingAs($this->admin)
        ->post('/bank-reconciliations', [
            'account_id' => $this->bank->id,
            'year' => 2026,
            'month' => 1,
            'bank_balance' => 1200000,
            'items' => [
                ['type' => 'outstanding_check', 'description' => 'Cek belum dicairkan', 'amount' => 200000, 'side' => 'subtract_from_book'],
            ],
        ])
        ->assertRedirect();

    $rec = BankReconciliation::first();
    expect($rec)->not->toBeNull();
    expect((float) $rec->book_balance)->toBe(1000000.0);
    expect((float) $rec->bank_balance)->toBe(1200000.0);
    expect($rec->status)->toBe('draft');
    expect($rec->items()->count())->toBe(1);
});

test('duplicate account+period is rejected', function () {
    BankReconciliation::create([
        'account_id' => $this->bank->id,
        'year' => 2026,
        'month' => 1,
        'bank_balance' => 0,
        'book_balance' => 0,
        'difference' => 0,
        'status' => 'draft',
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->post('/bank-reconciliations', [
            'account_id' => $this->bank->id,
            'year' => 2026,
            'month' => 1,
            'bank_balance' => 0,
        ])
        ->assertStatus(422);
});

test('rec balance becomes zero with matching items', function () {
    // Buku = 1.000.000; bank = 1.200.000; cek beredar 200.000 dikurangkan ke saldo bank.
    createApprovedBankJournal($this->period, $this->bank, $this->cash, 1000000);

    $rec = BankReconciliation::create([
        'account_id' => $this->bank->id,
        'year' => 2026,
        'month' => 1,
        'bank_balance' => 1200000,
        'book_balance' => 1000000,
        'difference' => 0,
        'status' => 'draft',
        'created_by' => $this->admin->id,
    ]);
    $rec->items()->create([
        'type' => 'outstanding_check',
        'description' => 'Cek beredar',
        'amount' => 200000,
        'side' => 'subtract_from_bank',
    ]);
    $rec->load('items');
    $rec->recalculate();

    expect((float) $rec->difference)->toBe(0.0);
});

test('admin can confirm a draft reconciliation', function () {
    $rec = BankReconciliation::create([
        'account_id' => $this->bank->id,
        'year' => 2026,
        'month' => 1,
        'bank_balance' => 0,
        'book_balance' => 0,
        'difference' => 0,
        'status' => 'draft',
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->post("/bank-reconciliations/{$rec->id}/confirm")
        ->assertRedirect();

    $rec->refresh();
    expect($rec->status)->toBe('confirmed');
    expect($rec->confirmed_by)->toBe($this->admin->id);
    expect($rec->confirmed_at)->not->toBeNull();
});

test('confirmed reconciliation cannot be edited', function () {
    $rec = BankReconciliation::create([
        'account_id' => $this->bank->id,
        'year' => 2026,
        'month' => 1,
        'bank_balance' => 0,
        'book_balance' => 0,
        'difference' => 0,
        'status' => 'confirmed',
        'created_by' => $this->admin->id,
        'confirmed_by' => $this->admin->id,
        'confirmed_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->put("/bank-reconciliations/{$rec->id}", ['bank_balance' => 999])
        ->assertStatus(422);
});

test('admin can delete a draft reconciliation', function () {
    $rec = BankReconciliation::create([
        'account_id' => $this->bank->id,
        'year' => 2026,
        'month' => 1,
        'bank_balance' => 0,
        'book_balance' => 0,
        'difference' => 0,
        'status' => 'draft',
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->delete("/bank-reconciliations/{$rec->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('bank_reconciliations', ['id' => $rec->id]);
});

test('book balance endpoint returns correct balance', function () {
    createApprovedBankJournal($this->period, $this->bank, $this->cash, 750000);

    $this->actingAs($this->admin)
        ->get("/bank-reconciliations/book-balance?account_id={$this->bank->id}&year=2026&month=1")
        ->assertOk()
        ->assertJson(['book_balance' => 750000.0]);
});
