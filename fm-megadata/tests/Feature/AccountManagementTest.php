<?php

use App\Models\Account;
use App\Models\User;

beforeEach(function () {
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
        'category' => 'aset',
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
        'category' => 'aset',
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
        'category' => 'aset',
        'normal_balance' => 'D',
    ]);

    $response = $this->actingAs($this->superAdmin)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas Duplikat',
        'category' => 'aset',
        'normal_balance' => 'D',
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('code');
});

test('child account can be created with parent', function () {
    $parent = Account::create([
        'code' => '1-10000',
        'name' => 'Aset Lancar',
        'category' => 'aset',
        'normal_balance' => 'D',
    ]);

    $response = $this->actingAs($this->superAdmin)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset',
        'normal_balance' => 'D',
        'parent_id' => $parent->id,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('accounts.index', absolute: false));
    $this->assertDatabaseHas('accounts', [
        'code' => '1-10100',
        'parent_id' => $parent->id,
    ]);
});

test('operator can view but not create accounts', function () {
    $operator = User::factory()->create();

    $viewResponse = $this->actingAs($operator)->get('/accounts');
    $viewResponse->assertOk();

    $createResponse = $this->actingAs($operator)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset',
        'normal_balance' => 'D',
        'is_active' => true,
    ]);

    $createResponse->assertForbidden();
});

test('account with journal lines is deactivated not deleted', function () {
    $account = Account::create([
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset',
        'normal_balance' => 'D',
    ]);

    // Simulate journal line existence via direct relation
    $journal = App\Models\Journal::factory()->create();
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
