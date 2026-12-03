<?php

use App\Models\User;
use App\Services\TenantOnboardingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $this->tenant = app(TenantOnboardingService::class)->createTenant([
        'name' => 'Brand Co',
        'slug' => 'brand-co',
        'plan_id' => null,
        'admin_name' => 'Brand Admin',
        'admin_email' => 'admin@brand.test',
        'admin_password' => 'Password#123',
    ]);

    $this->admin = User::where('email', 'admin@brand.test')->first();
    $this->operator = User::factory()->forTenant($this->tenant->id)->owner()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
});

test('admin perusahaan can view company profile page', function () {
    $this->actingAs($this->admin)
        ->get('/settings/branding')
        ->assertOk()
        ->assertSee('Profil Perusahaan');
});

test('admin tenant can update company name', function () {
    $this->actingAs($this->admin)
        ->put('/settings/branding', [
            'company_name' => 'PT Maju Bersama',
        ])
        ->assertRedirect(route('settings.branding'))
        ->assertSessionHas('success');

    expect($this->tenant->fresh()->company_name)->toBe('PT Maju Bersama');
});

test('admin tenant can upload logo', function () {
    $logo = UploadedFile::fake()->image('logo.png', 200, 200);

    $this->actingAs($this->admin)
        ->put('/settings/branding', [
            'logo' => $logo,
        ])
        ->assertRedirect(route('settings.branding'));

    $tenant = $this->tenant->fresh();
    expect($tenant->logo)->not->toBeNull();
    Storage::disk('public')->assertExists($tenant->logo);
});

test('admin tenant can remove logo', function () {
    // Upload dulu
    $logo = UploadedFile::fake()->image('logo.png', 200, 200);
    $this->actingAs($this->admin)->put('/settings/branding', ['logo' => $logo]);

    $oldPath = $this->tenant->fresh()->logo;
    expect($oldPath)->not->toBeNull();

    // Hapus logo
    $this->actingAs($this->admin)
        ->put('/settings/branding', ['remove_logo' => '1'])
        ->assertRedirect(route('settings.branding'));

    expect($this->tenant->fresh()->logo)->toBeNull();
    Storage::disk('public')->assertMissing($oldPath);
});

test('operator cannot access branding page', function () {
    $this->actingAs($this->operator)
        ->get('/settings/branding')
        ->assertForbidden();
});

test('super admin without tenant context is sent to choose a company first (FIN-014)', function () {
    $this->actingAs($this->superAdmin)
        ->get('/settings/branding')
        ->assertRedirect(route('platform.tenants.index'))
        ->assertSessionHas('warning');
});
