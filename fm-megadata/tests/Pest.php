<?php

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => TenantContext::forget())
    ->afterEach(fn () => TenantContext::forget())
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Super Admin wajib "masuk" ke satu perusahaan sebelum membuka data keuangan (FIN-014, middleware `company`).
 * Membuat perusahaan uji, menjadikannya konteks aktif (data yang dibuat sesudahnya milik perusahaan itu),
 * dan menyimpan pilihan perusahaan di session untuk request berikutnya dalam test yang sama.
 */
function enterCompanyAsSuperAdmin(): Tenant
{
    $tenant = Tenant::create([
        'name' => 'Perusahaan Uji',
        'slug' => 'uji-'.Str::lower(Str::random(8)),
        'is_active' => true,
    ]);
    TenantContext::set($tenant->id);
    test()->withSession(['tenant_context_id' => $tenant->id]);

    return $tenant;
}
