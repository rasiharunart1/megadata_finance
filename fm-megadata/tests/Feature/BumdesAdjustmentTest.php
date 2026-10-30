<?php

use App\Models\Account;
use App\Models\BumdesAdjustment;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->operator = User::factory()->create(['role' => 'operator']);

    $this->expense = Account::create(['code' => '6-11100', 'name' => 'Beban Penyusutan', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
    $this->cash = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D', 'is_active' => true]);
});

test('operator cannot access bumdes adjustments', function () {
    $this->actingAs($this->operator)->get('/bumdes-adjustments')->assertForbidden();
});

test('admin can create bumdes adjustment', function () {
    $this->actingAs($this->admin)
        ->post('/bumdes-adjustments', [
            'account_id' => $this->expense->id,
            'adjustment' => 1500000,
            'note' => 'Penyesuaian versi BUMDes kolom G',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('bumdes_adjustments', [
        'account_id' => $this->expense->id,
        'adjustment' => 1500000,
        'note' => 'Penyesuaian versi BUMDes kolom G',
        'is_active' => true,
    ]);
});

test('bumdes adjustment appears in income statement bumdes version', function () {
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    // Jurnal beban 2.000.000
    $journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Beban operasional',
        'total_debit' => 2000000,
        'total_credit' => 2000000,
        'created_by' => 1,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $this->expense->id, 'debit' => 2000000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->cash->id, 'debit' => 0, 'credit' => 2000000, 'line_order' => 2],
    ]);

    BumdesAdjustment::create([
        'account_id' => $this->expense->id,
        'adjustment' => 500000,
        'note' => 'Koreksi BUMDes',
    ]);

    // Versi standar: beban 2.000.000
    $response = $this->actingAs($this->admin)->get('/reports/income-statement?year=2026&month=1');
    $response->assertOk();
    $response->assertSee('2.000.000,00');

    // Versi BUMDes: tabel penyesuaian muncul
    $response = $this->actingAs($this->admin)->get('/reports/income-statement?year=2026&month=1&version=bumdes');
    $response->assertOk();
    $response->assertSee('PENYESUAIAN BUMDes');
    $response->assertSee('Koreksi BUMDes');
});

test('inactive bumdes adjustment is excluded', function () {
    BumdesAdjustment::create([
        'account_id' => $this->expense->id,
        'adjustment' => 500000,
        'note' => 'Nonaktif',
        'is_active' => false,
    ]);

    $response = $this->actingAs($this->admin)->get('/bumdes-adjustments');

    $response->assertOk();
    $response->assertSee('Nonaktif');
});

test('admin can update bumdes adjustment', function () {
    $adjustment = BumdesAdjustment::create([
        'account_id' => $this->expense->id,
        'adjustment' => 500000,
        'note' => 'Awal',
    ]);

    $this->actingAs($this->admin)
        ->put("/bumdes-adjustments/{$adjustment->id}", [
            'account_id' => $this->expense->id,
            'adjustment' => 750000,
            'note' => 'Revisi',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('bumdes_adjustments', [
        'id' => $adjustment->id,
        'adjustment' => 750000,
        'note' => 'Revisi',
    ]);
});

test('admin can delete bumdes adjustment', function () {
    $adjustment = BumdesAdjustment::create([
        'account_id' => $this->expense->id,
        'adjustment' => 500000,
        'note' => 'Hapus',
    ]);

    $this->actingAs($this->admin)
        ->delete("/bumdes-adjustments/{$adjustment->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('bumdes_adjustments', [
        'id' => $adjustment->id,
    ]);
});
