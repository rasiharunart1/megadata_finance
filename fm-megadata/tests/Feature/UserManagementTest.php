<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('super admin (SaaS) can access user management', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->get('/users');

    $response->assertOk();
    $response->assertSee('Manajemen User');
});

test('admin cannot access user management', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/users');

    $response->assertForbidden();
});

test('operator cannot access user management', function () {
    $operator = User::factory()->create();

    $response = $this->actingAs($operator)->get('/users');

    $response->assertForbidden();
});

test('super admin can create a user', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant', 'is_active' => true]);

    $response = $this->actingAs($superAdmin)->post('/users', [
        'name' => 'Budi Operator',
        'email' => 'budi@megadata.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'operator',
        'is_active' => true,
        'tenant_id' => $tenant->id,
    ]);

    $response->assertRedirect(route('users.index', absolute: false));
    $this->assertDatabaseHas('users', [
        'email' => 'budi@megadata.local',
        'role' => 'operator',
        'tenant_id' => $tenant->id,
    ]);
    $this->assertTrue(Hash::check('password123', User::where('email', 'budi@megadata.local')->first()->password));
});

test('super admin can update a user role', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant', 'is_active' => true]);
    $operator = User::factory()->forTenant($tenant->id)->create();

    $response = $this->actingAs($superAdmin)->put("/users/{$operator->id}", [
        'name' => $operator->name,
        'email' => $operator->email,
        'role' => 'admin',
        'is_active' => true,
        'tenant_id' => $tenant->id,
    ]);

    $response->assertRedirect(route('users.index', absolute: false));
    $this->assertDatabaseHas('users', [
        'id' => $operator->id,
        'role' => 'admin',
    ]);
});

test('super admin cannot delete self', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->delete("/users/{$superAdmin->id}");

    $response->assertRedirect(route('users.index', absolute: false));
    $this->assertDatabaseHas('users', [
        'id' => $superAdmin->id,
    ]);
});

test('invalid role is rejected', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant', 'is_active' => true]);

    $response = $this->actingAs($superAdmin)->post('/users', [
        'name' => 'Hacker',
        'email' => 'hacker@megadata.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'owner',
        'is_active' => true,
        'tenant_id' => $tenant->id,
    ]);

    $response->assertSessionHasErrors('role');
});

test('super_admin role cannot be assigned via user management', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant', 'is_active' => true]);

    $response = $this->actingAs($superAdmin)->post('/users', [
        'name' => 'Sneaky',
        'email' => 'sneaky@megadata.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'super_admin',
        'is_active' => true,
        'tenant_id' => $tenant->id,
    ]);

    $response->assertSessionHasErrors('role');
});
