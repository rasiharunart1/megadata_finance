<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Models\Period;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantBackupService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['activitylog.enabled' => true]);
    $this->operator = User::factory()->create(['role' => 'owner']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
});

test('creating journal logs activity', function () {
    $this->actingAs($this->admin)
        ->post('/journals', [
            'transaction_date' => '2026-01-15',
            'type' => 'transaction',
            'description' => 'Test audit',
            'year' => 2026,
            'month' => 1,
            'lines' => [
                ['account_id' => $this->cash->id, 'debit' => 100000, 'credit' => 0],
                ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 100000],
            ],
        ])
        ->assertRedirect();

    $activity = Activity::where('log_name', 'jurnal')->latest('id')->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($this->admin->id);
    expect($activity->description)->toContain('Membuat jurnal');
    expect($activity->subject_type)->toBe(Journal::class);
});

test('approving journal logs activity', function () {
    $journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'draft',
        'description' => 'Test',
        'total_debit' => 100000,
        'total_credit' => 100000,
        'created_by' => $this->operator->id,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 100000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 100000, 'line_order' => 2],
    ]);

    $this->actingAs($this->admin)
        ->post("/journals/{$journal->id}/approve")
        ->assertRedirect();

    $activity = Activity::where('log_name', 'jurnal')->latest('id')->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Menyetujui jurnal');
    expect($activity->causer_id)->toBe($this->admin->id);
});

test('audit log page lists activities', function () {
    activity('jurnal')
        ->causedBy($this->operator)
        ->withProperties(['journal_no' => 'J-2026-0001'])
        ->log('Membuat jurnal J-2026-0001');

    $response = $this->actingAs($this->admin)->get('/audit-logs');

    $response->assertOk();
    $response->assertSee('Membuat jurnal J-2026-0001');
    $response->assertSee($this->operator->name);
});

test('audit log page filters by causer', function () {
    activity('jurnal')->causedBy($this->operator)->log('Aktivitas operator');
    activity('jurnal')->causedBy($this->admin)->log('Aktivitas admin');

    $response = $this->actingAs($this->admin)->get('/audit-logs?causer='.$this->operator->id);

    $response->assertOk();
    $response->assertSee('Aktivitas operator');
    $response->assertDontSee('Aktivitas admin');
});

test('audit log detail shows properties', function () {
    $activity = activity('jurnal')
        ->causedBy($this->operator)
        ->performedOn($this->cash)
        ->withProperties(['journal_no' => 'J-2026-0001', 'total' => 100000])
        ->log('Membuat jurnal J-2026-0001');

    $response = $this->actingAs($this->admin)->get("/audit-logs/{$activity->id}");

    $response->assertOk();
    $response->assertSee('journal_no');
    $response->assertSee('J-2026-0001');
});

test('audit log page requires authentication', function () {
    $this->get('/audit-logs')->assertRedirect('/login');
});

test('operator cannot access audit log', function () {
    $response = $this->actingAs($this->operator)->get('/audit-logs');

    $response->assertForbidden();
});

test('super admin can access audit log', function () {
    enterCompanyAsSuperAdmin(); // FIN-014
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->get('/audit-logs');

    $response->assertOk();
});

test('user_crud_is_logged', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Audit Tenant', 'slug' => 'audit-tenant', 'is_active' => true]);

    $this->actingAs($superAdmin)
        ->post('/users', [
            'name' => 'Anggota Baru',
            'email' => 'anggota@fm-megadata.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'owner',
            'is_active' => true,
            'tenant_id' => $tenant->id,
        ])
        ->assertRedirect(route('users.index'));

    $created = User::where('email', 'anggota@fm-megadata.test')->firstOrFail();

    expect(Activity::where('log_name', 'user')
        ->where('description', 'LIKE', '%Membuat user anggota@fm-megadata.test%')
        ->exists())->toBeTrue();

    $this->actingAs($superAdmin)
        ->put("/users/{$created->id}", [
            'name' => 'Anggota Diubah',
            'email' => 'anggota.baru@fm-megadata.test',
            'role' => 'owner',
            'is_active' => true,
            'tenant_id' => $tenant->id,
        ])
        ->assertRedirect(route('users.index'));

    expect(Activity::where('log_name', 'user')
        ->where('description', 'LIKE', '%Memperbarui user%')
        ->exists())->toBeTrue();

    $this->actingAs($superAdmin)
        ->delete("/users/{$created->id}")
        ->assertRedirect(route('users.index'));

    expect(Activity::where('log_name', 'user')
        ->where('description', 'LIKE', '%Menghapus user%')
        ->exists())->toBeTrue();
});

test('journal_template_crud_is_logged', function () {
    $lines = [
        ['account_id' => $this->cash->id, 'side' => 'debit', 'amount_type' => 'fixed', 'amount' => 100000],
        ['account_id' => $this->revenue->id, 'side' => 'credit', 'amount_type' => 'fixed', 'amount' => 100000],
    ];

    $this->actingAs($this->admin)
        ->post('/journal-templates', [
            'name' => 'Template Langganan',
            'description' => 'Test',
            'lines' => $lines,
        ])
        ->assertRedirect(route('journal-templates.index'));

    $template = JournalTemplate::where('name', 'Template Langganan')->firstOrFail();

    expect(Activity::where('log_name', 'template')
        ->where('description', 'LIKE', '%Membuat template Template Langganan%')
        ->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->put("/journal-templates/{$template->id}", [
            'name' => 'Template Langganan v2',
            'description' => 'Test',
            'lines' => $lines,
        ])
        ->assertRedirect(route('journal-templates.index'));

    expect(Activity::where('log_name', 'template')
        ->where('description', 'LIKE', '%Memperbarui template Template Langganan v2%')
        ->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->post('/journal-templates/bulk-update', [
            'ids' => [$template->id],
            'action' => 'deactivate',
        ])
        ->assertRedirect(route('journal-templates.index'));

    expect(Activity::where('log_name', 'template')
        ->where('description', 'LIKE', '%Menonaktifkan template Template Langganan v2%')
        ->exists())->toBeTrue();
});

test('account_update_and_destroy_is_logged', function () {
    $this->actingAs($this->admin)
        ->post('/accounts', [
            'code' => '1020',
            'name' => 'Bank Mandiri',
            'category' => 'aset_lancar',
            'normal_balance' => 'D',
            'is_active' => true,
        ])
        ->assertRedirect(route('accounts.index'));

    $account = Account::where('code', '1020')->firstOrFail();

    $this->actingAs($this->admin)
        ->post('/accounts/bulk-update', [
            'ids' => [$account->id],
            'action' => 'deactivate',
        ])
        ->assertRedirect(route('accounts.index'));

    expect(Activity::where('log_name', 'akun')
        ->where('description', 'LIKE', '%Menonaktifkan akun 1020%')
        ->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->delete("/accounts/{$account->id}")
        ->assertRedirect(route('accounts.index'));

    expect(Activity::where('log_name', 'akun')
        ->where('description', 'LIKE', '%Menghapus akun 1020%')
        ->exists())->toBeTrue();
});

test('journal_draft_update_is_logged', function () {
    $journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'draft',
        'description' => 'Draft awal',
        'total_debit' => 100000,
        'total_credit' => 100000,
        'created_by' => $this->admin->id,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 100000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 100000, 'line_order' => 2],
    ]);

    $this->actingAs($this->admin)
        ->put("/journals/{$journal->id}", [
            'transaction_date' => '2026-01-16',
            'type' => 'transaction',
            'description' => 'Draft diperbarui',
            'lines' => [
                ['account_id' => $this->cash->id, 'debit' => 50000, 'credit' => 0],
                ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 50000],
            ],
        ])
        ->assertRedirect(route('journals.show', $journal));

    expect(Activity::where('log_name', 'jurnal')
        ->where('description', 'LIKE', '%Memperbarui jurnal draft J-2026-0001%')
        ->exists())->toBeTrue();
});

test('profile_update_is_logged', function () {
    $this->actingAs($this->operator)
        ->put('/profile', [
            'name' => 'Operator Baru',
            'email' => 'operator.baru@fm-megadata.test',
        ])
        ->assertRedirect(route('profile.edit'));

    expect(Activity::where('log_name', 'profil')
        ->where('description', 'Memperbarui profil sendiri')
        ->exists())->toBeTrue();

    $this->actingAs($this->operator)
        ->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'passwordBaru1',
            'password_confirmation' => 'passwordBaru1',
        ])
        ->assertRedirect(route('profile.edit'));

    expect(Activity::where('log_name', 'profil')
        ->where('description', 'Mengganti password sendiri')
        ->exists())->toBeTrue();
});

test('web_login_logout_is_logged', function () {
    $user = User::factory()->create(['email' => 'login@fm-megadata.test']);

    $this->post('/login', [
        'email' => 'login@fm-megadata.test',
        'password' => 'salah-password',
    ])->assertSessionHasErrors('email');

    // Login gagal tidak boleh dicatat ke activity log.
    expect(Activity::where('log_name', 'autentikasi')->exists())->toBeFalse();

    $this->post('/login', [
        'email' => 'login@fm-megadata.test',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    expect(Activity::where('log_name', 'autentikasi')
        ->where('description', 'Login web berhasil')
        ->exists())->toBeTrue();

    $this->post('/logout')->assertRedirect('/');

    expect(Activity::where('log_name', 'autentikasi')
        ->where('description', 'Logout web')
        ->exists())->toBeTrue();
});

test('exports_are_logged', function () {
    $plan = Plan::create([
        'name' => 'Plan Export',
        'slug' => 'plan-export',
        'max_users' => 5,
        'max_journals_per_month' => 10,
        'price_monthly' => 100000,
        'is_active' => true,
    ]);
    $tenant = Tenant::create([
        'name' => 'Tenant Export',
        'slug' => 'tenant-export',
        'plan_id' => $plan->id,
        'is_active' => true,
    ]);
    // Admin tenant (bukan SaaS superadmin) supaya request export & backup
    // ter-scope ke tenant yang sedang diuji.
    $tenantAdmin = User::factory()->forTenant($tenant->id)->admin()->create();

    Storage::fake('local');
    $backup = app(TenantBackupService::class)->create($tenant);

    // Periode harus ter-scope ke tenant, karena middleware SetTenantContext
    // mengunci context ke tenant milik admin saat request export.
    TenantContext::set($tenant->id);
    Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    TenantContext::forget();

    $this->actingAs($tenantAdmin)->get('/exports/journals.xlsx')->assertOk();
    $this->actingAs($tenantAdmin)->get('/exports/trial-balance.xlsx')->assertOk();
    $this->actingAs($tenantAdmin)->get('/exports/income-statement.pdf')->assertOk();
    $this->actingAs($tenantAdmin)->get('/exports/balance-sheet.pdf')->assertOk();
    $this->actingAs($tenantAdmin)->get('/exports/worksheet.xlsx')->assertOk();

    $this->actingAs($tenantAdmin)
        ->get("/data-management/backups/{$backup['filename']}/download")
        ->assertStatus(200);

    expect(Activity::where('log_name', 'export')->count())->toBe(5);

    expect(Activity::withoutGlobalScopes()->where('log_name', 'platform')
        ->where('description', 'LIKE', '%Mengunduh backup tenant%')
        ->count())->toBe(1);
});

test('bulk_store_logs_per_item', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Bulk Audit', 'slug' => 'bulk-audit', 'is_active' => true]);

    $data = "User Satu\tuser1@fm-megadata.test\towner\n"
        ."User Dua\tuser2@fm-megadata.test\towner\n"
        ."User Tiga\tuser3@fm-megadata.test\towner";

    $this->actingAs($superAdmin)
        ->postJson('/users/bulk', ['data' => $data, 'tenant_id' => $tenant->id])
        ->assertOk()
        ->assertJsonPath('created', 3);

    expect(Activity::where('log_name', 'user')
        ->where('description', 'LIKE', '%Bulk input%')
        ->count())->toBe(3);
});

test('tenant_exit_is_logged', function () {
    $plan = Plan::create([
        'name' => 'Plan Exit',
        'slug' => 'plan-exit',
        'max_users' => 5,
        'max_journals_per_month' => 10,
        'price_monthly' => 100000,
        'is_active' => true,
    ]);
    $tenant = Tenant::create([
        'name' => 'Tenant Exit',
        'slug' => 'tenant-exit',
        'plan_id' => $plan->id,
        'is_active' => true,
    ]);
    $superAdmin = User::factory()->superAdmin()->create();

    $this->withSession(['tenant_context_id' => $tenant->id])
        ->actingAs($superAdmin)
        ->post('/platform/exit')
        ->assertRedirect(route('platform.dashboard'));

    expect(Activity::where('log_name', 'platform')
        ->where('description', 'LIKE', "%Keluar dari mode tenant {$tenant->name}%")
        ->exists())->toBeTrue();
});

test('platform activity logs are accessible by super admin and forbid non super admin', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'demo-tenant', 'is_active' => true]);
    $tenantAdmin = User::factory()->forTenant($tenant->id)->admin()->create();
    $tenantOperator = User::factory()->forTenant($tenant->id)->owner()->create();

    // Super admin can access
    $this->actingAs($superAdmin)
        ->get(route('platform.activity-logs.index'))
        ->assertOk()
        ->assertSee('Log Aktivitas Platform');

    // Tenant admin cannot access
    $this->actingAs($tenantAdmin)
        ->get(route('platform.activity-logs.index'))
        ->assertForbidden();

    // Tenant operator cannot access
    $this->actingAs($tenantOperator)
        ->get(route('platform.activity-logs.index'))
        ->assertForbidden();
});

test('platform activity logs show both platform and cross tenant activities with filters', function () {
    $superAdmin = User::factory()->superAdmin()->create(['name' => 'Platform Super Admin']);
    $tenantA = Tenant::create(['name' => 'Tenant Alfa', 'slug' => 'tenant-alfa', 'is_active' => true]);
    $tenantB = Tenant::create(['name' => 'Tenant Beta', 'slug' => 'tenant-beta', 'is_active' => true]);

    $adminA = User::factory()->forTenant($tenantA->id)->admin()->create(['name' => 'Admin Alfa']);
    $adminB = User::factory()->forTenant($tenantB->id)->admin()->create(['name' => 'Admin Beta']);

    // Log 1: Platform action by super admin (tenant_id = null)
    activity('platform')
        ->causedBy($superAdmin)
        ->event('update')
        ->log('Memperbarui branding platform');

    // Log 2: Action in Tenant Alfa by Admin Alfa
    TenantContext::set($tenantA->id);
    activity('akun')
        ->causedBy($adminA)
        ->event('create')
        ->log('Membuat akun di Tenant Alfa');
    TenantContext::forget();

    // Log 3: Action in Tenant Beta by Admin Beta
    TenantContext::set($tenantB->id);
    activity('jurnal')
        ->causedBy($adminB)
        ->event('created')
        ->log('Membuat jurnal di Tenant Beta');
    TenantContext::forget();

    // Super admin index shows all 3 logs
    $response = $this->actingAs($superAdmin)
        ->get(route('platform.activity-logs.index'))
        ->assertOk();

    $response->assertSee('Memperbarui branding platform');
    $response->assertSee('Membuat akun di Tenant Alfa');
    $response->assertSee('Membuat jurnal di Tenant Beta');

    // Filter by platform only
    $this->actingAs($superAdmin)
        ->get(route('platform.activity-logs.index', ['tenant_filter' => 'platform']))
        ->assertOk()
        ->assertSee('Memperbarui branding platform')
        ->assertDontSee('Membuat akun di Tenant Alfa')
        ->assertDontSee('Membuat jurnal di Tenant Beta');

    // Filter by specific tenant (Tenant Alfa)
    $this->actingAs($superAdmin)
        ->get(route('platform.activity-logs.index', ['tenant_filter' => $tenantA->id]))
        ->assertOk()
        ->assertDontSee('Memperbarui branding platform')
        ->assertSee('Membuat akun di Tenant Alfa')
        ->assertDontSee('Membuat jurnal di Tenant Beta');

    // Filter by module/log_name
    $this->actingAs($superAdmin)
        ->get(route('platform.activity-logs.index', ['log_name' => 'jurnal']))
        ->assertOk()
        ->assertDontSee('Memperbarui branding platform')
        ->assertDontSee('Membuat akun di Tenant Alfa')
        ->assertSee('Membuat jurnal di Tenant Beta');
});

test('super admin can view detail of any activity log', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'demo-tenant', 'is_active' => true]);
    $admin = User::factory()->forTenant($tenant->id)->admin()->create();

    TenantContext::set($tenant->id);
    $act = activity('akun')
        ->causedBy($admin)
        ->withProperties(['old' => ['name' => 'Kas Lama'], 'attributes' => ['name' => 'Kas Baru']])
        ->log('Mengubah nama akun');
    TenantContext::forget();

    $this->actingAs($superAdmin)
        ->get(route('platform.activity-logs.show', $act->id))
        ->assertOk()
        ->assertSee('Detail Log Aktivitas')
        ->assertSee('Mengubah nama akun')
        ->assertSee('Kas Lama')
        ->assertSee('Kas Baru');
});

test('tenant audit log strictly hides super admin actions and platform logs', function () {
    $tenant = Tenant::create(['name' => 'Tenant Rahasia', 'slug' => 'tenant-rahasia', 'is_active' => true]);
    $tenantAdmin = User::factory()->forTenant($tenant->id)->admin()->create(['name' => 'Admin Rahasia']);
    $superAdmin = User::factory()->superAdmin()->create(['name' => 'Superadmin Pengawas']);

    // Log by tenant admin
    TenantContext::set($tenant->id);
    $tenantLog = activity('akun')
        ->causedBy($tenantAdmin)
        ->log('Aktivitas oleh admin tenant');

    // Log in this tenant but caused by super admin (e.g. direct action)
    $superAdminInTenantLog = activity('user')
        ->causedBy($superAdmin)
        ->log('Aktivitas sensitif oleh super admin di tenant');

    // Platform log
    TenantContext::forget();
    $platformLog = activity('platform')
        ->causedBy($superAdmin)
        ->log('Aktivitas platform super admin');

    // Tenant admin visits /audit-logs
    $response = $this->actingAs($tenantAdmin)
        ->get('/audit-logs')
        ->assertOk();

    // Tenant admin sees their own activity
    $response->assertSee('Aktivitas oleh admin tenant');

    // Tenant admin CANNOT see superadmin activity
    $response->assertDontSee('Aktivitas sensitif oleh super admin di tenant');
    $response->assertDontSee('Aktivitas platform super admin');
    $response->assertDontSee('Superadmin Pengawas');

    // Tenant admin attempting direct access to superadmin action log returns 404
    $this->actingAs($tenantAdmin)
        ->get("/audit-logs/{$superAdminInTenantLog->id}")
        ->assertNotFound();

    // Tenant admin attempting direct access to platform log returns 404
    $this->actingAs($tenantAdmin)
        ->get("/audit-logs/{$platformLog->id}")
        ->assertNotFound();

    // Tenant admin can view normal tenant log
    $this->actingAs($tenantAdmin)
        ->get("/audit-logs/{$tenantLog->id}")
        ->assertOk()
        ->assertSee('Aktivitas oleh admin tenant');
});

test('tenant audit log dropdown filters do not leak super admin or platform module', function () {
    $tenant = Tenant::create(['name' => 'Filter Tenant', 'slug' => 'filter-tenant', 'is_active' => true]);
    $tenantAdmin = User::factory()->forTenant($tenant->id)->admin()->create(['name' => 'Budi Tenant']);
    $superAdmin = User::factory()->superAdmin()->create(['name' => 'Dewasa Superadmin']);

    activity('platform')
        ->causedBy($superAdmin)
        ->log('Platform setup');

    TenantContext::set($tenant->id);
    activity('jurnal')
        ->causedBy($tenantAdmin)
        ->log('Jurnal umum dibuat');
    TenantContext::forget();

    $response = $this->actingAs($tenantAdmin)
        ->get('/audit-logs')
        ->assertOk();

    $response->assertSee('Budi Tenant');
    $response->assertDontSee('Dewasa Superadmin');
    $response->assertDontSee('<option value="platform">', false);
});
