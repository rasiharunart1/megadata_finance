<?php

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Route;

/**
 * Dengan RLS aktif, setiap tulis ke tabel bertenant butuh konteks yang benar. Middleware memasang konteks
 * di awal request (saat pengguna masih tamu), jadi login di tengah request harus memasang ulang konteks.
 */
test('web login switches the tenant context to the user so the login log belongs to their company', function () {
    $tenant = Tenant::create(['name' => 'PT Login', 'slug' => 'pt-login', 'is_active' => true]);
    $user = User::factory()->forTenant($tenant->id)->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

    expect(TenantContext::id())->toBe($tenant->id)
        ->and(TenantContext::hasPlatformAccess())->toBeFalse();

    $log = Activity::withoutGlobalScopes()->where('description', 'Login web berhasil')->sole();
    expect($log->tenant_id)->toBe($tenant->id);
});

test('super admin web login gets platform access for the login log', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->post('/login', ['email' => $superAdmin->email, 'password' => 'password'])->assertRedirect();

    expect(TenantContext::hasPlatformAccess())->toBeTrue()
        ->and(TenantContext::id())->toBeNull();

    $log = Activity::withoutGlobalScopes()->where('description', 'Login web berhasil')->sole();
    expect($log->tenant_id)->toBeNull()->and($log->is_platform)->toBeTrue();
});

test('api token login log belongs to the user company', function () {
    $tenant = Tenant::create(['name' => 'PT Api', 'slug' => 'pt-api', 'is_active' => true]);
    $user = User::factory()->forTenant($tenant->id)->create();

    $this->postJson('/api/v1/auth/token', ['email' => $user->email, 'password' => 'password'])->assertCreated();

    $log = Activity::withoutGlobalScopes()->where('description', 'Login API (token dibuat)')->sole();
    expect($log->tenant_id)->toBe($tenant->id)
        ->and(TenantContext::id())->toBeNull();
});

test('runAs restores the previous context afterwards', function () {
    $tenant = Tenant::create(['name' => 'PT RunAs', 'slug' => 'pt-runas', 'is_active' => true]);
    $user = User::factory()->forTenant($tenant->id)->create();

    $platformAccessBefore = TenantContext::hasPlatformAccess();

    $seen = TenantContext::runAs($user, fn () => [TenantContext::id(), TenantContext::hasPlatformAccess()]);

    expect($seen)->toBe([$tenant->id, false])
        ->and(TenantContext::id())->toBeNull()
        ->and(TenantContext::hasPlatformAccess())->toBe($platformAccessBefore);
});

test('a server error page does not show the internal exception message outside debug mode', function () {
    config(['app.debug' => false]);
    Route::get('/__boom', fn () => throw new RuntimeException('SQLSTATE[42501] secret host detail'));

    $this->get('/__boom')
        ->assertStatus(500)
        ->assertDontSee('SQLSTATE')
        ->assertDontSee('secret host detail');
});

test('a 4xx page still shows the intentional abort message', function () {
    Route::get('/__forbidden', fn () => abort(403, 'Hanya admin perusahaan yang boleh membuka halaman ini.'));

    $this->get('/__forbidden')
        ->assertForbidden()
        ->assertSee('Hanya admin perusahaan yang boleh membuka halaman ini.');
});
