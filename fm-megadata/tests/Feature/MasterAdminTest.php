<?php

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantOnboardingService;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->superAdmin = User::factory()->superAdmin()->create();
});

test('super admin (SaaS) can access platform dashboard', function () {
    $response = $this->actingAs($this->superAdmin)->get('/platform');

    $response->assertOk();
    $response->assertViewIs('platform.dashboard');
});

test('tenant admin cannot access platform routes', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/platform');

    $response->assertForbidden();
});

test('super admin without context is redirected from app dashboard', function () {
    $response = $this->actingAs($this->superAdmin)->get('/dashboard');

    $response->assertRedirect(route('platform.dashboard'));
});

test('super admin can switch into tenant and back', function () {
    $tenant = Tenant::create([
        'name' => 'Switch Test',
        'slug' => 'switch-test',
        'is_active' => true,
    ]);

    // Masuk ke tenant
    $response = $this->actingAs($this->superAdmin)->post("/platform/tenants/{$tenant->id}/switch");
    $response->assertRedirect(route('dashboard'));
    expect(session('tenant_context_id'))->toBe($tenant->id);

    // Dashboard app sekarang bisa diakses (ada context)
    $response = $this->actingAs($this->superAdmin)->get('/dashboard');
    $response->assertOk();

    // Keluar dari tenant
    $response = $this->actingAs($this->superAdmin)->post('/platform/exit');
    $response->assertRedirect(route('platform.dashboard'));
    expect(session('tenant_context_id'))->toBeNull();
});

test('suspended tenant user cannot login to app', function () {
    $tenant = Tenant::create([
        'name' => 'Suspended Co',
        'slug' => 'suspended-co',
        'is_active' => false,
    ]);
    $user = User::factory()->forTenant($tenant->id)->admin()->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertForbidden();
});

test('onboarding service creates complete tenant', function () {
    $service = app(TenantOnboardingService::class);

    $tenant = $service->createTenant([
        'name' => 'Onboard Co',
        'slug' => 'onboard-co',
        'plan_id' => null,
        'admin_name' => 'Onboard Admin',
        'admin_email' => 'onboard@test.local',
        'admin_password' => 'Password#123',
    ]);

    expect($tenant)->toBeInstanceOf(Tenant::class);
    expect($tenant->slug)->toBe('onboard-co');

    $admin = User::where('email', 'onboard@test.local')->first();
    expect($admin)->not->toBeNull();
    expect($admin->role)->toBe('admin');
    expect($admin->tenant_id)->toBe($tenant->id);
    expect(Hash::check('Password#123', $admin->password))->toBeTrue();

    // CoA kosong — setiap tenant mengisi sendiri
    expect(\App\Models\Account::where('tenant_id', $tenant->id)->count())->toBe(0);

    // Template jurnal kosong — butuh CoA dulu
    expect(\App\Models\JournalTemplate::where('tenant_id', $tenant->id)->count())->toBe(0);

    // PPN tax rate terisi
    expect(\App\Models\TaxRate::where('tenant_id', $tenant->id)->count())->toBeGreaterThan(0);

    // Periode berjalan terisi
    expect(\App\Models\Period::where('tenant_id', $tenant->id)->count())->toBe(1);
});
