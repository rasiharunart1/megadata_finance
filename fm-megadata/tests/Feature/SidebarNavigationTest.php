<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('sidebar groups the menu into collapsible dropdowns', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('class="nav-group"', false)
        ->assertSee('nav-group-btn', false)
        ->assertSee('aria-controls="nav-transaksi"', false)
        ->assertSee('aria-controls="nav-laporan"', false)
        ->assertSee('aria-controls="nav-master"', false)
        ->assertSee('aria-controls="nav-administrasi"', false)
        ->assertSee('Chart of Accounts')
        ->assertSee('Pejabat TTD');
});

test('owner does not get the administration group', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get('/dashboard')
        ->assertOk()
        ->assertSee('aria-controls="nav-laporan"', false)
        ->assertDontSee('aria-controls="nav-administrasi"', false)
        ->assertDontSee('Pejabat TTD');
});

test('super admin sees the platform group and company admin does not', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    foreach (['/platform', '/platform/tenants'] as $path) {
        $this->actingAs($superAdmin)->get($path)
            ->assertOk()
            ->assertSee('aria-controls="nav-platform"', false)
            ->assertSee('Paket Langganan');
    }

    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
        ->assertOk()
        ->assertDontSee('aria-controls="nav-platform"', false);
});

test('the group that contains the current page is forced open', function () {
    $admin = User::factory()->admin()->create();

    // Halaman Chart of Accounts berada di grup Master Data: status awal langsung true.
    $html = $this->actingAs($admin)->get('/accounts')->assertOk()->getContent();

    expect($html)->toMatch('/aria-controls="nav-master"/')
        ->and($html)->toContain('if (true) { return true; }');
});

test('sidebar no longer shows removed features', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Rekonsiliasi')
        ->assertDontSee('Vendor')
        ->assertDontSee('Panduan')
        ->assertDontSee('aria-controls="nav-bantuan"', false);
});

test('the user guide page is removed so the system architecture is not exposed', function () {
    $this->get('/docs')->assertNotFound();
    $this->actingAs(User::factory()->admin()->create())->get('/docs')->assertNotFound();
    $this->actingAs(User::factory()->superAdmin()->create())->get('/docs')->assertNotFound();

    expect(Route::has('docs.index'))->toBeFalse()
        ->and(file_exists(resource_path('views/docs/index.blade.php')))->toBeFalse()
        ->and(file_exists(app_path('Http/Controllers/DocsController.php')))->toBeFalse();
});

test('error pages no longer link to a system guide', function () {
    $this->actingAs(User::factory()->owner()->create())->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertDontSee('Panduan Sistem');

    $this->get('/errors/404')->assertDontSee('Panduan Sistem');
});
