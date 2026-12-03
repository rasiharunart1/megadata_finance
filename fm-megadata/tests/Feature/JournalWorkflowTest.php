<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->operator = User::factory()->admin()->create();
    $this->admin = User::factory()->admin()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $this->cash = Account::create([
        'code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->revenue = Account::create([
        'code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan',
        'normal_balance' => 'K', 'is_active' => true,
    ]);

    $this->journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'draft',
        'description' => 'Pendapatan Januari',
        'total_debit' => 1000000,
        'total_credit' => 1000000,
        'created_by' => $this->operator->id,
    ]);
    $this->journal->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000, 'line_order' => 2],
    ]);
});

test('admin can approve draft journal', function () {
    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/approve");

    $response->assertRedirect();
    expect($this->journal->fresh()->status)->toBe('approved');
    expect($this->journal->fresh()->approved_by)->toBe($this->admin->id);
    expect($this->journal->fresh()->approved_at)->not->toBeNull();
});

test('owner cannot approve journal', function () {
    $response = $this->actingAs(User::factory()->owner()->create())->post("/journals/{$this->journal->id}/approve");

    $response->assertForbidden();
});

test('self approval is allowed', function () {
    $tenant = enterCompanyAsSuperAdmin(); // FIN-014
    foreach (['periods', 'accounts', 'journals', 'journal_lines'] as $table) {
        DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $tenant->id]);
    }
    // Hanya super admin SaaS yang boleh self-approve (override platform).
    $superAdmin = User::factory()->superAdmin()->create();
    $this->journal->update(['created_by' => $superAdmin->id]);

    $response = $this->actingAs($superAdmin)->post("/journals/{$this->journal->id}/approve");

    $response->assertRedirect();
    expect($this->journal->fresh()->status)->toBe('approved');
});

test('admin can self-approve own journal', function () {
    // Satu perusahaan hanya punya admin + owner, jadi admin mengonfirmasi jurnalnya sendiri
    $this->journal->update(['created_by' => $this->admin->id]);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/approve");

    $response->assertRedirect();
    expect($this->journal->fresh()->status)->toBe('approved');
});

test('approved journal can still be edited while period is open', function () {
    $this->journal->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    $this->actingAs($this->admin)->get("/journals/{$this->journal->id}/edit")->assertOk();

    $response = $this->actingAs($this->admin)->put("/journals/{$this->journal->id}", [
        'transaction_date' => '2026-01-20',
        'type' => 'transaction',
        'description' => 'Pendapatan Januari (koreksi)',
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 1500000, 'credit' => 0],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1500000],
        ],
    ]);

    $response->assertRedirect();
    $journal = $this->journal->fresh();
    expect($journal->status)->toBe('approved')
        ->and((float) $journal->total_debit)->toBe(1500000.0)
        ->and($journal->description)->toBe('Pendapatan Januari (koreksi)');
});

test('approved journal in closed period cannot be edited', function () {
    $this->journal->update(['status' => 'approved']);
    $this->period->update(['status' => 'closed']);

    $this->actingAs($this->admin)->get("/journals/{$this->journal->id}/edit")->assertForbidden();
});

test('owner cannot create edit or approve journals', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get('/journals/create')->assertForbidden();
    $this->actingAs($owner)->get("/journals/{$this->journal->id}/edit")->assertForbidden();
    $this->actingAs($owner)->post("/journals/{$this->journal->id}/approve")->assertForbidden();
    $this->actingAs($owner)->get("/journals/{$this->journal->id}")->assertOk();
    $this->actingAs($owner)->get('/journals')->assertOk();
});

test('journal form shows who created the journal', function () {
    $this->actingAs($this->admin)->get('/journals/create')
        ->assertOk()
        ->assertSee('Dibuat oleh')
        ->assertSee($this->admin->name);

    $this->actingAs($this->admin)->get("/journals/{$this->journal->id}/edit")
        ->assertOk()
        ->assertSee($this->operator->name);
});

test('admin can reject journal with reason', function () {
    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reject", [
        'rejection_reason' => 'Nominal tidak sesuai bukti',
    ]);

    $response->assertRedirect();
    expect($this->journal->fresh()->status)->toBe('rejected');
    expect($this->journal->fresh()->rejection_reason)->toBe('Nominal tidak sesuai bukti');
});

test('rejection reason is required', function () {
    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reject", [
        'rejection_reason' => '',
    ]);

    $response->assertSessionHasErrors('rejection_reason');
});

test('rejected journal can be revised back to draft', function () {
    $this->journal->update(['status' => 'rejected', 'rejection_reason' => 'Salah akun']);

    $response = $this->actingAs($this->operator)->post("/journals/{$this->journal->id}/revise");

    $response->assertRedirect(route('journals.edit', $this->journal, absolute: false));
    expect($this->journal->fresh()->status)->toBe('draft');
    expect($this->journal->fresh()->rejection_reason)->toBeNull();
});

test('approved journal cannot be approved again', function () {
    $this->journal->update(['status' => 'approved']);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/approve");

    $response->assertRedirect();
    $response->assertSessionHas('error');
});

test('reversed journal cannot be edited', function () {
    $this->journal->update(['status' => 'reversed']);

    $response = $this->actingAs($this->admin)->get("/journals/{$this->journal->id}/edit");

    $response->assertForbidden();
});

test('owner cannot create adjustment journal', function () {
    $response = $this->actingAs(User::factory()->owner()->create())->post('/journals', [
        'transaction_date' => '2026-01-20',
        'type' => 'adjustment',
        'description' => 'Penyesuaian oleh operator',
        'year' => 2026,
        'month' => 1,
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 500000],
        ],
    ]);

    $response->assertForbidden();
});

test('owner cannot create closing or depreciation journal', function () {
    foreach (['closing', 'depreciation'] as $type) {
        $response = $this->actingAs(User::factory()->owner()->create())->post('/journals', [
            'transaction_date' => '2026-01-20',
            'type' => $type,
            'description' => 'Test '.$type,
            'year' => 2026,
            'month' => 1,
            'lines' => [
                ['account_id' => $this->cash->id, 'debit' => 500000, 'credit' => 0],
                ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 500000],
            ],
        ]);

        $response->assertForbidden();
    }
});

test('owner cannot edit adjustment journal', function () {
    $this->journal->update(['type' => 'adjustment']);

    $response = $this->actingAs(User::factory()->owner()->create())->put("/journals/{$this->journal->id}", [
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'description' => 'Coba ubah',
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000],
        ],
    ]);

    $response->assertForbidden();
});

test('admin can create adjustment journal', function () {
    $response = $this->actingAs($this->admin)->post('/journals', [
        'transaction_date' => '2026-01-20',
        'type' => 'adjustment',
        'description' => 'Penyesuaian oleh admin',
        'year' => 2026,
        'month' => 1,
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 500000],
        ],
    ]);

    $response->assertRedirect();
    expect(Journal::where('type', 'adjustment')->count())->toBe(1);
});
