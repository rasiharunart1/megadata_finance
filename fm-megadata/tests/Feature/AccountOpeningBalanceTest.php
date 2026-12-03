<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\User;
use App\Services\OpeningBalanceService;

beforeEach(function () {
    enterCompanyAsSuperAdmin(); // FIN-014: super admin harus masuk ke satu perusahaan
    $this->admin = User::factory()->superAdmin()->create();
});

test('account with opening balance creates a balanced opening journal plugged to laba ditahan', function () {
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'opening_balance' => '5000000',
        'is_active' => true,
    ])->assertRedirect();

    $journal = Journal::where('type', 'opening')->where('description', OpeningBalanceService::DESCRIPTION)->first();

    expect($journal)->not->toBeNull()
        ->and($journal->status)->toBe('approved')
        ->and((float) $journal->total_debit)->toBe(5000000.0)
        ->and((float) $journal->total_credit)->toBe(5000000.0);

    $retained = Account::where('is_retained_earnings', true)->first();
    expect($retained)->not->toBeNull()
        ->and($retained->category)->toBe('ekuitas')
        ->and((float) $retained->opening_balance)->toBe(5000000.0);
});

test('changing opening balance resyncs the single opening journal', function () {
    $account = Account::create(['code' => '1-10100', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D']);

    $this->actingAs($this->admin)->put("/accounts/{$account->id}", [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'opening_balance' => '1000000',
        'is_active' => true,
    ])->assertRedirect();

    $this->actingAs($this->admin)->put("/accounts/{$account->id}", [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => 'aset_lancar',
        'normal_balance' => 'D',
        'opening_balance' => '2500000',
        'is_active' => true,
    ])->assertRedirect();

    expect(Journal::where('type', 'opening')->count())->toBe(1)
        ->and((float) Journal::where('type', 'opening')->first()->total_debit)->toBe(2500000.0);
});

test('credit normal accounts post opening balance on the credit side', function () {
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '2-20100',
        'name' => 'Hutang Usaha',
        'category' => 'hutang',
        'normal_balance' => 'K',
        'opening_balance' => '750000',
        'is_active' => true,
    ])->assertRedirect();

    $account = Account::where('code', '2-20100')->first();
    $line = Journal::where('type', 'opening')->first()->lines->firstWhere('account_id', $account->id);

    expect((float) $line->credit)->toBe(750000.0)
        ->and((float) $line->debit)->toBe(0.0);
});

test('laba ditahan account cannot be deleted', function () {
    $retained = Account::retainedEarnings();

    $this->actingAs($this->admin)->delete("/accounts/{$retained->id}")
        ->assertRedirect(route('accounts.index', absolute: false))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('accounts', ['id' => $retained->id, 'is_active' => true]);
});

test('removed categories are rejected', function (string $category) {
    $this->actingAs($this->admin)->post('/accounts', [
        'code' => '1-10100',
        'name' => 'Kas',
        'category' => $category,
        'normal_balance' => 'D',
    ])->assertSessionHasErrors('category');
})->with(['aset', 'beban_bhp_uso']);

test('bulk import reads opening balance column and splits asset categories', function () {
    $data = "1-10100\tKas\taset lancar\tD\t5.000.000\n1-20100\tPeralatan\taset tidak lancar\tD\t12500000";

    $this->actingAs($this->admin)->postJson('/accounts/bulk', ['data' => $data])->assertOk();

    expect(Account::where('code', '1-10100')->value('category'))->toBe('aset_lancar')
        ->and(Account::where('code', '1-20100')->value('category'))->toBe('aset_tidak_lancar')
        ->and((float) Account::where('code', '1-20100')->value('opening_balance'))->toBe(12500000.0)
        ->and((float) Journal::where('type', 'opening')->first()->total_debit)->toBe(17500000.0);
});
