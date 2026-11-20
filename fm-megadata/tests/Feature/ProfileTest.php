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
    $user = User::factory()->create(['role' => 'owner']);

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

    expect($user->role)->toBe('owner')
        ->and($user->is_active)->toBeTrue();
});

test('both profile forms spoof the PUT method their routes require', function () {
    $user = User::factory()->create();

    $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

    preg_match_all('/<form\b[^>]*>.*?<\/form>/is', $html, $forms);
    $putForms = array_filter($forms[0], fn (string $form) => str_contains($form, 'name="_method" value="PUT"'));

    expect($putForms)->toHaveCount(2)
        ->and(implode('', $putForms))->toContain(route('profile.update'))->toContain(route('user-password.update'));
});
