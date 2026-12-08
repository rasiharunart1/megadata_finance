<?php

use App\Models\Account;
use App\Models\CashFlowCode;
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

test('create company form shows the map picker, split address fields and plan cards', function () {
    $this->actingAs($this->master)->get('/platform/tenants/create')
        ->assertOk()
        ->assertSee('data-location-picker', false)
        ->assertSee('data-lp-map', false)
        ->assertSee('js/location-picker.js', false)
        ->assertSee('leaflet@1.9.4', false)
        ->assertSee('name="province"', false)
        ->assertSee('name="postal_code"', false)
        ->assertSee('Cari lokasi di peta')
        ->assertSee('Paket Langganan')
        ->assertSee('Buat acak');
});

test('super admin saves province and postal code when creating and editing a company', function () {
    $this->actingAs($this->master)->post('/platform/tenants', [
        'name' => 'Perusahaan Peta',
        'address' => 'Jl. Jenderal Sudirman 1',
        'city' => 'Banyumas',
        'province' => 'Jawa Tengah',
        'postal_code' => '53111',
        'latitude' => '-7.4243',
        'longitude' => '109.2394',
        'admin_name' => 'Admin Peta',
        'admin_email' => 'admin@peta.test',
        'admin_password' => 'Password#123',
    ])->assertRedirect();

    $company = Tenant::where('name', 'Perusahaan Peta')->firstOrFail();
    expect($company->province)->toBe('Jawa Tengah')
        ->and($company->postal_code)->toBe('53111');

    $this->actingAs($this->master)->put("/platform/tenants/{$company->id}", [
        'name' => 'Perusahaan Peta',
        'company_name' => 'Peta Digital',
        'province' => 'Jawa Barat',
        'postal_code' => '40111',
        'city' => 'Bandung',
        'latitude' => '-6.9147',
        'longitude' => '107.6098',
    ])->assertRedirect(route('platform.tenants.show', $company));

    $company->refresh();
    expect($company->company_name)->toBe('Peta Digital')
        ->and($company->province)->toBe('Jawa Barat')
        ->and($company->postal_code)->toBe('40111')
        ->and($company->city)->toBe('Bandung');
});

test('edit company form is prefilled with the saved location', function () {
    $this->tenant->update(['address' => 'Jl. Contoh 9', 'city' => 'Solo', 'province' => 'Jawa Tengah', 'postal_code' => '57111', 'latitude' => -7.5561, 'longitude' => 110.8316]);

    $this->actingAs($this->master)->get("/platform/tenants/{$this->tenant->id}/edit")
        ->assertOk()
        ->assertSee('Jl. Contoh 9')
        ->assertSee('value="Solo"', false)
        ->assertSee('value="57111"', false)
        ->assertSee('value="-7.5561"', false)
        ->assertSee('Zona Berbahaya');
});

test('invalid postal code is rejected', function () {
    $this->actingAs($this->admin)->put('/settings/branding', ['postal_code' => '<script>'])
        ->assertSessionHasErrors('postal_code');
});

test('company profile page also offers the map picker', function () {
    $this->actingAs($this->admin)->get('/settings/branding')
        ->assertOk()
        ->assertSee('data-lp-map', false)
        ->assertSee('name="province"', false);
});

test('platform form classes are styled', function () {
    $css = collect(glob(public_path('build/assets/*.css')))->map(fn ($f) => file_get_contents($f))->implode('');

    if ($css === '') {
        $this->markTestSkipped('Asset belum di-build.');
    }

    expect($css)->toContain('.form-input')->and($css)->toContain('.form-label')->and($css)->toContain('.form-error');
});

test('membuat perusahaan baru tidak memasang COA otomatis, walau field lama coa_template dikirim', function () {
    $this->actingAs($this->master)->get('/platform/tenants/create')
        ->assertOk()
        ->assertDontSee('name="coa_template"', false);

    $this->actingAs($this->master)->post('/platform/tenants', [
        'name' => 'Perusahaan Tanpa COA',
        'admin_name' => 'Admin Tanpa COA',
        'admin_email' => 'admin@tanpa-coa.test',
        'admin_password' => 'Password#123',
        'coa_template' => '1',
    ])->assertRedirect();

    $created = Tenant::where('name', 'Perusahaan Tanpa COA')->firstOrFail();

    expect(Account::withoutGlobalScopes()->where('tenant_id', $created->id)->count())->toBe(0)
        ->and(CashFlowCode::withoutGlobalScopes()->where('tenant_id', $created->id)->count())->toBeGreaterThan(0);
});
