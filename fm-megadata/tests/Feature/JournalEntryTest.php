<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->operator = User::factory()->admin()->create();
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

function journalPayload($period, $cash, $revenue)
{
    return [
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'description' => 'Pendapatan Januari',
        'year' => $period->year,
        'month' => $period->month,
        'lines' => [
            ['account_id' => $cash->id, 'debit' => 1000000, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 1000000],
        ],
    ];
}

test('operator can create draft journal', function () {
    $response = $this->actingAs($this->operator)->post('/journals', journalPayload($this->period, $this->cash, $this->revenue));

    $response->assertRedirect();
    $this->assertDatabaseHas('journals', [
        'journal_no' => 'JU-2026-01-001',
        'voucher_type' => 'JU',
        'status' => 'draft',
        'total_debit' => 1000000,
        'created_by' => $this->operator->id,
    ]);
    $this->assertDatabaseCount('journal_lines', 2);
});

test('journal auto-numbering increments', function () {
    $this->actingAs($this->operator)->post('/journals', journalPayload($this->period, $this->cash, $this->revenue));
    $this->actingAs($this->operator)->post('/journals', journalPayload($this->period, $this->cash, $this->revenue));

    $this->assertDatabaseHas('journals', ['journal_no' => 'JU-2026-01-002']);
});

test('unbalanced journal is rejected', function () {
    $payload = journalPayload($this->period, $this->cash, $this->revenue);
    $payload['lines'][1]['credit'] = 500000;

    $response = $this->actingAs($this->operator)->post('/journals', $payload);

    $response->assertSessionHasErrors('lines');
    $this->assertDatabaseCount('journals', 0);
});

test('journal with single line is rejected', function () {
    $payload = journalPayload($this->period, $this->cash, $this->revenue);
    array_pop($payload['lines']);

    $response = $this->actingAs($this->operator)->post('/journals', $payload);

    $response->assertSessionHasErrors('lines');
});

test('journal to closed period is rejected', function () {
    $this->period->update(['status' => 'closed']);

    $response = $this->actingAs($this->operator)->post('/journals', journalPayload($this->period, $this->cash, $this->revenue));

    $response->assertSessionHasErrors('month');
});

test('journal to adjustment period is allowed', function () {
    $this->period->update(['status' => 'adjustment']);

    $response = $this->actingAs($this->operator)->post('/journals', journalPayload($this->period, $this->cash, $this->revenue));

    $response->assertRedirect();
    $this->assertDatabaseCount('journals', 1);
});

test('journal to nonexistent period is rejected', function () {
    $payload = journalPayload($this->period, $this->cash, $this->revenue);
    $payload['month'] = 12;

    $response = $this->actingAs($this->operator)->post('/journals', $payload);

    $response->assertSessionHasErrors('month');
});

test('line with both debit and credit is rejected', function () {
    $payload = journalPayload($this->period, $this->cash, $this->revenue);
    $payload['lines'][0]['credit'] = 1000000;

    $response = $this->actingAs($this->operator)->post('/journals', $payload);

    $response->assertSessionHasErrors('lines');
});

test('draft journal can be edited', function () {
    $this->actingAs($this->operator)->post('/journals', journalPayload($this->period, $this->cash, $this->revenue));
    $journal = Journal::first();

    $payload = journalPayload($this->period, $this->cash, $this->revenue);
    $payload['description'] = 'Deskripsi baru';
    $payload['lines'][0]['debit'] = 2000000;
    $payload['lines'][1]['credit'] = 2000000;

    $response = $this->actingAs($this->operator)->put("/journals/{$journal->id}", $payload);

    $response->assertRedirect();
    expect($journal->fresh()->description)->toBe('Deskripsi baru');
    expect((float) $journal->fresh()->total_debit)->toBe(2000000.0);
});

test('draft journal can be deleted', function () {
    $this->actingAs($this->operator)->post('/journals', journalPayload($this->period, $this->cash, $this->revenue));
    $journal = Journal::first();

    $response = $this->actingAs($this->operator)->delete("/journals/{$journal->id}");

    $response->assertRedirect(route('journals.index', absolute: false));
    $this->assertDatabaseCount('journals', 0);
    $this->assertDatabaseCount('journal_lines', 0);
});
