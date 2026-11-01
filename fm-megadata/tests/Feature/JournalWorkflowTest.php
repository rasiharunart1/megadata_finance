<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->operator = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $this->cash = Account::create([
        'code' => '1010', 'name' => 'Kas', 'category' => 'aset',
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

test('operator cannot approve journal', function () {
    $response = $this->actingAs($this->operator)->post("/journals/{$this->journal->id}/approve");

    $response->assertForbidden();
});

test('self approval is allowed', function () {
    // Hanya master_admin yang boleh self-approve (keputusan 9.5)
    $masterAdmin = User::factory()->create(['role' => 'master_admin']);
    $this->journal->update(['created_by' => $masterAdmin->id]);

    $response = $this->actingAs($masterAdmin)->post("/journals/{$this->journal->id}/approve");

    $response->assertRedirect();
    expect($this->journal->fresh()->status)->toBe('approved');
});

test('admin cannot self-approve own journal', function () {
    // Maker-checker: admin biasa tidak boleh approve jurnal buatannya sendiri
    $this->journal->update(['created_by' => $this->admin->id]);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/approve");

    $response->assertForbidden();
    expect($this->journal->fresh()->status)->toBe('draft');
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

test('approved journal cannot be edited', function () {
    $this->journal->update(['status' => 'approved']);

    $response = $this->actingAs($this->operator)->get("/journals/{$this->journal->id}/edit");

    $response->assertForbidden();
});

test('operator cannot create adjustment journal', function () {
    $response = $this->actingAs($this->operator)->post('/journals', [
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

test('operator cannot create closing or depreciation journal', function () {
    foreach (['closing', 'depreciation'] as $type) {
        $response = $this->actingAs($this->operator)->post('/journals', [
            'transaction_date' => '2026-01-20',
            'type' => $type,
            'description' => 'Test ' . $type,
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

test('operator cannot edit admin adjustment journal', function () {
    $this->journal->update(['type' => 'adjustment']);

    $response = $this->actingAs($this->operator)->put("/journals/{$this->journal->id}", [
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
