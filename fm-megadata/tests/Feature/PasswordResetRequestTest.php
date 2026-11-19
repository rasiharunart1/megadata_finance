<?php

use App\Models\Activity;
use App\Models\PasswordResetRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    RateLimiter::clear('pwreq-ip:127.0.0.1');
    $this->tenant = Tenant::create(['name' => 'PT Pemohon', 'slug' => 'pt-pemohon', 'is_active' => true]);
    $this->master = User::factory()->superAdmin()->create(['name' => 'Master Platform']);
    $this->user = User::factory()->admin()->forTenant($this->tenant->id)->create(['name' => 'Siti Lupa', 'email' => 'siti@pemohon.test']);
});

function submitReset(array $overrides = [])
{
    return test()->post('/forgot-password', array_merge(['email' => 'siti@pemohon.test', 'contact' => '081234567890', 'note' => 'Bagian keuangan'], $overrides));
}

// ---------- Pengajuan oleh pengguna ----------

test('the forgot password page explains the request flow and has no email link flow', function () {
    $this->get('/forgot-password')->assertOk()
        ->assertSee('Ajukan permintaan reset ke administrator platform')
        ->assertSee('Kirim permintaan')
        ->assertSee('Nomor WhatsApp');

    $this->get('/reset-password/token-apa-saja')->assertNotFound();
});

test('a registered user can submit a reset request with contact details', function () {
    submitReset()->assertRedirect(route('login'))->assertSessionHas('status');

    $request = PasswordResetRequest::first();
    expect($request->user_id)->toBe($this->user->id)
        ->and($request->email)->toBe('siti@pemohon.test')
        ->and($request->contact)->toBe('081234567890')
        ->and($request->note)->toBe('Bagian keuangan')
        ->and($request->status)->toBe('pending')
        ->and($request->ip)->toBe('127.0.0.1');
});

test('the answer is identical whether or not the email exists', function () {
    $known = submitReset();
    $unknown = submitReset(['email' => 'tidak.ada@contoh.test']);

    expect($known->headers->get('Location'))->toBe($unknown->headers->get('Location'))
        ->and(session('status'))->toContain('Permintaan diterima');

    expect(PasswordResetRequest::count())->toBe(1);
});

test('inactive accounts and super admin accounts never create a request', function () {
    $this->user->update(['is_active' => false]);
    submitReset()->assertRedirect(route('login'));

    submitReset(['email' => $this->master->email])->assertRedirect(route('login'));

    expect(PasswordResetRequest::count())->toBe(0);
});

test('repeated requests from the same user stay a single open request', function () {
    submitReset(['note' => 'Pertama']);
    submitReset(['note' => 'Kedua']);

    expect(PasswordResetRequest::count())->toBe(1)
        ->and(PasswordResetRequest::first()->note)->toBe('Kedua');
});

test('requests are rate limited per email and per ip', function () {
    foreach (range(1, 3) as $ignored) {
        submitReset()->assertRedirect(route('login'));
    }
    submitReset()->assertSessionHasErrors('email');

    RateLimiter::clear('pwreq-ip:127.0.0.1');
    foreach (range(1, 5) as $i) {
        submitReset(['email' => "orang{$i}@contoh.test"])->assertRedirect(route('login'));
    }
    submitReset(['email' => 'orang6@contoh.test'])->assertSessionHasErrors('email');
});

test('input is validated', function () {
    submitReset(['email' => 'bukan-email'])->assertSessionHasErrors('email');
    submitReset(['email' => ''])->assertSessionHasErrors('email');
    submitReset(['note' => str_repeat('x', 301)])->assertSessionHasErrors('note');
});

test('the submission is logged without a password and visible only to the platform', function () {
    submitReset();

    $log = Activity::withoutGlobalScopes()->where('description', 'Permintaan reset password diajukan')->first();
    expect($log)->not->toBeNull()
        ->and(json_encode($log->properties))->not->toContain('password');

    $this->actingAs($this->user)->get('/audit-logs')->assertOk()->assertDontSee('Permintaan reset password diajukan');
});

// ---------- Pemrosesan oleh Super Admin ----------

test('super admin sees the queue with who the requester is', function () {
    submitReset();

    $this->actingAs($this->master)->get('/platform/password-requests')
        ->assertOk()
        ->assertSee('Permintaan Reset Password')
        ->assertSee('Siti Lupa')
        ->assertSee('siti@pemohon.test')
        ->assertSee('PT Pemohon')
        ->assertSee('081234567890')
        ->assertSee('Bagian keuangan')
        ->assertSee('Proses reset');
});

test('processing a request gives a one time temporary password and forces a change', function () {
    submitReset();
    $request = PasswordResetRequest::first();
    $this->user->createToken('hp');

    $this->actingAs($this->master)->post(route('platform.password-requests.process', $request))
        ->assertRedirect(route('platform.password-requests.index'));
    $temporary = session('temporary_password');

    expect($temporary)->toBeString()->and(strlen($temporary))->toBeGreaterThanOrEqual(12);

    $this->actingAs($this->master)->get('/platform/password-requests')->assertOk()->assertSee($temporary)->assertSee('siti@pemohon.test');
    $this->actingAs($this->master)->get('/platform/password-requests')->assertOk()->assertDontSee($temporary);

    $user = $this->user->fresh();
    $request->refresh();
    expect(Hash::check($temporary, $user->password))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->tokens()->count())->toBe(0)
        ->and($request->status)->toBe('completed')
        ->and($request->handled_by)->toBe($this->master->id)
        ->and($request->handled_at)->not->toBeNull();

    $logs = Activity::withoutGlobalScopes()->get()->map(fn ($a) => $a->description.json_encode($a->properties))->implode('|');
    expect($logs)->not->toContain($temporary)->and($logs)->toContain('Memproses permintaan reset password');
});

test('the requester can log in with the temporary password and must choose a new one', function () {
    submitReset();
    $this->actingAs($this->master)->post(route('platform.password-requests.process', PasswordResetRequest::first()));
    $temporary = session('temporary_password');
    $this->post('/logout');

    $this->post('/login', ['email' => 'siti@pemohon.test', 'password' => $temporary]);
    $this->get('/dashboard')->assertRedirect(route('password.force'));

    $this->post(route('password.force.update'), [
        'current_password' => $temporary, 'password' => 'PasswordBaruSiti#26', 'password_confirmation' => 'PasswordBaruSiti#26',
    ])->assertRedirect(route('dashboard'));

    $this->get('/dashboard')->assertOk();
});

test('a request can only be processed once', function () {
    submitReset();
    $request = PasswordResetRequest::first();

    $this->actingAs($this->master)->post(route('platform.password-requests.process', $request));
    $first = session('temporary_password');
    $this->actingAs($this->master)->post(route('platform.password-requests.process', $request))->assertSessionHas('error');

    expect(Hash::check($first, $this->user->fresh()->password))->toBeTrue();
});

test('rejecting a request leaves the password untouched', function () {
    submitReset();
    $request = PasswordResetRequest::first();
    $oldHash = $this->user->password;

    $this->actingAs($this->master)->post(route('platform.password-requests.reject', $request), ['response_note' => 'Identitas tidak cocok'])
        ->assertRedirect()->assertSessionHas('success');

    expect($request->fresh()->status)->toBe('rejected')
        ->and($request->fresh()->response_note)->toBe('Identitas tidak cocok')
        ->and($this->user->fresh()->password)->toBe($oldHash)
        ->and($this->user->fresh()->must_change_password)->toBeFalse();

    $this->actingAs($this->master)->get('/platform/password-requests')->assertSee('Ditolak')->assertSee('Identitas tidak cocok');
});

test('expired requests leave the open queue and cannot be processed', function () {
    submitReset();
    $request = PasswordResetRequest::first();

    $this->travel(8)->days();

    expect(PasswordResetRequest::openCount())->toBe(0);
    $this->actingAs($this->master)->get('/platform/password-requests')->assertOk()->assertSee('Kedaluwarsa');
    $this->actingAs($this->master)->post(route('platform.password-requests.process', $request))->assertSessionHas('error');
});

test('only super admin can open or act on the queue', function () {
    submitReset();
    $request = PasswordResetRequest::first();

    foreach ([$this->user, User::factory()->owner()->forTenant($this->tenant->id)->create()] as $viewer) {
        $this->actingAs($viewer)->get('/platform/password-requests')->assertForbidden();
        $this->actingAs($viewer)->post(route('platform.password-requests.process', $request))->assertForbidden();
        $this->actingAs($viewer)->post(route('platform.password-requests.reject', $request))->assertForbidden();
    }

    $this->post('/logout');
    $this->get('/platform/password-requests')->assertRedirect('/login');
    expect($request->fresh()->status)->toBe('pending');
});

test('the menu badge shows how many requests are waiting', function () {
    submitReset();
    submitReset(['email' => $this->user->email]);
    $other = User::factory()->owner()->forTenant($this->tenant->id)->create(['email' => 'lain@pemohon.test']);
    submitReset(['email' => $other->email]);

    $this->actingAs($this->master)->get('/platform')
        ->assertOk()
        ->assertSee('data-testid="reset-badge"', false)
        ->assertSee('Permintaan Reset Password');

    expect(PasswordResetRequest::openCount())->toBe(2);
});

// ---------- Darurat lewat konsol ----------

test('the console command resets any account including a super admin', function () {
    $this->artisan('user:reset-password', ['email' => $this->master->email])->assertExitCode(0);

    $master = $this->master->fresh();
    expect($master->must_change_password)->toBeTrue()
        ->and(Hash::check('password', $master->password))->toBeFalse();

    $this->artisan('user:reset-password', ['email' => 'tidak@ada.test'])->assertExitCode(1);
});

test('google login and emailed reset links are gone', function () {
    $this->get('/auth/google')->assertNotFound();
    $this->get('/login')->assertOk()->assertDontSee('Masuk dengan Google');

    expect(config('services.google'))->toBeNull()
        ->and(Route::has('password.email'))->toBeFalse()
        ->and(Route::has('password.reset'))->toBeFalse()
        ->and(Route::has('users.password-link'))->toBeFalse();
});
