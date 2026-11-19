<?php

use App\Models\User;

test('admin can manage tax rates', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/tax-rates', [
        'name' => 'PPN 12%',
        'rate' => 12,
        'effective_from' => '2026-01-01',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('tax-rates.index', absolute: false));
    $this->assertDatabaseHas('tax_rates', ['name' => 'PPN 12%']);
});

test('tax rate must be between 0 and 100', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/tax-rates', [
        'name' => 'Pajak Aneh',
        'rate' => 150,
        'effective_from' => '2026-01-01',
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('rate');
});

test('operator cannot create tax rates', function () {
    $operator = User::factory()->create();

    $response = $this->actingAs($operator)->post('/tax-rates', [
        'name' => 'PPN 11%',
        'rate' => 11,
        'effective_from' => '2026-01-01',
        'is_active' => true,
    ]);

    $response->assertForbidden();
});
