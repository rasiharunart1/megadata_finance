<?php

use App\Models\Account;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->operator = User::factory()->create(['role' => 'operator']);
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4-40100', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
});

test('journal line ref is stored', function () {
    $response = $this->actingAs($this->operator)->post('/journals', [
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'description' => 'Jurnal dengan ref',
        'year' => 2026,
        'month' => 1,
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0, 'ref' => 'INV-001'],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000, 'ref' => 'INV-001'],
        ],
    ]);

    $response->assertRedirect();

    $journal = \App\Models\Journal::where('description', 'Jurnal dengan ref')->first();
    expect($journal)->not->toBeNull();

    $this->assertDatabaseHas('journal_lines', [
        'journal_id' => $journal->id,
        'account_id' => $this->cash->id,
        'ref' => 'INV-001',
    ]);
    $this->assertDatabaseHas('journal_lines', [
        'journal_id' => $journal->id,
        'account_id' => $this->revenue->id,
        'ref' => 'INV-001',
    ]);
});

test('journal line ref is optional', function () {
    $response = $this->actingAs($this->operator)->post('/journals', [
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'description' => 'Jurnal tanpa ref',
        'year' => 2026,
        'month' => 1,
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
        ],
    ]);

    $response->assertRedirect();

    $journal = \App\Models\Journal::where('description', 'Jurnal tanpa ref')->first();
    expect($journal)->not->toBeNull();
    expect($journal->lines()->count())->toBe(2);
});

test('journal ref shows on detail page', function () {
    $this->actingAs($this->operator)->post('/journals', [
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'description' => 'Jurnal ref show',
        'year' => 2026,
        'month' => 1,
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0, 'ref' => 'NOTA-77'],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000, 'ref' => 'NOTA-77'],
        ],
    ]);

    $journal = \App\Models\Journal::where('description', 'Jurnal ref show')->first();

    $response = $this->actingAs($this->operator)->get("/journals/{$journal->id}");

    $response->assertOk();
    $response->assertSee('NOTA-77');
});
