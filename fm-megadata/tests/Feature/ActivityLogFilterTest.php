<?php

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    config(['activitylog.enabled' => true]);

    $this->tenant = Tenant::create(['name' => 'PT Uji', 'slug' => 'pt-uji', 'is_active' => true]);
    $this->master = User::factory()->superAdmin()->create(['name' => 'Master Platform']);
    $this->admin = User::factory()->admin()->forTenant($this->tenant->id)->create(['name' => 'Admin Uji']);
    $this->owner = User::factory()->owner()->forTenant($this->tenant->id)->create(['name' => 'Owner Uji']);
});

function logAs(User $user, string $description, string $logName = 'jurnal', ?string $at = null, ?int $tenantId = null): Activity
{
    $activity = activity($logName)->causedBy($user)->log($description);
    $activity->forceFill(['tenant_id' => $tenantId])->save();
    if ($at !== null) {
        $activity->forceFill(['created_at' => Carbon::parse($at)])->save();
    }

    return $activity;
}

test('platform log page filters by user role', function () {
    logAs($this->master, 'Aksi master platform', 'platform');
    logAs($this->admin, 'Aksi admin perusahaan', 'jurnal', null, $this->tenant->id);
    logAs($this->owner, 'Aksi owner perusahaan', 'akun', null, $this->tenant->id);

    $this->actingAs($this->master)->get(route('platform.activity-logs.index', ['role' => 'admin']))
        ->assertOk()
        ->assertSee('Aksi admin perusahaan')
        ->assertDontSee('Aksi master platform')
        ->assertDontSee('Aksi owner perusahaan');

    $this->actingAs($this->master)->get(route('platform.activity-logs.index', ['role' => 'super_admin']))
        ->assertOk()
        ->assertSee('Aksi master platform')
        ->assertDontSee('Aksi admin perusahaan');
});

test('platform log page filters by timestamp including time of day', function () {
    logAs($this->admin, 'Log pagi hari', 'jurnal', '2026-03-10 08:15:00', $this->tenant->id);
    logAs($this->admin, 'Log sore hari', 'jurnal', '2026-03-10 16:45:00', $this->tenant->id);

    $this->actingAs($this->master)
        ->get(route('platform.activity-logs.index', ['date_from' => '2026-03-10T12:00', 'date_to' => '2026-03-10T23:59']))
        ->assertOk()
        ->assertSee('Log sore hari')
        ->assertDontSee('Log pagi hari');

    $this->actingAs($this->master)
        ->get(route('platform.activity-logs.index', ['date_from' => '2026-03-10', 'date_to' => '2026-03-10']))
        ->assertOk()
        ->assertSee('Log sore hari')
        ->assertSee('Log pagi hari');
});

test('platform log page filters by module', function () {
    logAs($this->admin, 'Ubah akun kas', 'akun', null, $this->tenant->id);
    logAs($this->admin, 'Buat jurnal baru', 'jurnal', null, $this->tenant->id);

    $this->actingAs($this->master)->get(route('platform.activity-logs.index', ['log_name' => 'akun']))
        ->assertOk()
        ->assertSee('Ubah akun kas')
        ->assertDontSee('Buat jurnal baru');
});

test('company log page hides master platform activity even when it happened inside the company', function () {
    logAs($this->master, 'Master masuk ke perusahaan', 'akun', null, $this->tenant->id);
    logAs($this->admin, 'Admin ubah akun', 'akun', null, $this->tenant->id);

    $this->actingAs($this->admin)->get('/audit-logs')
        ->assertOk()
        ->assertSee('Admin ubah akun')
        ->assertDontSee('Master masuk ke perusahaan');
});

test('company log page filters by role and timestamp', function () {
    logAs($this->admin, 'Log admin pagi', 'jurnal', '2026-03-10 08:00:00', $this->tenant->id);
    logAs($this->owner, 'Log owner sore', 'jurnal', '2026-03-10 17:00:00', $this->tenant->id);

    $this->actingAs($this->admin)->get('/audit-logs?role=owner')
        ->assertOk()
        ->assertSee('Log owner sore')
        ->assertDontSee('Log admin pagi');

    $this->actingAs($this->admin)->get('/audit-logs?date_from=2026-03-10T12:00&date_to=2026-03-10T23:00')
        ->assertOk()
        ->assertSee('Log owner sore')
        ->assertDontSee('Log admin pagi');
});

test('company log page cannot be used to filter master platform role', function () {
    logAs($this->master, 'Rahasia master', 'platform');

    $this->actingAs($this->admin)->get('/audit-logs?role=super_admin')
        ->assertOk()
        ->assertDontSee('Rahasia master');
});
