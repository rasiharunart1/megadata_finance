<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('halaman 404 kustom tampil saat route tidak ditemukan oleh tamu (guest)', function () {
    $response = $this->get('/halaman-yang-pasti-tidak-ada-'.uniqid());

    $response->assertStatus(404);
    $response->assertSee('404');
    $response->assertSee('Halaman Tidak Ditemukan');
    $response->assertSee('Masuk ke Akun (Login)');
});

test('halaman 404 kustom menampilkan tombol kembali ke dashboard saat pengguna login', function () {
    $tenant = Tenant::create([
        'name' => 'PT Megadata Solusindo',
        'slug' => 'megadata-solusindo',
        'is_active' => true,
    ]);

    $user = User::create([
        'name' => 'Staff Megadata',
        'email' => 'staff@megadata.local',
        'password' => bcrypt('password123'),
        'role' => 'owner',
        'tenant_id' => $tenant->id,
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->get('/halaman-yang-pasti-tidak-ada-'.uniqid());

    $response->assertStatus(404);
    $response->assertSee('404');
    $response->assertSee('Halaman Tidak Ditemukan');
    $response->assertSee('Kembali ke Dashboard');
});

test('halaman 403 kustom tampil saat akses dilarang', function () {
    $tenant = Tenant::create([
        'name' => 'PT Solusi Network',
        'slug' => 'solusi-net',
        'is_active' => true,
    ]);

    $operator = User::create([
        'name' => 'Operator Staff',
        'email' => 'op-err@test.local',
        'password' => bcrypt('password123'),
        'role' => 'owner',
        'tenant_id' => $tenant->id,
        'is_active' => true,
    ]);

    // Operator mencoba akses route admin (/users)
    $response = $this->actingAs($operator)->get('/users');

    $response->assertStatus(403);
    $response->assertSee('403');
    $response->assertSee('Akses Ditolak');
    $response->assertSee('Anda tidak memiliki akses ke halaman ini.');
});

test('semua template halaman error kustom dapat dirender tanpa error', function (string $code, string $expectedText) {
    $response = $this->get("/errors/{$code}");

    $response->assertStatus((int) $code);
    $response->assertSee($code);
    $response->assertSee($expectedText);
})->with([
    ['400', 'Permintaan Tidak Valid'],
    ['401', 'Autentikasi Diperlukan'],
    ['402', 'Langganan / Kuota Diperlukan'],
    ['403', 'Akses Ditolak'],
    ['404', 'Halaman Tidak Ditemukan'],
    ['419', 'Sesi Kedaluwarsa'],
    ['429', 'Terlalu Banyak Permintaan'],
    ['500', 'Terjadi Kesalahan Server'],
    ['503', 'Layanan Sedang Pemeliharaan'],
]);

test('halaman error menampilkan branding tenant jika dalam konteks tenant', function () {
    $tenant = Tenant::create([
        'name' => 'PT Citra Fiber Indonesia',
        'company_name' => 'Citra Fiber Net',
        'slug' => 'citra-fiber',
        'is_active' => true,
    ]);

    $admin = User::create([
        'name' => 'Admin Citra',
        'email' => 'admin@citra.local',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'tenant_id' => $tenant->id,
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)->get('/halaman-tidak-ada-tenant');

    $response->assertStatus(404);
    $response->assertSee('Citra Fiber Net');
});

test('parameter ID model wajib angka sehingga ID bukan angka menghasilkan 404, bukan error 500 PostgreSQL', function () {
    // Di PostgreSQL, /journals/abc gagal casting bigint (SQLSTATE 22P02) bila route tidak dibatasi angka.
    foreach (['journals/{journal}', 'invoices/{invoice}', 'accounts/{account}/edit', 'api/v1/journals/{journal}', 'platform/tenants/{tenant}'] as $uri) {
        $route = collect(Route::getRoutes()->getRoutes())->first(fn ($r) => $r->uri() === $uri);

        expect($route)->not->toBeNull()
            ->and(array_values($route->wheres))->toContain('[0-9]+');
    }

    $tenant = Tenant::create(['name' => 'PT Uji', 'slug' => 'pt-uji', 'is_active' => true]);
    $admin = User::factory()->admin()->forTenant($tenant->id)->create();

    $this->actingAs($admin)->get('/journals/abc')->assertNotFound();
    $this->actingAs($admin)->get('/accounts/abc/edit')->assertNotFound();
});
