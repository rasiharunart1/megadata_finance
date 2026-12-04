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
