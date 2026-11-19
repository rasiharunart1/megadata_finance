<?php

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Totp;
use Illuminate\Support\Facades\Hash;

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

    foreach (['users.reset-password', 'users.reset-two-factor'] as $route) {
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
