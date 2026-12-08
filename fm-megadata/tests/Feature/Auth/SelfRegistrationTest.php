<?php

use App\Mail\NewTenantRegistrationMail;
use App\Mail\OtpCodeMail;
use App\Mail\TenantApprovedMail;
use App\Mail\TenantRegisteredMail;
use App\Mail\TenantRejectedMail;
use App\Models\EmailOtp;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();

    // Paket bawaan dibuat oleh migration (Trial gratis, Business & Pro berbayar).
    $this->trial = Plan::where('slug', 'trial')->firstOrFail();
    $this->business = Plan::where('price_monthly', '>', 0)->orderBy('price_monthly')->firstOrFail();
});

function registrationData(array $overrides = []): array
{
    return array_merge([
        'company_name' => 'Toko Maju Jaya',
        'admin_name' => 'Budi Santoso',
        'email' => 'budi.maju@gmail.com',
        'phone' => '0812-3456-7890',
        'plan_id' => test()->business->id,
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'terms' => '1',
    ], $overrides);
}

/** Ambil kode OTP terakhir yang "terkirim" lewat Mail::fake. */
function lastOtpCode(string $email): string
{
    $code = null;
    Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use ($email, &$code) {
        if ($mail->hasTo($email)) {
            $code = $mail->code;
        }

        return true;
    });

    return $code;
}

test('registration page shows active plans including trial', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee($this->business->name)
        ->assertSee('name="plan_id" value="'.$this->trial->id.'"', false)
        ->assertSee('name="plan_id" value="'.$this->business->id.'"', false)
        ->assertSee('Gratis');
});

test('registration hides inactive trial plan', function () {
    $this->trial->update(['is_active' => false]);

    $this->get('/register')
        ->assertOk()
        ->assertDontSee('name="plan_id" value="'.$this->trial->id.'"', false);

    $this->post('/register', registrationData(['plan_id' => $this->trial->id]))
        ->assertSessionHasErrors('plan_id');
});

test('registration rejects non gmail address', function () {
    $this->post('/register', registrationData(['email' => 'budi@yahoo.com']))
        ->assertSessionHasErrors('email');

    Mail::assertNothingSent();
    expect(EmailOtp::count())->toBe(0);
});

test('registration sends otp and stores no plain password', function () {
    $this->post('/register', registrationData())
        ->assertRedirect(route('register.verify'));

    $code = lastOtpCode('budi.maju@gmail.com');
    expect($code)->toMatch('/^\d{6}$/');

    $otp = EmailOtp::first();
    expect($otp->code_hash)->not->toContain($code)
        ->and($otp->payload['password_hash'])->not->toBe('rahasia123')
        ->and(Hash::check('rahasia123', $otp->payload['password_hash']))->toBeTrue();
    expect(Tenant::count())->toBe(0);
});

test('correct otp creates pending tenant and logs admin in', function () {
    User::factory()->superAdmin()->create(['email' => 'master@megadata.local']);

    $this->post('/register', registrationData());
    $code = lastOtpCode('budi.maju@gmail.com');

    $this->post('/register/verify', ['code' => $code])
        ->assertRedirect(route('registration.status'));

    $tenant = Tenant::where('name', 'Toko Maju Jaya')->firstOrFail();
    expect($tenant->approval_status)->toBe(Tenant::APPROVAL_PENDING)
        ->and($tenant->self_registered)->toBeTrue()
        ->and($tenant->plan_id)->toBe($this->business->id);

    $user = User::where('email', 'budi.maju@gmail.com')->firstOrFail();
    expect($user->tenant_id)->toBe($tenant->id)
        ->and($user->role)->toBe('admin')
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);

    Mail::assertQueued(TenantRegisteredMail::class, fn ($m) => $m->hasTo('budi.maju@gmail.com'));
    Mail::assertQueued(NewTenantRegistrationMail::class, fn ($m) => $m->hasTo('master@megadata.local'));

    // OTP sekali pakai.
    expect(EmailOtp::first()->consumed_at)->not->toBeNull();
});

test('wrong otp counts attempts and locks after max', function () {
    $this->post('/register', registrationData());
    $code = lastOtpCode('budi.maju@gmail.com');
    $wrong = $code === '000000' ? '111111' : '000000';

    for ($i = 0; $i < 5; $i++) {
        $this->post('/register/verify', ['code' => $wrong])->assertSessionHasErrors('code');
    }

    // Setelah terkunci, kode yang benar pun ditolak.
    $this->post('/register/verify', ['code' => $code])->assertSessionHasErrors('code');
    expect(Tenant::count())->toBe(0);
});

test('expired otp is rejected', function () {
    $this->post('/register', registrationData());
    $code = lastOtpCode('budi.maju@gmail.com');

    $this->travel(11)->minutes();

    $this->post('/register/verify', ['code' => $code])->assertSessionHasErrors('code');
    expect(Tenant::count())->toBe(0);
});

test('resend respects cooldown', function () {
    $this->post('/register', registrationData());

    $this->post('/register/resend')->assertSessionHasErrors();
    Mail::assertSentCount(1);

    $this->travel(61)->seconds();
    $this->post('/register/resend')->assertRedirect();
    Mail::assertSentCount(2);
});

test('pending tenant admin is redirected to status page and blocked from api', function () {
    $this->post('/register', registrationData());
    $this->post('/register/verify', ['code' => lastOtpCode('budi.maju@gmail.com')]);

    $this->get('/dashboard')->assertRedirect(route('registration.status'));
    $this->get(route('registration.status'))
        ->assertOk()
        ->assertSee('Menunggu persetujuan administrator')
        ->assertSee('aria-modal="true"', false);

    // Semua fitur ditolak dan dikembalikan ke pop-up persetujuan.
    foreach (['/journals', '/accounts', '/reports/income-statement', '/users'] as $url) {
        $this->get($url)->assertRedirect(route('registration.status'));
    }
    $this->getJson('/dashboard/data')->assertForbidden();

    $this->postJson('/api/v1/auth/token', ['email' => 'budi.maju@gmail.com', 'password' => 'rahasia123'])
        ->assertStatus(422);
});

test('super admin approves pending tenant', function () {
    $this->post('/register', registrationData());
    $this->post('/register/verify', ['code' => lastOtpCode('budi.maju@gmail.com')]);
    auth()->logout();
    $tenant = Tenant::where('name', 'Toko Maju Jaya')->firstOrFail();

    $master = User::factory()->superAdmin()->create();
    $this->actingAs($master)
        ->get(route('platform.tenants.index'))
        ->assertOk()
        ->assertSee('Menunggu persetujuan');

    $this->actingAs($master)
        ->post(route('platform.tenants.approve', $tenant), ['plan_id' => $this->business->id])
        ->assertRedirect();

    $tenant->refresh();
    expect($tenant->isApproved())->toBeTrue()
        ->and($tenant->approved_by)->toBe($master->id)
        ->and($tenant->is_active)->toBeTrue();
    Mail::assertQueued(TenantApprovedMail::class, fn ($m) => $m->hasTo('budi.maju@gmail.com'));

    $admin = User::where('email', 'budi.maju@gmail.com')->first();
    $this->actingAs($admin)->get(route('registration.status'))->assertRedirect();
});

test('super admin rejects pending tenant with reason', function () {
    $this->post('/register', registrationData());
    $this->post('/register/verify', ['code' => lastOtpCode('budi.maju@gmail.com')]);
    auth()->logout();
    $tenant = Tenant::where('name', 'Toko Maju Jaya')->firstOrFail();
    $master = User::factory()->superAdmin()->create();

    $this->actingAs($master)
        ->post(route('platform.tenants.reject', $tenant), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($master)
        ->post(route('platform.tenants.reject', $tenant), ['reason' => 'Data perusahaan tidak valid.'])
        ->assertRedirect();

    expect($tenant->refresh()->isRejected())->toBeTrue();
    Mail::assertQueued(TenantRejectedMail::class, fn ($m) => $m->hasTo('budi.maju@gmail.com'));

    $admin = User::where('email', 'budi.maju@gmail.com')->first();
    $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('registration.status'));
    $this->actingAs($admin)->get(route('registration.status'))->assertSee('Data perusahaan tidak valid.');
});

test('existing tenants are not affected by approval gate', function () {
    $tenant = Tenant::create(['name' => 'Lama', 'slug' => 'lama', 'is_active' => true]);
    $admin = User::factory()->forTenant($tenant->id)->admin()->create();

    expect($tenant->refresh()->isApproved())->toBeTrue();
    $this->actingAs($admin)->get('/dashboard')->assertOk();
});

test('forgot password via email otp resets password', function () {
    $tenant = Tenant::create(['name' => 'Lama', 'slug' => 'lama', 'is_active' => true]);
    $user = User::factory()->forTenant($tenant->id)->admin()->create(['email' => 'siti@gmail.com']);

    $this->post(route('password.otp.store'), ['email' => 'siti@gmail.com'])
        ->assertRedirect(route('password.otp.verify'));
    $code = lastOtpCode('siti@gmail.com');

    $this->post(route('password.otp.update'), [
        'code' => $code,
        'password' => 'passwordBaru9',
        'password_confirmation' => 'passwordBaru9',
    ])->assertRedirect(route('login'));

    expect(Hash::check('passwordBaru9', $user->refresh()->password))->toBeTrue();
});

test('forgot password gives generic response for unknown email', function () {
    $this->post(route('password.otp.store'), ['email' => 'tidakada@gmail.com'])
        ->assertRedirect(route('password.otp.verify'));

    Mail::assertNothingSent();
});

test('registration can be disabled by config', function () {
    config(['security.registration.enabled' => false]);

    $this->get('/register')->assertNotFound();
});

/** Daftar (paket Business), setujui sebagai Super Admin, kembalikan [tenant, admin, superAdmin]. */
function registerAndApprove(array $overrides = []): array
{
    test()->post('/register', registrationData($overrides));
    test()->post('/register/verify', ['code' => lastOtpCode('budi.maju@gmail.com')]);
    auth()->logout();

    $tenant = Tenant::where('name', 'Toko Maju Jaya')->firstOrFail();
    $master = User::factory()->superAdmin()->create();
    test()->actingAs($master)
        ->post(route('platform.tenants.approve', $tenant), ['plan_id' => $tenant->plan_id])
        ->assertRedirect();

    return [$tenant->refresh(), User::where('email', 'budi.maju@gmail.com')->firstOrFail(), $master];
}

test('registration form offers free trial checked by default', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('name="free_trial" value="1"', false)
        ->assertSee('Coba gratis 7 hari');
});

test('free trial request is kept while pending and shown to super admin', function () {
    $this->post('/register', registrationData(['free_trial' => '1']));
    $this->post('/register/verify', ['code' => lastOtpCode('budi.maju@gmail.com')]);
    auth()->logout();

    $tenant = Tenant::where('name', 'Toko Maju Jaya')->firstOrFail();
    expect($tenant->trial_ends_at)->not->toBeNull()
        ->and($tenant->plan_id)->toBe($this->business->id);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('platform.tenants.show', $tenant))
        ->assertOk()
        ->assertSee('Minta coba gratis 7 hari');
});

test('approving free trial registration starts 7 day trial on chosen plan', function () {
    $this->freezeTime();

    [$tenant, $admin] = registerAndApprove(['free_trial' => '1']);

    expect($tenant->plan_id)->toBe($this->business->id)
        ->and($tenant->trial_ends_at->equalTo(now()->addDays(7)))->toBeTrue()
        ->and($tenant->isTrialExpired())->toBeFalse();
    $this->actingAs($admin)->get('/dashboard')->assertOk();
});

test('registration without free trial is fully active after approval', function () {
    [$tenant, $admin] = registerAndApprove(['free_trial' => '0']);

    expect($tenant->trial_ends_at)->toBeNull();
    $this->travel(30)->days();
    $this->actingAs($admin)->get('/dashboard')->assertOk();
});

test('expired free trial locks features until payment is confirmed', function () {
    [$tenant, $admin, $master] = registerAndApprove(['free_trial' => '1']);

    $this->travel(8)->days();

    $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('registration.status'));
    foreach (['/journals', '/accounts', '/users'] as $url) {
        $this->actingAs($admin)->get($url)->assertRedirect(route('registration.status'));
    }
    $this->actingAs($admin)->getJson('/dashboard/data')->assertForbidden();
    $this->actingAs($admin)->get(route('registration.status'))
        ->assertOk()
        ->assertSee('Masa coba gratis berakhir');

    $this->postJson('/api/v1/auth/token', ['email' => 'budi.maju@gmail.com', 'password' => 'rahasia123'])
        ->assertStatus(422);

    // Admin perusahaan tidak bisa membuka kunci sendiri.
    $this->actingAs($admin)->post(route('platform.tenants.confirm-payment', $tenant))->assertRedirect(route('registration.status'));
    expect($tenant->refresh()->trial_ends_at)->not->toBeNull();

    $this->actingAs($master)
        ->get(route('platform.tenants.show', $tenant))
        ->assertSee('Tandai sudah bayar');
    $this->actingAs($master)
        ->post(route('platform.tenants.confirm-payment', $tenant))
        ->assertRedirect(route('platform.tenants.show', $tenant));

    expect($tenant->refresh()->trial_ends_at)->toBeNull();
    $this->actingAs($admin)->get('/dashboard')->assertOk();
    $this->actingAs($admin)->get(route('registration.status'))->assertRedirect(route('dashboard'));
});

test('trial starts from approval date even when approval is late', function () {
    $this->freezeTime();
    $this->post('/register', registrationData(['free_trial' => '1']));
    $this->post('/register/verify', ['code' => lastOtpCode('budi.maju@gmail.com')]);
    auth()->logout();
    $tenant = Tenant::where('name', 'Toko Maju Jaya')->firstOrFail();

    $this->travel(10)->days();
    $this->actingAs(User::factory()->superAdmin()->create())
        ->post(route('platform.tenants.approve', $tenant), ['plan_id' => $tenant->plan_id]);

    expect($tenant->refresh()->trial_ends_at->equalTo(now()->addDays(7)))->toBeTrue()
        ->and($tenant->isTrialExpired())->toBeFalse();
});
