<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\Reconciliation;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->operator = User::factory()->create(['role' => 'operator']);
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->suspense = Account::create(['code' => '2-20601', 'name' => 'Dana Belum Konfirmasi', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4-40100', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->cash = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
});

function createSuspenseJournal($period, $suspense, $cash, $amount)
{
    $journal = Journal::create([
        'journal_no' => 'J-2026-'.sprintf('%04d', Journal::count() + 1),
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Dana masuk belum konfirmasi',
        'total_debit' => $amount,
        'total_credit' => $amount,
        'created_by' => 1,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $cash->id, 'debit' => $amount, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $suspense->id, 'debit' => 0, 'credit' => $amount, 'line_order' => 2],
    ]);

    return $journal;
}

test('operator cannot access reconciliations', function () {
    $this->actingAs($this->operator)->get('/reconciliations')->assertForbidden();
});

test('admin sees unreconciled suspense lines', function () {
    createSuspenseJournal($this->period, $this->suspense, $this->cash, 500000);

    $response = $this->actingAs($this->admin)->get('/reconciliations');

    $response->assertOk();
    $response->assertSee('Dana Belum Konfirmasi');
});

test('mark line creates pending reconciliation', function () {
    $journal = createSuspenseJournal($this->period, $this->suspense, $this->cash, 500000);
    $line = $journal->lines()->where('account_id', $this->suspense->id)->first();

    $this->actingAs($this->admin)
        ->post('/reconciliations', ['journal_line_id' => $line->id])
        ->assertRedirect();

    $this->assertDatabaseHas('reconciliations', [
        'journal_line_id' => $line->id,
        'status' => 'pending',
    ]);
});

test('confirm reconciliation creates draft adjustment journal', function () {
    $journal = createSuspenseJournal($this->period, $this->suspense, $this->cash, 500000);
    $line = $journal->lines()->where('account_id', $this->suspense->id)->first();

    $reconciliation = Reconciliation::create([
        'journal_line_id' => $line->id,
        'status' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->post("/reconciliations/{$reconciliation->id}/confirm", [
            'target_account_id' => $this->revenue->id,
        ])
        ->assertRedirect();

    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('confirmed');
    expect($reconciliation->target_account_id)->toBe($this->revenue->id);
    expect($reconciliation->journal_entry_id)->not->toBeNull();

    // Jurnal adjustment draft: D pendapatan, K suspense
    $entry = Journal::find($reconciliation->journal_entry_id);
    expect($entry->status)->toBe('draft');
    expect($entry->type)->toBe('adjustment');
    expect((float) $entry->total_debit)->toBe(500000.0);

    $this->assertDatabaseHas('journal_lines', [
        'journal_id' => $entry->id,
        'account_id' => $this->revenue->id,
        'debit' => 500000,
    ]);
    $this->assertDatabaseHas('journal_lines', [
        'journal_id' => $entry->id,
        'account_id' => $this->suspense->id,
        'credit' => 500000,
    ]);
});

test('confirm rejects non-revenue target account', function () {
    $journal = createSuspenseJournal($this->period, $this->suspense, $this->cash, 500000);
    $line = $journal->lines()->where('account_id', $this->suspense->id)->first();

    $reconciliation = Reconciliation::create([
        'journal_line_id' => $line->id,
        'status' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->post("/reconciliations/{$reconciliation->id}/confirm", [
            'target_account_id' => $this->cash->id, // aset — harus ditolak
        ])
        ->assertStatus(422);

    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('pending');
});

test('cancel pending reconciliation', function () {
    $journal = createSuspenseJournal($this->period, $this->suspense, $this->cash, 500000);
    $line = $journal->lines()->where('account_id', $this->suspense->id)->first();

    $reconciliation = Reconciliation::create([
        'journal_line_id' => $line->id,
        'status' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->post("/reconciliations/{$reconciliation->id}/cancel")
        ->assertRedirect();

    $this->assertDatabaseHas('reconciliations', [
        'id' => $reconciliation->id,
        'status' => 'cancelled',
    ]);
});
