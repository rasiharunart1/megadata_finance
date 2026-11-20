<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Journal;
use App\Models\Period;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->plan = Plan::create([
        'name' => 'Test Plan',
        'slug' => 'test-plan',
        'max_users' => 5,
        'max_journals_per_month' => 10,
        'price_monthly' => 100000,
        'is_active' => true,
    ]);

    $this->tenantA = Tenant::create([
        'name' => 'Tenant A',
        'slug' => 'tenant-a',
        'plan_id' => $this->plan->id,
        'is_active' => true,
    ]);

    $this->tenantB = Tenant::create([
        'name' => 'Tenant B',
        'slug' => 'tenant-b',
        'plan_id' => $this->plan->id,
        'is_active' => true,
    ]);

    $this->adminA = User::factory()->forTenant($this->tenantA->id)->admin()->create();
    $this->adminB = User::factory()->forTenant($this->tenantB->id)->admin()->create();
});

test('tenant scope isolates data between tenants', function () {
    TenantContext::set($this->tenantA->id);

    $periodA = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $accountA = Account::create([
        'code' => '1010', 'name' => 'Kas A', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);

    TenantContext::set($this->tenantB->id);

    $periodB = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $accountB = Account::create([
        'code' => '1010', 'name' => 'Kas B', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);

    // Tenant A hanya melihat data miliknya
    expect(Period::count())->toBe(1);
    expect(Account::count())->toBe(1);
    expect(Account::first()->name)->toBe('Kas B');

    TenantContext::set($this->tenantA->id);
    expect(Account::first()->name)->toBe('Kas A');

    TenantContext::forget();
});

test('creating model auto-assigns tenant id from context', function () {
    TenantContext::set($this->tenantA->id);

    $account = Account::create([
        'code' => '1010', 'name' => 'Kas Auto', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);

    expect($account->tenant_id)->toBe($this->tenantA->id);

    TenantContext::forget();
});

test('null context sees all data (backward compat for tests)', function () {
    TenantContext::set($this->tenantA->id);
    Account::create([
        'code' => '1010', 'name' => 'Kas A', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    TenantContext::set($this->tenantB->id);
    Account::create([
        'code' => '1010', 'name' => 'Kas B', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    TenantContext::forget();

    expect(Account::count())->toBe(2);
});

test('user of tenant A cannot access tenant B journal', function () {
    TenantContext::set($this->tenantB->id);
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'draft',
        'description' => 'B secret',
        'total_debit' => 0,
        'total_credit' => 0,
        'created_by' => $this->adminB->id,
    ]);
    TenantContext::forget();

    // Admin A login → middleware set context ke tenant A.
    // Journal tenant B tidak ada dalam scope → 404 (tidak bocor keberadaannya).
    $response = $this->actingAs($this->adminA)->get("/journals/{$journal->id}");

    $response->assertNotFound();
});

test('activity_logs_are_tenant_scoped', function () {
    TenantContext::set($this->tenantA->id);

    activity('jurnal')
        ->causedBy($this->adminA)
        ->log('Aktivitas rahasia tenant A');

    TenantContext::forget();

    expect(Activity::count())->toBe(1);

    TenantContext::set($this->tenantB->id);
    expect(Activity::count())->toBe(0);

    TenantContext::set($this->tenantA->id);
    expect(Activity::count())->toBe(1);
    expect(Activity::first()->description)->toBe('Aktivitas rahasia tenant A');

    TenantContext::forget();
});

test('platform tenant list shows the real user count per company', function () {
    User::factory()->admin()->create(['tenant_id' => $this->tenantA->id]);
    User::factory()->owner()->create(['tenant_id' => $this->tenantA->id]);
    User::factory()->admin()->create(['tenant_id' => $this->tenantB->id]);

    $response = $this->actingAs(User::factory()->superAdmin()->create())->get('/platform/tenants')->assertOk();

    $counts = $response->viewData('tenants')->getCollection()->pluck('users_count', 'slug');
    $expectedA = DB::table('users')->where('tenant_id', $this->tenantA->id)->count();
    $expectedB = DB::table('users')->where('tenant_id', $this->tenantB->id)->count();

    expect($expectedA)->toBeGreaterThanOrEqual(2)
        ->and($counts['tenant-a'])->toBe($expectedA)
        ->and($counts['tenant-b'])->toBe($expectedB);
});
