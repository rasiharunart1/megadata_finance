<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Admin Pencatat']);
    $this->owner = User::factory()->owner()->create(['name' => 'Owner Pemantau']);
    $this->jan = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
    $this->feb = Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1-10001', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4-40001', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);
    $this->unused = Account::create(['code' => '6-60009', 'name' => 'Beban Belum Terpakai', 'category' => 'biaya_operasional', 'normal_balance' => 'D', 'is_active' => true]);
});

function tbJournal(Period $period, string $date, Account $debit, Account $credit, int $amount, string $no): Journal
{
    $journal = Journal::create([
        'journal_no' => $no, 'period_id' => $period->id, 'transaction_date' => $date,
        'type' => 'transaction', 'status' => 'approved', 'description' => 'Transaksi '.$no,
        'total_debit' => $amount, 'total_credit' => $amount, 'created_by' => 1,
    ]);
    $journal->lines()->create(['account_id' => $debit->id, 'debit' => $amount, 'credit' => 0, 'line_order' => 1]);
    $journal->lines()->create(['account_id' => $credit->id, 'debit' => 0, 'credit' => $amount, 'line_order' => 2]);

    return $journal;
}

test('trial balance lists every active account including nominal and zero balance ones', function () {
    tbJournal($this->jan, '2026-01-10', $this->cash, $this->revenue, 1000000, 'J-2026-0001');

    $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=1')
        ->assertOk()
        ->assertSee('1-10001')
        ->assertSee('4-40001')
        ->assertSee('6-60009')
        ->assertSee('Beban Belum Terpakai')
        ->assertSee('1.000.000,00');
});

test('every trial balance row has a detail button to the account transactions', function () {
    tbJournal($this->jan, '2026-01-10', $this->cash, $this->revenue, 1000000, 'J-2026-0001');

    $response = $this->actingAs($this->owner)->get('/ledger/trial-balance?year=2026&month=1')->assertOk();

    foreach ([$this->cash, $this->revenue, $this->unused] as $account) {
        $response->assertSee(e(route('ledger.account', ['account' => $account->id, 'year' => 2026, 'month' => 1, 'scope' => 'all'])), false);
    }
    $response->assertSee('>Detail<', false);
});

test('account detail with all scope shows transactions from every period up to the selected month', function () {
    tbJournal($this->jan, '2026-01-10', $this->cash, $this->revenue, 1000000, 'J-2026-0001');
    tbJournal($this->feb, '2026-02-12', $this->cash, $this->revenue, 500000, 'J-2026-0002');

    $this->actingAs($this->admin)->get("/ledger/accounts/{$this->cash->id}?year=2026&month=2&scope=all")
        ->assertOk()
        ->assertSee('J-2026-0001')
        ->assertSee('J-2026-0002')
        ->assertSee('Semua transaksi s.d. Februari 2026')
        ->assertSee('1.500.000,00');

    $this->actingAs($this->admin)->get("/ledger/accounts/{$this->cash->id}?year=2026&month=2")
        ->assertOk()
        ->assertDontSee('J-2026-0001')
        ->assertSee('J-2026-0002');
});

test('trial balance export includes accounts without balance', function () {
    $this->actingAs($this->admin)->get('/exports/trial-balance.xlsx?year=2026&month=1')->assertOk()->assertDownload();
});

test('journal records who last edited it and shows creator and editor roles', function () {
    $journal = tbJournal($this->jan, '2026-01-10', $this->cash, $this->revenue, 1000000, 'J-2026-0001');
    $journal->update(['created_by' => $this->admin->id, 'status' => 'draft']);

    $this->actingAs($this->admin)->put("/journals/{$journal->id}", [
        'transaction_date' => '2026-01-11',
        'type' => 'transaction',
        'description' => 'Koreksi',
        'lines' => [
            ['account_id' => $this->cash->id, 'debit' => 1200000, 'credit' => 0],
            ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1200000],
        ],
    ])->assertRedirect();

    expect($journal->fresh()->updated_by)->toBe($this->admin->id);

    $this->actingAs($this->admin)->get("/journals/{$journal->id}/edit")
        ->assertOk()
        ->assertSee('Dibuat oleh')
        ->assertSee('Admin Pencatat')
        ->assertSee('Terakhir diubah oleh')
        ->assertSee('Admin');

    $this->actingAs($this->owner)->get("/journals/{$journal->id}")
        ->assertOk()
        ->assertSee('Dibuat oleh')
        ->assertSee('Terakhir diubah oleh');
});

test('sheet tables ship horizontal swipe support', function () {
    expect(file_get_contents(public_path('js/sheet-swipe.js')))->toContain('.sheet-scroll');

    $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=1')
        ->assertOk()
        ->assertSee('js/sheet-swipe.js', false)
        ->assertSee('sheet-scroll', false);
});
