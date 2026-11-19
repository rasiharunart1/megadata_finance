<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);

    $journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Test export',
        'total_debit' => 1000000,
        'total_credit' => 1000000,
        'created_by' => $this->user->id,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000, 'line_order' => 2],
    ]);
});

test('journals export downloads xlsx', function () {
    $response = $this->actingAs($this->user)->get('/exports/journals.xlsx');

    $response->assertOk();
    $response->assertDownload();
});

test('trial balance export downloads xlsx', function () {
    $response = $this->actingAs($this->user)->get('/exports/trial-balance.xlsx?year=2026&month=1');

    $response->assertOk();
    $response->assertDownload();
});

test('income statement pdf downloads', function () {
    $response = $this->actingAs($this->user)->get('/exports/income-statement.pdf?year=2026&month=1');

    $response->assertOk();
    $response->assertDownload();
});

test('balance sheet pdf downloads', function () {
    $response = $this->actingAs($this->user)->get('/exports/balance-sheet.pdf?year=2026&month=1');

    $response->assertOk();
    $response->assertDownload();
});

test('exports require authentication', function () {
    $this->get('/exports/journals.xlsx')->assertRedirect('/login');
    $this->get('/exports/trial-balance.xlsx')->assertRedirect('/login');
    $this->get('/exports/income-statement.pdf')->assertRedirect('/login');
    $this->get('/exports/balance-sheet.pdf')->assertRedirect('/login');
});
