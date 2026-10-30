<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('user can update own password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
});

test('wrong current password is rejected', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/profile');

    $this->assertTrue(Hash::check('password', $user->refresh()->password));
});

test('user can update own name and email', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/profile', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@example.com');
});

test('duplicate email is rejected on self-edit', function () {
    $existing = User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/profile', [
            'name' => $user->name,
            'email' => 'taken@example.com',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect('/profile');

    expect($user->refresh()->email)->not->toBe('taken@example.com');
});

test('role and status cannot be changed via self-edit', function () {
    $user = User::factory()->create(['role' => 'operator']);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/profile', [
            'name' => 'Hacker',
            'email' => $user->email,
            'role' => 'super_admin',
            'is_active' => false,
        ]);

    $response->assertRedirect('/profile');

    $user->refresh();

    expect($user->role)->toBe('operator')
        ->and($user->is_active)->toBeTrue();
});
