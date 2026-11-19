<?php

use App\Models\User;
use App\Support\RowLevelSecurity;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

// Pembuktian perilaku database sesungguhnya (role non-superuser, INSERT/UPDATE/DELETE lintas tenant ditolak,
// bypass platform, reset di akhir request) dijalankan terhadap PostgreSQL sementara saat fitur ini dibuat.
// Tes di bawah memastikan logika yang tidak bergantung pada PostgreSQL tetap benar dan aman di semua lingkungan.

test('enable statements force row level security and deny by default without context', function () {
    $sql = implode("\n", RowLevelSecurity::enableStatements('journals'));

    expect($sql)->toContain('ENABLE ROW LEVEL SECURITY')
        ->and($sql)->toContain('FORCE ROW LEVEL SECURITY')
        ->and($sql)->toContain('CREATE POLICY tenant_isolation ON "journals"')
        ->and($sql)->toContain("current_setting('app.tenant_id', true)")
        ->and($sql)->toContain("current_setting('app.rls_bypass', true) = 'on'")
        // USING dan WITH CHECK sama: baris lintas tenant tidak bisa dibaca maupun ditulis
        ->and(substr_count($sql, "tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint"))->toBe(2);
});

test('disable statements remove the policy and release the table', function () {
    $sql = implode("\n", RowLevelSecurity::disableStatements('journals'));

    expect($sql)->toContain('DROP POLICY IF EXISTS tenant_isolation')
        ->and($sql)->toContain('NO FORCE ROW LEVEL SECURITY')
        ->and($sql)->toContain('DISABLE ROW LEVEL SECURITY');
});

test('the users table is excluded from rls because login reads it before the company is known', function () {
    expect(config('security.rls.excluded_tables'))->toContain('users');
});

test('rls is off by default and the tenant context never touches the database then', function () {
    expect(config('security.rls.enabled'))->toBeFalse();

    DB::enableQueryLog();
    DB::flushQueryLog();

    TenantContext::set(7);
    TenantContext::allowPlatformAccess(true);
    TenantContext::forget();
    TenantContext::reset();

    expect(DB::getQueryLog())->toBeEmpty();
});

test('tenant context state follows set forget and reset', function () {
    TenantContext::set(12);
    expect(TenantContext::id())->toBe(12);

    TenantContext::forget();
    expect(TenantContext::id())->toBeNull();

    TenantContext::set(5);
    TenantContext::reset();
    expect(TenantContext::id())->toBeNull();
});

test('rls commands refuse to run on a database other than postgresql', function () {
    $this->artisan('rls:enable')->assertExitCode(1);
    $this->artisan('rls:disable')->assertExitCode(1);
    $this->artisan('rls:check')->assertExitCode(0);
});

test('requests behave normally when rls is switched on for a non postgres connection', function () {
    config(['security.rls.enabled' => true]);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    $this->actingAs($admin)->get('/accounts')->assertOk();
});

test('the role setup script documents separate owner and app roles without superuser rights', function () {
    $sql = file_get_contents(base_path('tools/ops/postgres-roles.sql'));

    expect($sql)->toContain('CREATE ROLE fm_app')
        ->and($sql)->toContain('NOSUPERUSER NOBYPASSRLS')
        ->and($sql)->toContain('CREATE ROLE fm_owner')
        ->and($sql)->not->toMatch('/CREATE ROLE fm_app[^;]*\bSUPERUSER\b(?<!NO)/');
});
