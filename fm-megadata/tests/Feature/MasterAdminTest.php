<?php

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantOnboardingService;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->masterAdmin = User::factory()->masterAdmin()->create();
});

test('master admin can access platform dashboard', function () {
    $response = $this->actingAs($this->masterAdmin)->get('/platform');

    $response->assertOk();
    $response->assertViewIs('platform.dashboard');
});

test('super admin cannot access platform routes', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->get('/platform');

    $response->assertForbidden();
});

test('master admin without context is redirected from app dashboard', function () {
    $response = $this->actingAs($this->masterAdmin)->get('/dashboard');

    $response->assertRedirect(route('platform.dashboard'));
});

test('master admin can switch into tenant and back', function () {
    $tenant = Tenant::create([
        'name' => 'Switch Test',
        'slug' => 'switch-test',
        'is_active' => true,
    ]);

    // Masuk ke tenant
    $response = $this->actingAs($this->masterAdmin)->post("/platform/tenants/{$tenant->id}/switch");
    $response->assertRedirect(route('dashboard'));
    expect(session('tenant_context_id'))->toBe($tenant->id);

    // Dashboard app sekarang bisa diakses (ada context)
    $response = $this->actingAs($this->masterAdmin)->get('/dashboard');
    $response->assertOk();

    // Keluar dari tenant
    $response = $this->actingAs($this->masterAdmin)->post('/platform/exit');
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
    expect($admin->role)->toBe('super_admin');
    expect($admin->tenant_id)->toBe($tenant->id);
    expect(Hash::check('Password#123', $admin->password))->toBeTrue();

    // CoA terisi
    expect(\App\Models\Account::where('tenant_id', $tenant->id)->count())->toBeGreaterThan(20);

    // PPN tax rate terisi
    expect(\App\Models\TaxRate::where('tenant_id', $tenant->id)->count())->toBeGreaterThan(0);

    // Template jurnal terisi
    expect(\App\Models\JournalTemplate::where('tenant_id', $tenant->id)->count())->toBe(5);

    // Periode berjalan terisi
    expect(\App\Models\Period::where('tenant_id', $tenant->id)->count())->toBe(1);
});
