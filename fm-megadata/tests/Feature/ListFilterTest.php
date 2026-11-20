<?php

use App\Exports\JournalExport;
use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'admin']);
});

test('chart of accounts shows every account in the chosen category when no search text is given', function () {
    Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    Account::create(['code' => '1020', 'name' => 'Bank BRI', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    Account::create(['code' => '4010', 'name' => 'Pendapatan Jasa', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);

    $this->actingAs($this->user)->get('/accounts?category=aset_lancar&search=')
        ->assertOk()
        ->assertViewHas('accounts', fn ($accounts) => $accounts->pluck('code')->all() === ['1010', '1020']);

    $this->actingAs($this->user)->get('/accounts?category=aset_lancar&search=bri')
        ->assertViewHas('accounts', fn ($accounts) => $accounts->pluck('code')->all() === ['1020']);

    $this->actingAs($this->user)->get('/accounts?search=KAS')
        ->assertViewHas('accounts', fn ($accounts) => $accounts->pluck('code')->all() === ['1010']);
});

test('journal list filters by status or type alone when no search text is given', function () {
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $make = fn (string $no, string $status, string $type) => Journal::create([
        'journal_no' => $no, 'period_id' => $period->id, 'transaction_date' => '2026-01-10', 'type' => $type,
        'status' => $status, 'description' => 'Uji '.$no, 'total_debit' => 0, 'total_credit' => 0, 'created_by' => $this->user->id,
    ]);
    $make('J-1', 'approved', 'transaction');
    $make('J-2', 'draft', 'transaction');
    $make('J-3', 'approved', 'adjustment');

    $numbers = fn (string $query) => $this->actingAs($this->user)->get('/journals?'.$query)->assertOk()
        ->viewData('journals')->pluck('journal_no')->sort()->values()->all();

    expect($numbers('search=&status=approved&type='))->toBe(['J-1', 'J-3'])
        ->and($numbers('search=&status=&type=adjustment'))->toBe(['J-3'])
        ->and($numbers('search=&status=approved&type=transaction'))->toBe(['J-1'])
        ->and($numbers('search=J-2&status=&type='))->toBe(['J-2']);
});

test('journal search ignores letter case and the excel export honours the type filter', function () {
    $period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    foreach ([['J-1', 'transaction', 'Penjualan Ikan'], ['J-2', 'adjustment', 'Penyesuaian Stok']] as [$no, $type, $desc]) {
        Journal::create([
            'journal_no' => $no, 'period_id' => $period->id, 'transaction_date' => '2026-01-10', 'type' => $type,
            'status' => 'approved', 'description' => $desc, 'total_debit' => 0, 'total_credit' => 0, 'created_by' => $this->user->id,
        ]);
    }

    $this->actingAs($this->user)->get('/journals?search=penjualan IKAN')
        ->assertViewHas('journals', fn ($journals) => $journals->pluck('journal_no')->all() === ['J-1']);

    expect((new JournalExport(null, null, 'adjustment'))->query()->pluck('journal_no')->all())->toBe(['J-2']);
});
