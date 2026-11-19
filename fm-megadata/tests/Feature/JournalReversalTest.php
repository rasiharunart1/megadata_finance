<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->operator = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $this->cash = Account::create([
        'code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->revenue = Account::create([
        'code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan',
        'normal_balance' => 'K', 'is_active' => true,
    ]);

    $this->journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Pendapatan Januari',
        'total_debit' => 1000000,
        'total_credit' => 1000000,
        'created_by' => $this->operator->id,
        'approved_by' => $this->admin->id,
    ]);
    $this->journal->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000, 'line_order' => 2],
    ]);
});

test('admin can reverse approved journal', function () {
    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse", [
        'reason' => 'Salah input bulan',
    ]);

    $response->assertRedirect();
    $reversal = Journal::where('journal_no', 'J-2026-0002')->first();
    expect($reversal)->not->toBeNull();
    expect($reversal->status)->toBe('draft');
    expect($reversal->type)->toBe('adjustment');
    expect($reversal->reversed_journal_id)->toBe($this->journal->id);
    expect((float) $reversal->total_debit)->toBe(1000000.0);
    expect($reversal->lines()->where('account_id', $this->cash->id)->where('credit', 1000000)->exists())->toBeTrue();
    expect($this->journal->fresh()->status)->toBe('reversed');
});

test('operator cannot reverse journal', function () {
    $response = $this->actingAs($this->operator)->post("/journals/{$this->journal->id}/reverse");

    $response->assertForbidden();
});

test('draft journal cannot be reversed', function () {
    $this->journal->update(['status' => 'draft']);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $response->assertRedirect();
    $response->assertSessionHasErrors('reversal');
});

test('journal cannot be reversed twice', function () {
    $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    // Reset original status to approved to attempt double reversal
    $this->journal->update(['status' => 'approved']);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $response->assertRedirect();
    $response->assertSessionHasErrors('reversal');
    $this->assertDatabaseCount('journals', 2);
});

test('reversal blocked when period closed', function () {
    $this->period->update(['status' => 'closed']);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $response->assertRedirect();
    $response->assertSessionHasErrors('reversal');
});
