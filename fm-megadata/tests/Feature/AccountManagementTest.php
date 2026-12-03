<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    enterCompanyAsSuperAdmin(); // FIN-014: super admin harus masuk ke satu perusahaan
    $this->superAdmin = User::factory()->superAdmin()->create();
});

test('coa index renders empty state', function () {
    $response = $this->actingAs($this->superAdmin)->get('/accounts');

    $response->assertOk();
    $response->assertSee('Chart of Accounts');
    $response->assertSee('Belum ada akun');
});

test('super admin can create account with valid prefix', function () {
    $response = $this->actingAs($this->superAdmin)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('accounts.index', absolute: false));
    $this->assertDatabaseHas('accounts', [
        'code' => '1-10100',
        'name' => 'Kas',
    ]);
});

test('account code prefix must match category', function () {
    $response = $this->actingAs($this->superAdmin)->post('/accounts', [
        'code' => '2-10100',
        'name' => 'Kas Salah Kategori',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'is_active' => true,
    ]);

    $response->assertStatus(422);
    $this->assertDatabaseMissing('accounts', ['code' => '2-10100']);
});

test('account code must be unique', function () {
    Account::create([
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
    ]);

    $response = $this->actingAs($this->superAdmin)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas Duplikat',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('code');
});

test('operator can view but not create accounts', function () {
    $operator = User::factory()->create();

    $viewResponse = $this->actingAs($operator)->get('/accounts');
    $viewResponse->assertOk();

    $createResponse = $this->actingAs($operator)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'is_active' => true,
    ]);

    $createResponse->assertForbidden();
});

test('account with journal lines is deactivated not deleted', function () {
    $account = Account::create([
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
    ]);

    // Simulate journal line existence via direct relation
    $journal = Journal::factory()->create();
    $account->journalLines()->create([
        'journal_id' => $journal->id,
        'debit' => 100000,
        'credit' => 0,
        'line_order' => 1,
    ]);

    $response = $this->actingAs($this->superAdmin)->delete("/accounts/{$account->id}");

    $response->assertRedirect(route('accounts.index', absolute: false));
    $this->assertDatabaseHas('accounts', [
        'id' => $account->id,
        'is_active' => false,
    ]);
});

test('next code suggestion continues the highest code of the category', function () {
    Account::create(['code' => '1-10001', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    Account::create(['code' => '1-10120', 'name' => 'Bank', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);

    $this->actingAs($this->superAdmin)->getJson('/accounts/next-code?category=aset_lancar')
        ->assertOk()->assertJson(['code' => '1-10121']);
});

test('next code suggestion starts a fresh category and skips used codes', function () {
    $this->actingAs($this->superAdmin)->getJson('/accounts/next-code?category=hutang')
        ->assertOk()->assertJson(['code' => '2-20001']);
    $this->actingAs($this->superAdmin)->getJson('/accounts/next-code?category=aset_tidak_lancar')
        ->assertOk()->assertJson(['code' => '1-20001']);

    // kode 1-20001 sudah dipakai kategori lain: dilewati
    Account::create(['code' => '1-20001', 'name' => 'Peralatan', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->actingAs($this->superAdmin)->getJson('/accounts/next-code?category=aset_tidak_lancar')
        ->assertOk()->assertJson(['code' => '1-20002']);
});

test('next code suggestion rejects an unknown category and non admins', function () {
    $this->actingAs($this->superAdmin)->getJson('/accounts/next-code?category=xyz')->assertStatus(422);
    $this->actingAs(User::factory()->create(['role' => 'owner']))->getJson('/accounts/next-code?category=hutang')->assertStatus(403);
});

test('account code is locked once the account is used in a journal', function () {
    $used = Account::create(['code' => '1-10001', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $unused = Account::create(['code' => '1-10002', 'name' => 'Bank', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $other = Account::create(['code' => '3-30001', 'name' => 'Modal', 'category' => 'ekuitas', 'normal_balance' => 'K', 'is_active' => true]);

    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $journal = Journal::create([
        'journal_no' => 'J-2026-0001', 'period_id' => $period->id, 'transaction_date' => '2026-01-05', 'type' => 'transaction',
        'status' => 'approved', 'description' => 'Uji', 'total_debit' => 100, 'total_credit' => 100, 'created_by' => $this->superAdmin->id,
    ]);
    $journal->lines()->create(['account_id' => $used->id, 'debit' => 100, 'credit' => 0, 'line_order' => 1]);
    $journal->lines()->create(['account_id' => $other->id, 'debit' => 0, 'credit' => 100, 'line_order' => 2]);

    $this->actingAs($this->superAdmin)->put("/accounts/{$used->id}", [
        'code' => '1-10009', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => '1',
    ])->assertSessionHasErrors('code');
    expect($used->fresh()->code)->toBe('1-10001');

    // nama tetap boleh berubah, kode yang sama tidak dianggap perubahan
    $this->actingAs($this->superAdmin)->put("/accounts/{$used->id}", [
        'code' => '1-10001', 'name' => 'Kas Besar', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => '1',
    ])->assertRedirect();
    expect($used->fresh()->name)->toBe('Kas Besar');

    // akun belum dipakai: kode boleh diganti
    $this->actingAs($this->superAdmin)->put("/accounts/{$unused->id}", [
        'code' => '1-10050', 'name' => 'Bank', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => '1',
    ])->assertRedirect();
    expect($unused->fresh()->code)->toBe('1-10050');

    $this->actingAs($this->superAdmin)->get("/accounts/{$used->id}/edit")->assertOk()->assertSee('Kode dikunci');
});

test('account normal balance must match its category unless marked as a contra account', function () {
    $payload = ['code' => '1-10900', 'name' => 'Akumulasi Penyusutan Uji', 'category' => 'aset_lancar', 'normal_balance' => 'K', 'is_active' => '1'];

    $this->actingAs($this->superAdmin)->post('/accounts', $payload)->assertSessionHasErrors('normal_balance');
    expect(Account::where('code', '1-10900')->exists())->toBeFalse();

    $this->actingAs($this->superAdmin)->post('/accounts', $payload + ['is_contra' => '1'])->assertRedirect();
    expect(Account::where('code', '1-10900')->value('is_contra'))->toBeTrue();

    $this->actingAs($this->superAdmin)->post('/accounts', ['code' => '1-10901', 'name' => 'Kas Uji', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_contra' => '1', 'is_active' => '1'])->assertRedirect();
    expect(Account::where('code', '1-10901')->value('is_contra'))->toBeFalse();
});

test('changing the category to one that mismatches the normal balance is rejected on update', function () {
    $account = Account::create(['code' => '4-40900', 'name' => 'Pendapatan Uji', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);

    $this->actingAs($this->superAdmin)->put("/accounts/{$account->id}", [
        'code' => '6-60900', 'name' => 'Pendapatan Uji', 'category' => 'biaya_operasional', 'normal_balance' => 'K', 'is_active' => '1',
    ])->assertSessionHasErrors('normal_balance');

    expect($account->fresh()->category)->toBe('pendapatan');
});

test('abnormal balance detection follows the account normal balance', function () {
    $debitAccount = new Account(['normal_balance' => 'D']);
    $creditAccount = new Account(['normal_balance' => 'K']);

    expect($debitAccount->hasAbnormalBalance(100.0))->toBeFalse()
        ->and($debitAccount->hasAbnormalBalance(-100.0))->toBeTrue()
        ->and($creditAccount->hasAbnormalBalance(-100.0))->toBeFalse()
        ->and($creditAccount->hasAbnormalBalance(100.0))->toBeTrue()
        ->and($debitAccount->hasAbnormalBalance(-0.09))->toBeFalse()
        ->and($creditAccount->hasAbnormalBalance(0.09))->toBeFalse()
        ->and($creditAccount->hasAbnormalBalance(1.5))->toBeTrue();
});
