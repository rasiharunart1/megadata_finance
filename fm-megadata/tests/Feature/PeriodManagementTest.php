<?php

use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => enterCompanyAsSuperAdmin()); // FIN-014: super admin harus masuk ke satu perusahaan

test('admin can create period', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/periods', ['year' => 2026, 'month' => 1]);

    $response->assertRedirect(route('periods.index', absolute: false));
    $this->assertDatabaseHas('periods', ['year' => 2026, 'month' => 1, 'status' => 'open']);
});

test('period cannot be duplicated', function () {
    $admin = User::factory()->admin()->create();
    Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $response = $this->actingAs($admin)->post('/periods', ['year' => 2026, 'month' => 1]);

    $response->assertRedirect(route('periods.index', absolute: false));
    $response->assertSessionHas('error');
});

test('period with draft journals cannot be closed', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    Journal::factory()->for($period)->create(['status' => 'draft']);

    $response = $this->actingAs($superAdmin)->post("/periods/{$period->id}/close");

    $response->assertRedirect(route('periods.index', absolute: false));
    $response->assertSessionHasErrors('period'); // gerbang tutup periode (FIN-010)
    expect($period->fresh()->status)->toBe('open');
});

test('period with approved journals can be closed', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    Journal::factory()->for($period)->create(['status' => 'approved', 'transaction_date' => '2026-01-15', 'total_debit' => 0, 'total_credit' => 0]);

    $response = $this->actingAs($superAdmin)->post("/periods/{$period->id}/close");

    $response->assertRedirect(route('periods.index', absolute: false));
    expect($period->fresh()->status)->toBe('closed');
});

test('admin can close period', function () {
    $admin = User::factory()->admin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    Journal::factory()->for($period)->create(['status' => 'approved', 'transaction_date' => '2026-01-15', 'total_debit' => 0, 'total_credit' => 0]);

    $response = $this->actingAs($admin)->post("/periods/{$period->id}/close");

    $response->assertRedirect(route('periods.index', absolute: false));
    expect($period->fresh()->status)->toBe('closed');
});

test('admin can reopen closed period', function () {
    $admin = User::factory()->admin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);

    $response = $this->actingAs($admin)->post("/periods/{$period->id}/reopen", ['reason' => 'Koreksi jurnal']);

    $response->assertRedirect(route('periods.index', absolute: false));
    expect($period->fresh()->status)->toBe('open');
});

test('super admin can reopen closed period', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);

    $response = $this->actingAs($superAdmin)->post("/periods/{$period->id}/reopen", ['reason' => 'Koreksi jurnal salah input']);

    $response->assertRedirect(route('periods.index', absolute: false));
    expect($period->fresh()->status)->toBe('open');
});

test('reopen requires reason', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);

    $response = $this->actingAs($superAdmin)->post("/periods/{$period->id}/reopen", ['reason' => '']);

    $response->assertSessionHasErrors('reason');
    expect($period->fresh()->status)->toBe('closed');
});

test('reopen reason is recorded in audit log', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);

    $this->actingAs($superAdmin)->post("/periods/{$period->id}/reopen", ['reason' => 'Koreksi jurnal salah input']);

    $activity = Activity::where('log_name', 'periode')->latest('id')->first();
    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Koreksi jurnal salah input');
    expect($activity->properties['alasan'])->toBe('Koreksi jurnal salah input');
});

test('operator cannot manage periods', function () {
    $operator = User::factory()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $response = $this->actingAs($operator)->post('/periods', ['year' => 2026, 'month' => 2]);

    $response->assertForbidden();
});

test('archived period cannot be reopened', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'archived']);

    $response = $this->actingAs($superAdmin)->post("/periods/{$period->id}/reopen", ['reason' => 'Koreksi']);

    $response->assertRedirect(route('periods.index', absolute: false));
    $response->assertSessionHas('error');
});

test('admin can archive period', function () {
    $admin = User::factory()->admin()->create();
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);

    $response = $this->actingAs($admin)->post("/periods/{$period->id}/archive");

    $response->assertRedirect(route('periods.index', absolute: false));
    expect($period->fresh()->status)->toBe('archived');
});
