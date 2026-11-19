<?php

use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Totp;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

function enableTwoFactorFor(User $user): array
{
    $secret = Totp::generateSecret();
    $recovery = app(TwoFactorService::class)->enable($user, $secret, Totp::code($secret, now()->timestamp));

    return [$secret, $recovery];
}

function currentCode(string $secret, int $offsetSteps = 0): string
{
    return Totp::code($secret, now()->timestamp + $offsetSteps * Totp::PERIOD);
}

// ---------- TOTP ----------

test('totp matches the RFC 6238 test vectors', function () {
    $secret = Totp::base32Encode('12345678901234567890');

    expect($secret)->toBe('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ')
        ->and(Totp::code($secret, 59))->toBe('287082')
        ->and(Totp::code($secret, 1111111109))->toBe('081804')
        ->and(Totp::code($secret, 1234567890))->toBe('005924');
});

test('base32 round trips and ignores formatting', function () {
    $bytes = random_bytes(20);

    expect(Totp::base32Decode(Totp::base32Encode($bytes)))->toBe($bytes)
        ->and(Totp::base32Decode('gezd gnbv-gy3t'))->toBe(Totp::base32Decode('GEZDGNBVGY3T'));
});

test('verify accepts a one step drift but not more and never the same step twice', function () {
    $secret = Totp::generateSecret();
    $now = 1_700_000_000;
    $step = intdiv($now, 30);

    expect(Totp::verify($secret, Totp::code($secret, $now), 1, null, $now))->toBe($step)
        ->and(Totp::verify($secret, Totp::code($secret, $now - 30), 1, null, $now))->toBe($step - 1)
        ->and(Totp::verify($secret, Totp::code($secret, $now - 90), 1, null, $now))->toBeNull()
        ->and(Totp::verify($secret, Totp::code($secret, $now), 1, $step, $now))->toBeNull()
        ->and(Totp::verify($secret, '12345', 1, null, $now))->toBeNull()
        ->and(Totp::verify($secret, 'abcdef', 1, null, $now))->toBeNull();
});

// ---------- Aktivasi ----------

test('a user can enable 2fa with the code from the authenticator app', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->post('/two-factor/start')->assertRedirect(route('two-factor.show'));
    $secret = session('two_factor.pending_secret');
    expect($secret)->toBeString();

    $this->actingAs($user)->get('/two-factor')
        ->assertOk()
        ->assertSee($secret)
        ->assertSee('otpauth://totp/', false);

    $this->actingAs($user)->post('/two-factor/confirm', ['code' => currentCode($secret)])
        ->assertRedirect(route('two-factor.show'));

    $user->refresh();
    expect($user->hasTwoFactorEnabled())->toBeTrue()
        ->and($user->two_factor_recovery_codes)->toHaveCount(8);

    $this->actingAs($user)->get('/two-factor')->assertOk()->assertSee('Kode pemulihan')->assertSee('Aktif');
});

test('a wrong confirmation code does not enable 2fa', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->post('/two-factor/start');
    $this->actingAs($user)->post('/two-factor/confirm', ['code' => '000000'])->assertSessionHasErrors('code');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

test('the secret and recovery codes are stored encrypted', function () {
    $user = User::factory()->admin()->create();
    [$secret, $recovery] = enableTwoFactorFor($user);

    $raw = DB::table('users')->where('id', $user->id)->first();

    expect($raw->two_factor_secret)->not->toContain($secret)
        ->and($raw->two_factor_recovery_codes)->not->toContain($recovery[0])
        ->and($user->fresh()->two_factor_secret)->toBe($secret)
        ->and(json_encode($user->fresh()->toArray()))->not->toContain($secret);
});

// ---------- Login dua langkah ----------

test('password alone does not log in a user who has 2fa', function () {
    $user = User::factory()->admin()->create(['email' => 'dua@faktor.test']);
    enableTwoFactorFor($user);

    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password'])
        ->assertRedirect(route('two-factor.challenge'));

    $this->assertGuest();
    $this->get('/dashboard')->assertRedirect('/login');
});

test('the correct code completes the login', function () {
    $user = User::factory()->admin()->create(['email' => 'dua@faktor.test']);
    [$secret] = enableTwoFactorFor($user);
    $this->travel(30)->seconds();

    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);
    $this->get('/two-factor-challenge')->assertOk()->assertSee('Verifikasi dua langkah');

    $this->post('/two-factor-challenge', ['code' => currentCode($secret)])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('a wrong code keeps the user logged out', function () {
    $user = User::factory()->admin()->create(['email' => 'dua@faktor.test']);
    enableTwoFactorFor($user);

    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);
    $this->post('/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('the same code cannot be used twice', function () {
    $user = User::factory()->admin()->create(['email' => 'dua@faktor.test']);
    [$secret] = enableTwoFactorFor($user);
    $this->travel(30)->seconds();
    $code = currentCode($secret);

    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);
    $this->post('/two-factor-challenge', ['code' => $code]);
    $this->assertAuthenticated();

    $this->post('/logout');
    $this->assertGuest();

    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);
    $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('a recovery code works once and is then consumed', function () {
    $user = User::factory()->admin()->create(['email' => 'dua@faktor.test']);
    [, $recovery] = enableTwoFactorFor($user);

    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);
    $this->post('/two-factor-challenge', ['recovery_code' => strtoupper($recovery[0])])->assertRedirect();
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->two_factor_recovery_codes)->toHaveCount(7);

    $this->post('/logout');
    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);
    $this->post('/two-factor-challenge', ['recovery_code' => $recovery[0]])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('too many wrong codes are throttled', function () {
    $user = User::factory()->admin()->create(['email' => 'dua@faktor.test']);
    [$secret] = enableTwoFactorFor($user);

    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);

    foreach (range(1, 5) as $ignored) {
        $this->post('/two-factor-challenge', ['code' => '111111']);
    }

    $this->travel(30)->seconds();
    $this->post('/two-factor-challenge', ['code' => currentCode($secret)])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('the challenge page needs a pending login and expires', function () {
    $this->get('/two-factor-challenge')->assertRedirect(route('login'));

    $user = User::factory()->admin()->create(['email' => 'dua@faktor.test']);
    enableTwoFactorFor($user);
    $this->post('/login', ['email' => 'dua@faktor.test', 'password' => 'password']);

    $this->travel(11)->minutes();
    $this->get('/two-factor-challenge')->assertRedirect(route('login'));
});

test('a user without 2fa still logs in with a password only', function () {
    User::factory()->owner()->create(['email' => 'biasa@faktor.test']);

    $this->post('/login', ['email' => 'biasa@faktor.test', 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

// ---------- Kewajiban per role ----------

test('required roles are forced to set up 2fa before using the app', function () {
    config(['security.two_factor.required_roles' => ['admin', 'super_admin']]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('two-factor.show'));
    $this->actingAs($admin)->get('/accounts')->assertRedirect(route('two-factor.show'));
    $this->actingAs($admin)->get('/two-factor')->assertOk()->assertSee('wajib memakai 2FA');
    $this->actingAs($admin)->post('/logout')->assertRedirect('/');
});

test('roles that are not required are not forced and users with 2fa pass', function () {
    config(['security.two_factor.required_roles' => ['admin']]);

    $this->actingAs(User::factory()->owner()->create())->get('/dashboard')->assertOk();

    $admin = User::factory()->admin()->create();
    enableTwoFactorFor($admin);
    $this->actingAs($admin)->get('/dashboard')->assertOk();
});

test('2fa cannot be disabled by a role that must use it but can be by others', function () {
    config(['security.two_factor.required_roles' => ['admin']]);

    $admin = User::factory()->admin()->create();
    enableTwoFactorFor($admin);
    $this->actingAs($admin)->delete('/two-factor', ['password' => 'password'])->assertSessionHas('error');
    expect($admin->fresh()->hasTwoFactorEnabled())->toBeTrue();

    $owner = User::factory()->owner()->create();
    enableTwoFactorFor($owner);
    $this->actingAs($owner)->delete('/two-factor', ['password' => 'salah'])->assertSessionHasErrors('password');
    expect($owner->fresh()->hasTwoFactorEnabled())->toBeTrue();

    $this->actingAs($owner)->delete('/two-factor', ['password' => 'password']);
    expect($owner->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

test('recovery codes can be regenerated with the password', function () {
    $user = User::factory()->owner()->create();
    [, $old] = enableTwoFactorFor($user);

    $this->actingAs($user)->post('/two-factor/recovery-codes', ['password' => 'salah'])->assertSessionHasErrors('password');
    expect($user->fresh()->two_factor_recovery_codes)->toBe($old);

    $this->actingAs($user)->post('/two-factor/recovery-codes', ['password' => 'password'])->assertRedirect();
    expect($user->fresh()->two_factor_recovery_codes)->not->toBe($old)->toHaveCount(8);
});

test('the emergency console command resets 2fa', function () {
    $user = User::factory()->admin()->create(['email' => 'hilang@ponsel.test']);
    enableTwoFactorFor($user);

    $this->artisan('two-factor:reset', ['email' => 'hilang@ponsel.test'])->assertExitCode(0);

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
    $this->artisan('two-factor:reset', ['email' => 'tidak@ada.test'])->assertExitCode(1);
});

// ---------- API ----------

test('api token for a user with 2fa needs a valid otp', function () {
    $user = User::factory()->admin()->create(['email' => 'api@faktor.test']);
    [$secret] = enableTwoFactorFor($user);
    $this->travel(30)->seconds();

    $this->postJson('/api/v1/auth/token', ['email' => 'api@faktor.test', 'password' => 'password'])
        ->assertStatus(422)->assertJsonValidationErrors('otp');

    $this->postJson('/api/v1/auth/token', ['email' => 'api@faktor.test', 'password' => 'password', 'otp' => '000000'])
        ->assertStatus(422);

    $this->postJson('/api/v1/auth/token', ['email' => 'api@faktor.test', 'password' => 'password', 'otp' => currentCode($secret)])
        ->assertCreated()->assertJsonStructure(['token']);
});

test('api refuses tokens for required roles that have not set up 2fa', function () {
    config(['security.two_factor.required_roles' => ['admin']]);
    User::factory()->admin()->create(['email' => 'api2@faktor.test']);

    $this->postJson('/api/v1/auth/token', ['email' => 'api2@faktor.test', 'password' => 'password'])
        ->assertStatus(422)->assertJsonValidationErrors('otp');
});

test('api tokens expire and carry a recognisable prefix', function () {
    User::factory()->owner()->create(['email' => 'api3@faktor.test']);

    $response = $this->postJson('/api/v1/auth/token', ['email' => 'api3@faktor.test', 'password' => 'password'])->assertCreated();

    expect($response->json('token'))->toContain('|fmd_')
        ->and(config('sanctum.expiration'))->toBe(129600);

    $token = PersonalAccessToken::latest('id')->first();
    $this->travel(91)->days();
    $this->withToken($response->json('token'))->getJson('/api/v1/auth/me')->assertUnauthorized();
    expect($token)->not->toBeNull();
});

// ---------- CSP ----------

test('responses carry a content security policy that blocks framing and unknown origins', function () {
    $csp = $this->get('/login')->assertHeader('Content-Security-Policy')->headers->get('Content-Security-Policy');

    expect($csp)->toContain("default-src 'self'")
        ->and($csp)->toContain("frame-ancestors 'none'")
        ->and($csp)->toContain("object-src 'none'")
        ->and($csp)->toContain("base-uri 'self'")
        ->and($csp)->toContain("form-action 'self'")
        ->and($csp)->toContain('https://unpkg.com')
        ->and($csp)->toContain('https://nominatim.openstreetmap.org')
        ->and($csp)->not->toContain('*.evil');
});

test('the csp mode can be switched to report only or turned off', function () {
    config(['security.csp.mode' => 'report-only']);
    $this->get('/login')->assertHeader('Content-Security-Policy-Report-Only')->assertHeaderMissing('Content-Security-Policy');

    config(['security.csp.mode' => 'off']);
    $this->get('/login')->assertHeaderMissing('Content-Security-Policy')->assertHeaderMissing('Content-Security-Policy-Report-Only');
});

test('the user menu links to the security settings', function () {
    $this->actingAs(User::factory()->owner()->create())->get('/dashboard')
        ->assertOk()
        ->assertSee('Keamanan Akun (2FA)');
});
