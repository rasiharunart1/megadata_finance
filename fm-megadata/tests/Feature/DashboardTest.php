<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->expense = Account::create(['code' => '6010', 'name' => 'Beban', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);

    $this->post = function (Period $period, string $date, Account $debit, Account $credit, float $amount, string $status = 'approved') {
        $journal = Journal::create([
            'journal_no' => 'J-'.uniqid(), 'period_id' => $period->id, 'transaction_date' => $date, 'type' => 'transaction',
            'status' => $status, 'total_debit' => $amount, 'total_credit' => $amount, 'created_by' => $this->user->id,
        ]);
        $journal->lines()->createMany([
            ['account_id' => $debit->id, 'debit' => $amount, 'credit' => 0, 'line_order' => 1],
            ['account_id' => $credit->id, 'debit' => 0, 'credit' => $amount, 'line_order' => 2],
        ]);
    };

    $this->jan = Period::create(['year' => 2025, 'month' => 1, 'status' => 'closed']);
    $this->feb = Period::create(['year' => 2025, 'month' => 2, 'status' => 'open']);
    // Bulan kalender tanpa transaksi approved — dashboard tidak boleh default ke sini.
    $this->empty = Period::create(['year' => now()->year, 'month' => now()->month, 'status' => 'open']);

    ($this->post)($this->jan, '2025-01-10', $this->cash, $this->revenue, 1000);
    ($this->post)($this->feb, '2025-02-10', $this->cash, $this->revenue, 500);
    ($this->post)($this->feb, '2025-02-11', $this->expense, $this->cash, 200);
    ($this->post)($this->jan, '2025-01-20', $this->expense, $this->cash, 999, 'draft');
    ($this->post)($this->empty, now()->format('Y-m-d'), $this->expense, $this->cash, 1, 'draft');
});

test('dashboard defaults to the latest period with approved journals and shows month and year to date figures', function () {
    $data = $this->actingAs($this->user)->getJson('/dashboard/data')->assertOk()->json();

    expect($data['year'])->toBe(2025)
        ->and($data['month'])->toBe(2)
        ->and($data['kpi']['revenue'])->toEqual(500)
        ->and($data['kpi']['expense'])->toEqual(200)
        ->and($data['kpi']['profit'])->toEqual(300)
        ->and($data['kpi']['revenueYtd'])->toEqual(1500)
        ->and($data['kpi']['expenseYtd'])->toEqual(200)
        ->and($data['kpi']['profitYtd'])->toEqual(1300);
});

test('pending approvals count drafts across all periods', function () {
    $data = $this->actingAs($this->user)->getJson('/dashboard/data?year=2025&month=1')->assertOk()->json();

    expect($data['kpi']['pending'])->toBe(2)
        ->and($data['kpi']['revenue'])->toEqual(1000)
        ->and($data['kpi']['revenueYtd'])->toEqual(1000);
});

test('dashboard page renders the period picker with the selected month', function () {
    $this->actingAs($this->user)->get('/dashboard?year=2025&month=1')
        ->assertOk()
        ->assertSee('Januari 2025')
        ->assertSee('Tahun berjalan');
});

test('dashboard analytics compare with previous month and break down composition', function () {
    $this->cash->update(['is_cash' => true]);

    $a = $this->actingAs($this->user)->getJson('/dashboard/data?year=2025&month=2')->assertOk()->json('analytics');

    // Februari vs Januari: pendapatan 500 vs 1000 (turun 50%), laba 300, margin 60%.
    expect($a['previousLabel'])->toBe('Januari 2025')
        ->and($a['tiles']['revenue']['value'])->toEqual(500)
        ->and($a['tiles']['revenue']['previous'])->toEqual(1000)
        ->and($a['tiles']['revenue']['deltaPct'])->toEqual(-50.0)
        ->and($a['tiles']['profit']['value'])->toEqual(300)
        ->and($a['tiles']['profit']['margin'])->toEqual(60.0)
        ->and($a['ytd']['revenue'])->toEqual(1500);

    // Kas: Jan +1000; Feb +500 -200 → saldo akhir 1300, arus bersih 300.
    expect($a['tiles']['cash']['value'])->toEqual(1300)
        ->and($a['tiles']['cash']['net'])->toEqual(300)
        ->and(collect($a['trend'])->pluck('label')->all())->toBe(['Jan 2025', 'Feb 2025']);

    // Komposisi beban: satu akun = 100%.
    expect($a['expenseMix']['items'])->toHaveCount(1)
        ->and($a['expenseMix']['items'][0]['code'])->toBe('6010')
        ->and($a['expenseMix']['items'][0]['share'])->toEqual(100.0);

    $ratios = collect($a['ratios'])->keyBy('key');
    expect($ratios['margin']['status'])->toBe('good')
        ->and($ratios['expense_ratio']['value'])->toEqual(40.0)
        // rata-rata kas keluar 2 bulan = 100 → 1300 / 100 = 13 bulan
        ->and($ratios['runway']['value'])->toEqual(13.0);

    expect(collect($a['insights'])->pluck('text')->implode(' '))
        ->toContain('Pendapatan turun 50,0% dibanding Januari 2025');

    expect($a['bookkeeping']['approved'])->toBe(2)
        ->and($a['bookkeeping']['draft'])->toBe(0);
});

test('dashboard composition folds the tail into lainnya', function () {
    foreach (range(1, 7) as $i) {
        $account = Account::create(['code' => '60'.(20 + $i), 'name' => 'Beban '.$i, 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
        ($this->post)($this->feb, '2025-02-15', $account, $this->cash, 10 * $i);
    }

    $mix = $this->actingAs($this->user)->getJson('/dashboard/data?year=2025&month=2')->json('analytics.expenseMix');

    expect($mix['items'])->toHaveCount(6)
        ->and($mix['items'][0]['code'])->toBe('6010')
        ->and($mix['items'][5]['code'])->toBeNull()
        ->and($mix['items'][5]['name'])->toBe('Lainnya (3 akun)')
        ->and($mix['total'])->toEqual(480);
});
