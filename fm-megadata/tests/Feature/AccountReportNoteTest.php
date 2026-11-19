<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
});

test('account report note is stored', function () {
    $this->actingAs($this->admin)
        ->post('/accounts', [
            'code' => '1-10100',
            'name' => 'Kas',
            'category' => 'aset_lancar',
            'normal_balance' => 'D',
            'report_note' => 'Termasuk saldo belum dikonfirmasi',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('accounts', [
        'code' => '1-10100',
        'report_note' => 'Termasuk saldo belum dikonfirmasi',
    ]);
});

test('account report note is updatable', function () {
    $account = Account::create([
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->put("/accounts/{$account->id}", [
            'code' => '1-10100',
            'name' => 'Kas',
            'category' => 'aset_lancar',
            'normal_balance' => 'D',
            'report_note' => 'Catatan baru',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('accounts', [
        'id' => $account->id,
        'report_note' => 'Catatan baru',
    ]);
});

test('account bulk with report note column', function () {
    $data = "1-10100\tKas\taset\tD\t\tTermasuk saldo belum konfirmasi";

    $response = $this->actingAs($this->admin)->postJson('/accounts/bulk', ['data' => $data]);

    $response->assertOk()->assertJsonPath('created', 1);
    $this->assertDatabaseHas('accounts', [
        'code' => '1-10100',
        'report_note' => 'Termasuk saldo belum konfirmasi',
    ]);
});

test('report note appears in balance sheet', function () {
    $account = Account::create([
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'is_active' => true,
        'report_note' => 'Termasuk saldo belum dikonfirmasi',
    ]);

    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $revenue = Account::create(['code' => '4-40100', 'name' => 'Pendapatan', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);

    $journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Saldo awal kas',
        'total_debit' => 1000000,
        'total_credit' => 1000000,
        'created_by' => 1,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $account->id, 'debit' => 1000000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 1000000, 'line_order' => 2],
    ]);

    $response = $this->actingAs($this->admin)->get('/reports/balance-sheet?year=2026&month=1');

    $response->assertOk();
    $response->assertSee('Termasuk saldo belum dikonfirmasi');
});
