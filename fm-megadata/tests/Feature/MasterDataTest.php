<?php

use App\Models\TaxRate;
use App\Models\User;
use App\Models\Vendor;

test('admin can manage vendors', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/vendors', [
        'name' => 'PT Telkom Indonesia',
        'type' => 'upstream',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('vendors.index', absolute: false));
    $this->assertDatabaseHas('vendors', ['name' => 'PT Telkom Indonesia']);
});

test('operator cannot create vendors', function () {
    $operator = User::factory()->create();

    $response = $this->actingAs($operator)->post('/vendors', [
        'name' => 'Vendor Baru',
        'type' => 'upstream',
        'is_active' => true,
    ]);

    $response->assertForbidden();
});

test('vendor name must be unique', function () {
    $admin = User::factory()->admin()->create();
    Vendor::create(['name' => 'Duplikat', 'type' => 'upstream']);

    $response = $this->actingAs($admin)->post('/vendors', [
        'name' => 'Duplikat',
        'type' => 'upstream',
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('name');
});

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
