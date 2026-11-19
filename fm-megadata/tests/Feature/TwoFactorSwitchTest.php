<?php

use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Totp;

function userWithStoredTwoFactor(string $role = 'admin'): User
{
    $user = User::factory()->{$role}()->create(['email' => $role.'@saklar.test']);
    $secret = Totp::generateSecret();
    app(TwoFactorService::class)->enable($user, $secret, Totp::code($secret, now()->timestamp));

    return $user->fresh();
}

beforeEach(function () {
    // Tes fitur 2FA lain berjalan dengan saklar menyala (phpunit.xml); di sini kondisi produksi: mati.
    config(['security.two_factor.enabled' => false, 'security.two_factor.required_roles' => ['super_admin', 'admin']]);
});

test('with the switch off nobody is forced to set up 2fa', function () {
    $admin = User::factory()->admin()->create();
    $master = User::factory()->superAdmin()->create();

    expect($admin->requiresTwoFactor())->toBeFalse();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    $this->actingAs($admin)->get('/accounts')->assertOk();
    $this->actingAs($master)->get('/platform')->assertOk();
});

test('with the switch off a user with stored 2fa data logs in with the password only', function () {
    userWithStoredTwoFactor('admin');

    $this->post('/login', ['email' => 'admin@saklar.test', 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    $this->get('/two-factor-challenge')->assertRedirect();
});

test('with the switch off the 2fa pages and menu are unavailable', function () {
    $admin = User::factory()->admin()->create();

    foreach (['/two-factor'] as $path) {
        $this->actingAs($admin)->get($path)->assertNotFound();
    }
    $this->actingAs($admin)->post('/two-factor/start')->assertNotFound();

    $this->actingAs($admin)->get('/dashboard')->assertOk()->assertDontSee('Keamanan Akun (2FA)');
});

test('with the switch off the api does not ask for an otp', function () {
    userWithStoredTwoFactor('admin');

    $this->postJson('/api/v1/auth/token', ['email' => 'admin@saklar.test', 'password' => 'password'])
        ->assertCreated()->assertJsonStructure(['token']);
});

test('with the switch off the user edit page hides the 2fa row but the stored data can still be cleared', function () {
    $master = User::factory()->superAdmin()->create();
    $user = userWithStoredTwoFactor('admin');

    $this->actingAs($master)->get(route('users.edit', $user))
        ->assertOk()
        ->assertDontSee('Reset 2FA');

    $this->artisan('two-factor:reset', ['email' => $user->email])->assertExitCode(0);
    expect($user->fresh()->hasTwoFactorConfigured())->toBeFalse();
});

test('turning the switch back on restores the stored 2fa and the requirement', function () {
    userWithStoredTwoFactor('admin');
    config(['security.two_factor.enabled' => true]);

    $this->post('/login', ['email' => 'admin@saklar.test', 'password' => 'password'])
        ->assertRedirect(route('two-factor.challenge'));
    $this->assertGuest();

    $fresh = User::factory()->admin()->create();
    expect($fresh->requiresTwoFactor())->toBeTrue();
    $this->actingAs($fresh)->get('/dashboard')->assertRedirect(route('two-factor.show'));
});
