<?php

use App\Models\Account;
use App\Models\Asset;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\JournalTemplate;
use App\Models\Period;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantOnboardingService;
use App\Services\TenantResetService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->masterAdmin = User::factory()->masterAdmin()->create();

    // Tenant lengkap dengan data + user super admin.
    $this->tenant = app(TenantOnboardingService::class)->createTenant([
        'name' => 'Reset Co',
        'slug' => 'reset-co',
        'plan_id' => null,
        'admin_name' => 'Old Admin',
        'admin_email' => 'old@reset.test',
        'admin_password' => 'OldPass#123',
    ]);

    $this->superAdmin = User::where('email', 'old@reset.test')->first();

    // Data transaksi tambahan supaya wipe teruji. Context harus di-set
    // manual karena seedDefaults() selalu forget() di akhir.
    TenantContext::set($this->tenant->id);

    $this->period = Period::where('tenant_id', $this->tenant->id)->first();
    $cash = Account::where('tenant_id', $this->tenant->id)->where('code', '1-10001')->first();
    $income = Account::where('tenant_id', $this->tenant->id)->where('code', '4-40101')->first();

    $journal = Journal::create([
        'journal_no' => 'RESET-001',
        'transaction_date' => now()->toDateString(),
        'type' => 'umum',
        'description' => 'Jurnal uji reset',
        'status' => 'approved',
        'period_id' => $this->period->id,
        'created_by' => $this->superAdmin->id,
        'approved_by' => $this->superAdmin->id,
    ]);

    JournalLine::create([
        'journal_id' => $journal->id,
        'account_id' => $cash->id,
        'debit' => 500000,
        'credit' => 0,
        'description' => 'Kas masuk',
        'line_order' => 1,
    ]);
    JournalLine::create([
        'journal_id' => $journal->id,
        'account_id' => $income->id,
        'debit' => 0,
        'credit' => 500000,
        'description' => 'Pendapatan',
        'line_order' => 2,
    ]);

    Asset::create([
        'code' => 'AST-RESET-1',
        'name' => 'Router Uji',
        'quantity' => 1,
        'unit' => 'unit',
        'unit_price' => 1000000,
        'acquisition_cost' => 1000000,
        'acquisition_date' => now()->toDateString(),
        'useful_life_months' => 48,
        'method' => 'straight_line',
        'asset_account_id' => $cash->id,
        'accumulated_depreciation_account_id' => $cash->id,
        'expense_account_id' => $income->id,
        'is_active' => true,
    ]);
});

test('reset service wipes data, creates backup, and re-seeds defaults', function () {
    $service = app(TenantResetService::class);

    $result = $service->reset($this->tenant, [
        'admin_name' => 'New Admin',
        'admin_email' => 'new@reset.test',
        'admin_password' => 'NewPass#123',
    ], $this->masterAdmin);

    // Backup file dibuat dan berisi data lama.
    Storage::disk('local')->assertExists($result['backup']['path']);
    $json = json_decode(Storage::disk('local')->get($result['backup']['path']), true);
    expect($json['meta']['tenant_id'])->toBe($this->tenant->id);
    expect($json['tables']['journals']['count'])->toBe(1);
    expect($json['tables']['journal_lines']['count'])->toBe(2);
    expect($json['tables']['assets']['count'])->toBe(1);

    // Data lama ter-wipe.
    expect(Journal::count())->toBe(0);
    expect(JournalLine::count())->toBe(0);
    expect(Asset::where('tenant_id', $this->tenant->id)->count())->toBe(0);
    expect(User::where('email', 'old@reset.test')->exists())->toBeFalse();

    // Re-seed lengkap.
    expect(Account::where('tenant_id', $this->tenant->id)->count())->toBeGreaterThan(20);
    expect(TaxRate::where('tenant_id', $this->tenant->id)->count())->toBeGreaterThan(0);
    expect(JournalTemplate::where('tenant_id', $this->tenant->id)->count())->toBe(5);
    expect(Period::where('tenant_id', $this->tenant->id)->count())->toBe(1);

    // Super admin baru bisa dipakai.
    $newAdmin = User::where('email', 'new@reset.test')->first();
    expect($newAdmin)->not->toBeNull();
    expect($newAdmin->role)->toBe('super_admin');
    expect($newAdmin->tenant_id)->toBe($this->tenant->id);
    expect(Hash::check('NewPass#123', $newAdmin->password))->toBeTrue();

    // Audit log tercatat setelah reset.
    expect(\Spatie\Activitylog\Models\Activity::where('description', 'like', '%direset%')->exists())->toBeTrue();
});

test('reset aborts when backup fails', function () {
    $mock = Mockery::mock(\App\Services\TenantBackupService::class);
    $mock->shouldReceive('create')->andThrow(new \RuntimeException('disk penuh'));
    app()->instance(\App\Services\TenantBackupService::class, $mock);

    $service = app(TenantResetService::class);

    expect(fn () => $service->reset($this->tenant, [
        'admin_name' => 'New Admin',
        'admin_email' => 'new@reset.test',
        'admin_password' => 'NewPass#123',
    ], $this->masterAdmin))->toThrow(\RuntimeException::class);

    // Data masih utuh — reset tidak jalan.
    expect(User::where('email', 'old@reset.test')->exists())->toBeTrue();
    expect(JournalLine::count())->toBe(2);
});

test('master admin can reset tenant from platform', function () {
    $response = $this->actingAs($this->masterAdmin)
        ->post("/platform/tenants/{$this->tenant->id}/reset", [
            'confirm_name' => 'Reset Co',
            'admin_name' => 'New Admin',
            'admin_email' => 'new@reset.test',
            'admin_password' => 'NewPass#123',
        ]);

    $response->assertRedirect(route('platform.tenants.show', $this->tenant));
    $response->assertSessionHas('success');

    expect(User::where('email', 'new@reset.test')->exists())->toBeTrue();
    expect(User::where('email', 'old@reset.test')->exists())->toBeFalse();
});

test('platform reset rejected when confirm name does not match', function () {
    $response = $this->actingAs($this->masterAdmin)
        ->post("/platform/tenants/{$this->tenant->id}/reset", [
            'confirm_name' => 'Nama Salah',
            'admin_name' => 'New Admin',
            'admin_email' => 'new@reset.test',
            'admin_password' => 'NewPass#123',
        ]);

    $response->assertSessionHasErrors('confirm_name');

    // Data masih utuh.
    expect(User::where('email', 'old@reset.test')->exists())->toBeTrue();
    expect(JournalLine::count())->toBe(2);
});

test('super admin can reset own tenant and is logged out', function () {
    $response = $this->actingAs($this->superAdmin)
        ->post('/data-management/reset', [
            'confirm_name' => 'Reset Co',
            'admin_name' => 'New Admin',
            'admin_email' => 'new@reset.test',
            'admin_password' => 'NewPass#123',
        ]);

    $response->assertRedirect(route('login'));

    expect(User::where('email', 'new@reset.test')->exists())->toBeTrue();
    expect(User::where('email', 'old@reset.test')->exists())->toBeFalse();
});

test('admin and operator cannot access data management', function () {
    $admin = User::factory()->forTenant($this->tenant->id)->admin()->create();
    $operator = User::factory()->forTenant($this->tenant->id)->operator()->create();

    $this->actingAs($admin)->get('/data-management')->assertForbidden();
    $this->actingAs($operator)->get('/data-management')->assertForbidden();

    $this->actingAs($admin)->post('/data-management/reset', [
        'confirm_name' => 'Reset Co',
        'admin_name' => 'X',
        'admin_email' => 'x@x.test',
        'admin_password' => 'Password#1',
    ])->assertForbidden();

    // Data masih utuh.
    expect(User::where('email', 'old@reset.test')->exists())->toBeTrue();
});

test('reset does not touch other tenants', function () {
    $other = app(TenantOnboardingService::class)->createTenant([
        'name' => 'Other Co',
        'slug' => 'other-co',
        'plan_id' => null,
        'admin_name' => 'Other Admin',
        'admin_email' => 'other@reset.test',
        'admin_password' => 'OtherPass#123',
    ]);

    $otherAdmin = User::where('email', 'other@reset.test')->first();
    $otherAccounts = Account::where('tenant_id', $other->id)->count();

    app(TenantResetService::class)->reset($this->tenant, [
        'admin_name' => 'New Admin',
        'admin_email' => 'new@reset.test',
        'admin_password' => 'NewPass#123',
    ], $this->masterAdmin);

    // Tenant lain tidak tersentuh.
    expect(User::where('email', 'other@reset.test')->first()->id)->toBe($otherAdmin->id);
    expect(Account::where('tenant_id', $other->id)->count())->toBe($otherAccounts);
});

test('backup download protected against path traversal', function () {
    $service = app(\App\Services\TenantBackupService::class);
    $service->create($this->tenant);

    $response = $this->actingAs($this->masterAdmin)
        ->get("/platform/tenants/{$this->tenant->id}/backups/..%2F..%2F..%2Faccounts.json/download");

    $response->assertNotFound();
});

test('master admin can view backups page', function () {
    $service = app(\App\Services\TenantBackupService::class);
    $service->create($this->tenant);

    $response = $this->actingAs($this->masterAdmin)
        ->get("/platform/tenants/{$this->tenant->id}/backups");

    $response->assertOk();
    $response->assertViewIs('platform.tenants.backups');
    $response->assertViewHas('backups');
});
