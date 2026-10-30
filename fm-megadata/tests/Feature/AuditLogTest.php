<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    config(['activitylog.enabled' => true]);
    $this->operator = User::factory()->create(['role' => 'operator']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
});

test('creating journal logs activity', function () {
    $this->actingAs($this->operator)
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
    expect($activity->causer_id)->toBe($this->operator->id);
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

    $response = $this->actingAs($this->admin)->get('/audit-logs?causer=' . $this->operator->id);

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
    $superAdmin = User::factory()->superAdmin()->create();

    $response = $this->actingAs($superAdmin)->get('/audit-logs');

    $response->assertOk();
});
