<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('master admin can access user management', function () {
    $masterAdmin = User::factory()->masterAdmin()->create();

    $response = $this->actingAs($masterAdmin)->get('/users');

    $response->assertOk();
    $response->assertSee('Manajemen User');
});

test('super admin cannot access user management', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->get('/users');

    $response->assertForbidden();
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

test('master admin can create a user', function () {
    $masterAdmin = User::factory()->masterAdmin()->create();

    $response = $this->actingAs($masterAdmin)->post('/users', [
        'name' => 'Budi Operator',
        'email' => 'budi@megadata.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'operator',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('users.index', absolute: false));
    $this->assertDatabaseHas('users', [
        'email' => 'budi@megadata.local',
        'role' => 'operator',
    ]);
    $this->assertTrue(Hash::check('password123', User::where('email', 'budi@megadata.local')->first()->password));
});

test('master admin can update a user role', function () {
    $masterAdmin = User::factory()->masterAdmin()->create();
    $operator = User::factory()->create();

    $response = $this->actingAs($masterAdmin)->put("/users/{$operator->id}", [
        'name' => $operator->name,
        'email' => $operator->email,
        'role' => 'admin',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('users.index', absolute: false));
    $this->assertDatabaseHas('users', [
        'id' => $operator->id,
        'role' => 'admin',
    ]);
});

test('master admin cannot delete self', function () {
    $masterAdmin = User::factory()->masterAdmin()->create();

    $response = $this->actingAs($masterAdmin)->delete("/users/{$masterAdmin->id}");

    $response->assertRedirect(route('users.index', absolute: false));
    $this->assertDatabaseHas('users', [
        'id' => $masterAdmin->id,
    ]);
});

test('invalid role is rejected', function () {
    $masterAdmin = User::factory()->masterAdmin()->create();

    $response = $this->actingAs($masterAdmin)->post('/users', [
        'name' => 'Hacker',
        'email' => 'hacker@megadata.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'owner',
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('role');
});

test('master_admin role cannot be assigned via user management', function () {
    $masterAdmin = User::factory()->masterAdmin()->create();

    $response = $this->actingAs($masterAdmin)->post('/users', [
        'name' => 'Sneaky',
        'email' => 'sneaky@megadata.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'master_admin',
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('role');
});
