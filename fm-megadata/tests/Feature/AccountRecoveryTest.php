<?php

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Totp;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

function configureGoogle(): void
{
    config([
        'services.google.client_id' => 'client-id-test',
        'services.google.client_secret' => 'client-secret-test',
        'services.google.redirect' => null,
    ]);
}

function fakeGoogle(string $email, bool $verified = true, string $sub = 'google-sub-1'): void
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token-abc'], 200),
        'openidconnect.googleapis.com/*' => Http::response(['sub' => $sub, 'email' => $email, 'email_verified' => $verified], 200),
    ]);
}

function googleCallback($test, string $state = 'state-123', string $query = 'code=kode-otorisasi')
{
    return $test->withSession(['google.state' => 'state-123'])->get("/auth/google/callback?{$query}&state={$state}");
}

// ---------- Login Google ----------

test('the google button only appears when credentials are configured', function () {
    $this->get('/login')->assertOk()->assertDontSee('Masuk dengan Google');

    configureGoogle();
    $this->get('/login')->assertOk()->assertSee('Masuk dengan Google')->assertSee('data-testid="google-login"', false);
});

test('google routes are not available when not configured', function () {
    $this->get('/auth/google')->assertNotFound();
    $this->get('/auth/google/callback?code=x&state=y')->assertNotFound();
});

test('the redirect sends the user to google with a state value', function () {
    configureGoogle();

    $response = $this->get('/auth/google');

    $location = $response->headers->get('Location');
    expect($location)->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?')
        ->and($location)->toContain('client_id=client-id-test')
        ->and($location)->toContain('response_type=code')
        ->and($location)->toContain('scope=openid+email+profile')
        ->and(session('google.state'))->toBeString()->and($location)->toContain('state='.session('google.state'));
});

test('an existing active user logs in with google and the account gets linked', function () {
    configureGoogle();
    $user = User::factory()->owner()->create(['email' => 'budi@contoh.test']);
    fakeGoogle('Budi@Contoh.test');

    googleCallback($this)->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->toBe('google-sub-1');
});

test('google login by the linked google id still works if the email later changes', function () {
    configureGoogle();
    $user = User::factory()->owner()->create(['email' => 'lama@contoh.test']);
    $user->forceFill(['google_id' => 'google-sub-1'])->save();
    fakeGoogle('baru@gmail.test');

    googleCallback($this)->assertRedirect();

    $this->assertAuthenticatedAs($user);
});

test('unknown google accounts are rejected and nothing is auto registered', function () {
    configureGoogle();
    fakeGoogle('orang.asing@gmail.test');

    googleCallback($this)->assertRedirect(route('login'))->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::where('email', 'orang.asing@gmail.test')->exists())->toBeFalse();
});

test('unverified google emails are rejected', function () {
    configureGoogle();
    User::factory()->owner()->create(['email' => 'budi@contoh.test']);
    fakeGoogle('budi@contoh.test', verified: false);

    googleCallback($this)->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('inactive accounts cannot log in with google', function () {
    configureGoogle();
    User::factory()->owner()->create(['email' => 'budi@contoh.test', 'is_active' => false]);
    fakeGoogle('budi@contoh.test');

    googleCallback($this)->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an account linked to a different google identity is refused', function () {
    configureGoogle();
    $user = User::factory()->owner()->create(['email' => 'budi@contoh.test']);
    $user->forceFill(['google_id' => 'milik-orang-lain'])->save();
    fakeGoogle('budi@contoh.test', sub: 'google-sub-1');

    googleCallback($this)->assertSessionHasErrors('email');

    $this->assertGuest();
    expect($user->fresh()->google_id)->toBe('milik-orang-lain');
});

test('a wrong or missing state is rejected before contacting google', function () {
    configureGoogle();
    User::factory()->owner()->create(['email' => 'budi@contoh.test']);
    Http::fake();

    googleCallback($this, state: 'state-palsu')->assertSessionHasErrors('email');
    $this->get('/auth/google/callback?code=x&state=apa-saja')->assertSessionHasErrors('email');

    Http::assertNothingSent();
    $this->assertGuest();
});

test('a cancelled or failed google exchange keeps the user out', function () {
    configureGoogle();
    User::factory()->owner()->create(['email' => 'budi@contoh.test']);

    googleCallback($this, query: 'error=access_denied')->assertSessionHasErrors('email');

    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
    googleCallback($this)->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('google login still requires the app 2fa code when it is enabled', function () {
    configureGoogle();
    $user = User::factory()->admin()->create(['email' => 'admin@contoh.test']);
    $secret = Totp::generateSecret();
    app(TwoFactorService::class)->enable($user, $secret, Totp::code($secret, now()->timestamp));
    fakeGoogle('admin@contoh.test');

    googleCallback($this)->assertRedirect(route('two-factor.challenge'));

    $this->assertGuest();

    $this->travel(30)->seconds();
    $this->post('/two-factor-challenge', ['code' => Totp::code($secret, now()->timestamp)])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

test('google login records the method in the activity log', function () {
    configureGoogle();
    $user = User::factory()->owner()->create(['email' => 'budi@contoh.test']);
    fakeGoogle('budi@contoh.test');

    googleCallback($this);

    expect(Activity::withoutGlobalScopes()->where('causer_id', $user->id)->where('description', 'like', '%Google%')->exists())->toBeTrue();
});

// ---------- Bantuan akun oleh Super Admin ----------

test('super admin can reset a password and never sees the existing one', function () {
    $master = User::factory()->superAdmin()->create();
    $user = User::factory()->owner()->create(['email' => 'lupa@contoh.test']);
    $oldHash = $user->password;
    $token = $user->createToken('hp')->plainTextToken;

    $response = $this->actingAs($master)->followingRedirects()->post(route('users.reset-password', $user));

    $response->assertOk()->assertSee('Password sementara')->assertSee('hanya tampil sekali');
    $temporary = session('temporary_password');
    $user->refresh();

    expect($user->password)->not->toBe($oldHash)
        ->and(Hash::check('password', $user->password))->toBeFalse()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->tokens()->count())->toBe(0)
        ->and(str_starts_with($user->password, '$2y$'))->toBeTrue()
        ->and($token)->toBeString();
});

test('the temporary password is shown once and is never written to logs or pages', function () {
    $master = User::factory()->superAdmin()->create();
    $user = User::factory()->owner()->create(['email' => 'lupa@contoh.test']);

    $first = $this->actingAs($master)->post(route('users.reset-password', $user));
    $first->assertRedirect(route('users.edit', $user));
    $temporary = session('temporary_password');
    expect($temporary)->toBeString()->and(strlen($temporary))->toBeGreaterThanOrEqual(12);

    $this->actingAs($master)->get(route('users.edit', $user))->assertOk()->assertSee($temporary);
    $this->actingAs($master)->get(route('users.edit', $user))->assertOk()->assertDontSee($temporary);

    $logs = Activity::withoutGlobalScopes()->get()->map(fn ($a) => $a->description.json_encode($a->properties))->implode('|');
    expect($logs)->not->toContain($temporary);

    $this->actingAs($master)->get(route('users.index'))->assertOk()->assertDontSee('$2y$', false)->assertDontSee($temporary);
});

test('the user must change the temporary password before using the app', function () {
    $master = User::factory()->superAdmin()->create();
    $user = User::factory()->owner()->create(['email' => 'lupa@contoh.test']);

    $this->actingAs($master)->post(route('users.reset-password', $user));
    $temporary = session('temporary_password');
    $this->post('/logout');

    $this->post('/login', ['email' => 'lupa@contoh.test', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->post('/login', ['email' => 'lupa@contoh.test', 'password' => $temporary]);

    $this->get('/dashboard')->assertRedirect(route('password.force'));
    $this->get('/accounts')->assertRedirect(route('password.force'));
    $this->get(route('password.force'))->assertOk()->assertSee('Ganti password');

    // salah password saat ini, atau password baru sama dengan sementara
    $this->post(route('password.force.update'), ['current_password' => 'salah', 'password' => 'KataSandiBaru#2026', 'password_confirmation' => 'KataSandiBaru#2026'])->assertSessionHasErrors('current_password');
    $this->post(route('password.force.update'), ['current_password' => $temporary, 'password' => $temporary, 'password_confirmation' => $temporary])->assertSessionHasErrors('password');
    expect($user->fresh()->must_change_password)->toBeTrue();

    $this->post(route('password.force.update'), ['current_password' => $temporary, 'password' => 'KataSandiBaru#2026', 'password_confirmation' => 'KataSandiBaru#2026'])
        ->assertRedirect(route('dashboard'));

    $user->refresh();
    expect($user->must_change_password)->toBeFalse()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and(Hash::check('KataSandiBaru#2026', $user->password))->toBeTrue();

    $this->get('/dashboard')->assertOk();
});

test('only a super admin can use the account help actions', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->owner()->create();

    foreach (['users.reset-password', 'users.password-link', 'users.reset-two-factor'] as $route) {
        $this->actingAs($admin)->post(route($route, $target))->assertForbidden();
    }
    $this->actingAs(User::factory()->owner()->create())->post(route('users.reset-password', $target))->assertForbidden();

    expect($target->fresh()->must_change_password)->toBeFalse();
});

test('a super admin cannot use the help actions on their own account', function () {
    $master = User::factory()->superAdmin()->create();

    $this->actingAs($master)->post(route('users.reset-password', $master))->assertSessionHas('error');

    expect($master->fresh()->must_change_password)->toBeFalse();
});

test('super admin can send a reset link to the user email', function () {
    Notification::fake();
    $master = User::factory()->superAdmin()->create();
    $user = User::factory()->owner()->create(['email' => 'lupa@contoh.test']);

    $this->actingAs($master)->post(route('users.password-link', $user))->assertSessionHas('success');

    Notification::assertSentTo($user, ResetPassword::class);
});

test('super admin can reset the 2fa of a user', function () {
    $master = User::factory()->superAdmin()->create();
    $user = User::factory()->admin()->create();
    $secret = Totp::generateSecret();
    app(TwoFactorService::class)->enable($user, $secret, Totp::code($secret, now()->timestamp));

    $this->actingAs($master)->post(route('users.reset-two-factor', $user))->assertSessionHas('success');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
    $this->actingAs($master)->post(route('users.reset-two-factor', $user))->assertSessionHas('error');
});

test('the edit page shows the account help panel to super admin only', function () {
    $master = User::factory()->superAdmin()->create();
    $user = User::factory()->owner()->create();

    $this->actingAs($master)->get(route('users.edit', $user))
        ->assertOk()
        ->assertSee('Bantuan akun')
        ->assertSee('Password user tidak pernah ditampilkan')
        ->assertSee('Reset password (sementara)');
});

// ---------- Pembuatan user, edit, dan reset lewat email ----------

test('users created by an admin must change the initial password', function () {
    $master = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'PT Baru', 'slug' => 'pt-baru', 'is_active' => true]);

    $this->actingAs($master)->post('/users', [
        'name' => 'Karyawan Baru', 'email' => 'baru@contoh.test', 'password' => 'Awal#12345', 'password_confirmation' => 'Awal#12345',
        'role' => 'owner', 'is_active' => true, 'tenant_id' => $tenant->id,
    ])->assertRedirect();

    expect(User::where('email', 'baru@contoh.test')->first()->must_change_password)->toBeTrue();
});

test('setting a password from the edit form forces a change and revokes old access', function () {
    $master = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'PT Edit', 'slug' => 'pt-edit', 'is_active' => true]);
    $user = User::factory()->owner()->forTenant($tenant->id)->create();
    $user->createToken('hp');

    $this->actingAs($master)->put(route('users.update', $user), [
        'name' => $user->name, 'email' => $user->email, 'role' => 'owner', 'is_active' => true,
        'password' => 'DiatasOlehAdmin#1', 'password_confirmation' => 'DiatasOlehAdmin#1', 'tenant_id' => $tenant->id,
    ])->assertRedirect();

    $user->refresh();
    expect($user->must_change_password)->toBeTrue()
        ->and($user->tokens()->count())->toBe(0)
        ->and(Hash::check('DiatasOlehAdmin#1', $user->password))->toBeTrue();
});

test('resetting through the emailed link revokes tokens and clears the forced change', function () {
    $user = User::factory()->owner()->create(['email' => 'lupa@contoh.test']);
    $user->forceFill(['must_change_password' => true])->save();
    $user->createToken('hp');
    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token, 'email' => 'lupa@contoh.test',
        'password' => 'DariEmail#2026', 'password_confirmation' => 'DariEmail#2026',
    ])->assertRedirect(route('login'));

    $user->refresh();
    expect(Hash::check('DariEmail#2026', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->tokens()->count())->toBe(0);
});

test('changing the password from the profile marks it as changed by the owner', function () {
    $user = User::factory()->owner()->create();
    $user->forceFill(['must_change_password' => false])->save();

    $this->actingAs($user)->put('/profile/password', [
        'current_password' => 'password', 'password' => 'Profil#Baru2026', 'password_confirmation' => 'Profil#Baru2026',
    ]);

    expect($user->fresh()->password_changed_at)->not->toBeNull();
});

test('passwords are hidden from serialisation', function () {
    $user = User::factory()->owner()->create();

    expect($user->toArray())->not->toHaveKey('password')
        ->and(json_encode($user))->not->toContain('$2y$');
});
