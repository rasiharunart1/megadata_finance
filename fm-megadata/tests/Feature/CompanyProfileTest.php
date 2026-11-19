<?php

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantOnboardingService;

beforeEach(function () {
    $this->tenant = app(TenantOnboardingService::class)->createTenant([
        'name' => 'Profil Co',
        'slug' => 'profil-co',
        'plan_id' => null,
        'admin_name' => 'Profil Admin',
        'admin_email' => 'admin@profil.test',
        'admin_password' => 'Password#123',
    ]);

    $this->admin = User::where('email', 'admin@profil.test')->first();
    $this->owner = User::factory()->forTenant($this->tenant->id)->owner()->create();
    $this->master = User::factory()->superAdmin()->create();
});

test('admin saves address and map coordinates in the company profile', function () {
    $this->actingAs($this->admin)->put('/settings/branding', [
        'company_name' => 'PT Profil Maju',
        'address' => 'Jl. Merdeka No. 10, Desa Sukamaju',
        'city' => 'Bandung',
        'latitude' => '-6.9147440',
        'longitude' => '107.6098100',
        'contact_email' => 'info@profil.test',
        'contact_phone' => '081234567890',
    ])->assertRedirect(route('settings.branding'));

    $tenant = $this->tenant->fresh();
    expect($tenant->address)->toBe('Jl. Merdeka No. 10, Desa Sukamaju')
        ->and($tenant->city)->toBe('Bandung')
        ->and($tenant->latitude)->toBe(-6.914744)
        ->and($tenant->longitude)->toBe(107.60981)
        ->and($tenant->contact_phone)->toBe('081234567890')
        ->and($tenant->hasLocation())->toBeTrue();
});

test('coordinates outside valid range are rejected', function () {
    $this->actingAs($this->admin)->put('/settings/branding', [
        'latitude' => '123.5',
        'longitude' => '-200',
    ])->assertSessionHasErrors(['latitude', 'longitude']);
});

test('owner cannot edit the company profile', function () {
    $this->actingAs($this->owner)->put('/settings/branding', ['address' => 'Coba ubah'])->assertForbidden();

    expect($this->tenant->fresh()->address)->toBeNull();
});

test('platform dashboard map lists only companies that have coordinates', function () {
    $this->tenant->update(['address' => 'Jl. Peta 1', 'city' => 'Surabaya', 'latitude' => -7.25, 'longitude' => 112.75]);
    Tenant::create(['name' => 'Tanpa Lokasi', 'slug' => 'tanpa-lokasi', 'is_active' => true]);

    $response = $this->actingAs($this->master)->get('/platform');

    $response->assertOk()
        ->assertSee('Peta Lokasi Perusahaan')
        ->assertSee('1 dari 2 perusahaan memiliki koordinat.')
        ->assertSee('Jl. Peta 1')
        ->assertSee('leaflet@1.9.4', false);

    $companies = $response->viewData('mapCompanies');
    expect($companies)->toHaveCount(1)
        ->and($companies->first()['latitude'])->toBe(-7.25);
});

test('super admin can set company location when creating a company', function () {
    $this->actingAs($this->master)->post('/platform/tenants', [
        'name' => 'Perusahaan Baru',
        'address' => 'Jl. Baru 5',
        'city' => 'Medan',
        'latitude' => '3.5951956',
        'longitude' => '98.6722227',
        'admin_name' => 'Admin Baru',
        'admin_email' => 'admin@baru.test',
        'admin_password' => 'Password#123',
    ])->assertRedirect();

    $created = Tenant::where('name', 'Perusahaan Baru')->first();
    expect($created)->not->toBeNull()
        ->and($created->city)->toBe('Medan')
        ->and($created->hasLocation())->toBeTrue();
});

test('platform pages use the company wording instead of tenant', function () {
    $this->actingAs($this->master)->get('/platform/tenants')
        ->assertOk()
        ->assertSee('Daftar Perusahaan')
        ->assertDontSee('Daftar Tenant');
});
