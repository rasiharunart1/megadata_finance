<?php

use App\Models\Account;
use App\Models\Activity;
use App\Models\Journal;
use App\Models\Period;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;

beforeEach(function () {
    config(['activitylog.enabled' => true]);

    $this->tenant = Tenant::create(['name' => 'PT Isolasi', 'slug' => 'pt-isolasi', 'is_active' => true]);
    $this->master = User::factory()->superAdmin()->create(['name' => 'Master Rahasia']);
    $this->admin = User::factory()->admin()->forTenant($this->tenant->id)->create(['name' => 'Admin Perusahaan']);
    $this->owner = User::factory()->owner()->forTenant($this->tenant->id)->create(['name' => 'Owner Perusahaan']);
});

function platformLog(User $causer, string $description, ?int $tenantId, string $logName = 'akun'): Activity
{
    $activity = activity($logName)->causedBy($causer)->log($description);
    $activity->forceFill(['tenant_id' => $tenantId])->save();

    return Activity::withoutGlobalScopes()->findOrFail($activity->id);
}

test('logs are flagged as platform when the actor is a super admin or the module is platform', function () {
    $byMaster = platformLog($this->master, 'Master ubah akun', $this->tenant->id);
    $byAdmin = platformLog($this->admin, 'Admin ubah akun', $this->tenant->id);
    $platformModule = platformLog($this->admin, 'Event modul platform', null, 'platform');

    expect($byMaster->is_platform)->toBeTrue()
        ->and($byAdmin->is_platform)->toBeFalse()
        ->and($platformModule->is_platform)->toBeTrue();
});

test('company admin cannot see or open super admin activity even inside their own company', function () {
    $hidden = platformLog($this->master, 'Master masuk ke perusahaan', $this->tenant->id);
    platformLog($this->admin, 'Admin ubah akun', $this->tenant->id);

    $this->actingAs($this->admin)->get('/audit-logs')
        ->assertOk()
        ->assertSee('Admin ubah akun')
        ->assertDontSee('Master masuk ke perusahaan')
        ->assertDontSee('Master Rahasia');

    $this->actingAs($this->admin)->get("/audit-logs/{$hidden->id}")->assertNotFound();
});

test('the isolation is enforced by the model for every query made by company users', function () {
    platformLog($this->master, 'Aksi master 1', $this->tenant->id);
    platformLog($this->master, 'Aksi master 2', null, 'platform');
    platformLog($this->admin, 'Aksi admin', $this->tenant->id);

    $this->actingAs($this->admin);
    expect(Activity::count())->toBe(1)
        ->and(Activity::pluck('description')->all())->toBe(['Aksi admin']);

    $this->actingAs($this->master);
    expect(Activity::count())->toBe(3);
});

test('the platform flag is permanent even if the actor role changes later', function () {
    $log = platformLog($this->master, 'Aksi master lama', $this->tenant->id);

    $this->master->update(['role' => 'admin']);
    $this->master->update(['tenant_id' => $this->tenant->id]);

    $this->actingAs($this->admin)->get('/audit-logs')
        ->assertOk()
        ->assertDontSee('Aksi master lama');

    expect($log->is_platform)->toBeTrue();
});

test('super admin sees every log including company logs from the platform page', function () {
    platformLog($this->master, 'Aksi master platform', null, 'platform');
    platformLog($this->master, 'Master di dalam perusahaan', $this->tenant->id);
    platformLog($this->admin, 'Admin perusahaan', $this->tenant->id);
    platformLog($this->owner, 'Owner perusahaan', $this->tenant->id, 'jurnal');

    $this->actingAs($this->master)->get(route('platform.activity-logs.index'))
        ->assertOk()
        ->assertSee('Aksi master platform')
        ->assertSee('Master di dalam perusahaan')
        ->assertSee('Admin perusahaan')
        ->assertSee('Owner perusahaan');
});

test('owner and admin cannot reach the platform log page', function () {
    $this->actingAs($this->admin)->get(route('platform.activity-logs.index'))->assertForbidden();
    $this->actingAs($this->owner)->get(route('platform.activity-logs.index'))->assertForbidden();
    $this->actingAs($this->owner)->get('/audit-logs')->assertForbidden();
});

test('company users do not see who in the platform team created a journal', function () {
    TenantContext::set($this->tenant->id);
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $cash = Account::create(['code' => '1-10001', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $revenue = Account::create(['code' => '4-40001', 'name' => 'Pendapatan', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $journal = Journal::create([
        'journal_no' => 'J-2026-0001', 'period_id' => $period->id, 'transaction_date' => '2026-01-10',
        'type' => 'transaction', 'status' => 'approved', 'description' => 'Dibuat tim platform',
        'total_debit' => 1000, 'total_credit' => 1000, 'created_by' => $this->master->id, 'approved_by' => $this->master->id,
    ]);
    $journal->lines()->create(['account_id' => $cash->id, 'debit' => 1000, 'credit' => 0, 'line_order' => 1]);
    $journal->lines()->create(['account_id' => $revenue->id, 'debit' => 0, 'credit' => 1000, 'line_order' => 2]);
    TenantContext::forget();

    foreach ([$this->admin, $this->owner] as $viewer) {
        $this->actingAs($viewer)->get("/journals/{$journal->id}")
            ->assertOk()
            ->assertDontSee('Master Rahasia')
            ->assertDontSee('Super Admin SaaS');
    }
});
