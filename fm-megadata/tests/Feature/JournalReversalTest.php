<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->operator = User::factory()->create();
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
        'status' => 'approved',
        'description' => 'Pendapatan Januari',
        'total_debit' => 1000000,
        'total_credit' => 1000000,
        'created_by' => $this->operator->id,
        'approved_by' => $this->admin->id,
    ]);
    $this->journal->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000, 'line_order' => 2],
    ]);
});

test('admin can reverse approved journal', function () {
    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse", [
        'reason' => 'Salah input bulan',
    ]);

    $response->assertRedirect();
    // Pembalik bernomor AJP (Ayat Jurnal Penyesuaian), penghitung sendiri per awalan.
    $reversal = Journal::where('journal_no', 'AJP-2026-01-001')->first();
    expect($reversal)->not->toBeNull();
    expect($reversal->status)->toBe('draft');
    expect($reversal->type)->toBe('adjustment');
    expect($reversal->reversed_journal_id)->toBe($this->journal->id);
    expect((float) $reversal->total_debit)->toBe(1000000.0);
    expect($reversal->lines()->where('account_id', $this->cash->id)->where('credit', 1000000)->exists())->toBeTrue();
    // Jurnal asli tetap approved; pengaruhnya baru nol setelah reversal di-approve.
    expect($this->journal->fresh()->status)->toBe('approved');
    expect($reversal->transaction_date->format('Y-m'))->toBe('2026-01');
});

test('operator cannot reverse journal', function () {
    $response = $this->actingAs($this->operator)->post("/journals/{$this->journal->id}/reverse");

    $response->assertForbidden();
});

test('draft journal cannot be reversed', function () {
    $this->journal->update(['status' => 'draft']);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $response->assertRedirect();
    $response->assertSessionHasErrors('reversal');
});

test('journal cannot be reversed twice', function () {
    $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $response->assertRedirect();
    $response->assertSessionHasErrors('reversal');
    $this->assertDatabaseCount('journals', 2);
});

test('reversal blocked when period closed', function () {
    $this->period->update(['status' => 'closed']);

    $response = $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $response->assertRedirect();
    $response->assertSessionHasErrors('reversal');
});

test('cash balance stays correct through the reversal workflow', function () {
    $cashBalance = fn () => (float) JournalLine::join('journals', 'journals.id', '=', 'journal_lines.journal_id')
        ->where('journals.status', 'approved')
        ->where('journal_lines.account_id', $this->cash->id)
        ->sum(DB::raw('journal_lines.debit - journal_lines.credit'));

    $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");
    $reversal = Journal::where('reversed_journal_id', $this->journal->id)->firstOrFail();

    // Reversal masih draft: jurnal asli tetap dihitung.
    expect($cashBalance())->toBe(1000000.0);

    $this->actingAs($this->admin)->post("/journals/{$reversal->id}/approve")->assertRedirect();

    // Reversal approved: keduanya saling meniadakan.
    expect($cashBalance())->toBe(0.0)
        ->and($this->journal->fresh()->status)->toBe('approved');
});

test('a rejected reversal leaves the original untouched and it can be reversed again', function () {
    $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");
    $reversal = Journal::where('reversed_journal_id', $this->journal->id)->firstOrFail();
    $reversal->update(['status' => 'rejected', 'rejection_reason' => 'Batal']);

    expect($this->journal->fresh()->status)->toBe('approved');

    $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse")->assertSessionHasNoErrors();
    expect(Journal::where('reversed_journal_id', $this->journal->id)->count())->toBe(2);
});

test('an approved journal with an active reversal can no longer be edited', function () {
    $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");

    $this->actingAs($this->admin)->get("/journals/{$this->journal->id}/edit")->assertForbidden();
});

test('correction button opens the new journal form prefilled with the reversed journal lines', function () {
    $this->actingAs($this->admin)->post("/journals/{$this->journal->id}/reverse");
    $reversal = Journal::where('reversed_journal_id', $this->journal->id)->firstOrFail();

    $correctUrl = route('journals.create', ['correct' => $this->journal->id]);
    $this->actingAs($this->admin)->get("/journals/{$this->journal->id}")->assertSee($correctUrl, false);
    $this->actingAs($this->admin)->get("/journals/{$reversal->id}")->assertSee($correctUrl, false);

    $this->actingAs($this->admin)->get($correctUrl)
        ->assertOk()
        ->assertSee('Jurnal koreksi untuk')
        ->assertSee('Koreksi J-2026-0001: Pendapatan Januari')
        ->assertSee('value="2026-01-15"', false)
        ->assertSee('"account_id":'.$this->cash->id.',"debit":1000000', false);
});

test('correction button is hidden for a journal that has not been reversed', function () {
    $this->actingAs($this->admin)->get("/journals/{$this->journal->id}")->assertDontSee('Buat Jurnal Koreksi');
});
