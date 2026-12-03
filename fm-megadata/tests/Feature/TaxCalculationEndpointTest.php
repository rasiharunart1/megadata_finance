<?php

use App\Models\Account;
use App\Models\TaxRate;
use App\Models\User;

beforeEach(function () {
    $this->operator = User::factory()->admin()->create();

    TaxRate::create(['name' => 'PPN', 'rate' => 0.11, 'effective_from' => '2022-04-01', 'is_active' => true]);
    TaxRate::create(['name' => 'BHP USO', 'rate' => 0.0175, 'effective_from' => '2023-01-01', 'is_active' => true]);
    TaxRate::create(['name' => 'USO', 'rate' => 0.005, 'effective_from' => '2023-01-01', 'is_active' => true]);

    $this->ppnIn = Account::create(['tax_role' => 'ppn_in', 'code' => '1-10500', 'name' => 'PPN Masukan', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->ppnOut = Account::create(['tax_role' => 'ppn_out', 'code' => '2-20500', 'name' => 'PPN Keluaran', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    $this->bhpPayable = Account::create(['tax_role' => 'bhp_payable', 'code' => '2-20400', 'name' => 'Hutang BHP USO', 'category' => 'hutang', 'normal_balance' => 'K', 'is_active' => true]);
    $this->bhpExpense = Account::create(['tax_role' => 'bhp_expense', 'code' => '9-90000', 'name' => 'Beban BHP USO', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
    $this->expense = Account::create(['code' => '9-11000', 'name' => 'Beban Operasional', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
    $this->cash = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
});

test('tax-config endpoint returns active rates', function () {
    $response = $this->actingAs($this->operator)->getJson('/journals/tax-config');

    $response->assertOk();
    $response->assertJsonPath('ok', true);
    $response->assertJsonPath('rates.ppn', 0.11);
    $response->assertJsonPath('rates.bhp_uso', 0.0175);
    $response->assertJsonPath('rates.uso', 0.005);
});

test('tax-config endpoint requires authentication', function () {
    $this->getJson('/journals/tax-config')->assertUnauthorized();
});

test('calculate endpoint returns breakdown and balanced lines', function () {
    $response = $this->actingAs($this->operator)->postJson('/journals/calculate', [
        'mode' => 'ppn_inclusive',
        'amount' => 1110000,
        'date' => '2026-10-15',
        'direction' => 'masukan',
        'main_account_id' => $this->expense->id,
        'payment_account_id' => $this->cash->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('ok', true);
    expect((float) $response->json('breakdown.dpp'))->toBe(1000000.0);
    expect((float) $response->json('breakdown.tax'))->toBe(110000.0);

    $lines = $response->json('lines');
    expect($lines)->toHaveCount(3);
    expect(array_sum(array_column($lines, 'debit')))->toBe(array_sum(array_column($lines, 'credit')));
});

test('calculate endpoint validates input', function () {
    $response = $this->actingAs($this->operator)->postJson('/journals/calculate', [
        'mode' => 'invalid_mode',
        'amount' => -5,
        'direction' => 'unknown',
        'main_account_id' => 99999,
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['mode', 'amount', 'direction', 'main_account_id']);
});

test('calculate endpoint requires authentication', function () {
    $this->postJson('/journals/calculate', [
        'mode' => 'ppn_inclusive',
        'amount' => 1110000,
        'direction' => 'masukan',
        'main_account_id' => 1,
    ])->assertUnauthorized();
});

test('calculate endpoint handles bhp_uso mode', function () {
    $response = $this->actingAs($this->operator)->postJson('/journals/calculate', [
        'mode' => 'bhp_uso',
        'amount' => 100000000,
        'date' => '2026-10-15',
        'direction' => 'masukan',
        'main_account_id' => $this->expense->id,
    ]);

    $response->assertOk();
    expect((float) $response->json('breakdown.bhp'))->toBe(1750000.0);
    expect((float) $response->json('breakdown.uso'))->toBe(500000.0);
    expect((float) $response->json('breakdown.total'))->toBe(2250000.0);

    $lines = $response->json('lines');
    expect($lines)->toHaveCount(2);
    expect($lines[0]['account_id'])->toBe($this->bhpExpense->id);
    expect($lines[1]['account_id'])->toBe($this->bhpPayable->id);
});
