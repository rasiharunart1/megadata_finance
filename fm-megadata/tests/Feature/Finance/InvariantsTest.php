<?php

/**
 * Invariant: aturan yang harus selalu benar apa pun isi jurnalnya. Data acak tetapi deterministik
 * (seed tetap) sehingga hasilnya bisa diulang. Data fiktif.
 */

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\User;
use App\Services\CashFlowService;
use App\Services\ClosingService;
use App\Services\EquityChangeService;
use App\Services\IncomeStatementService;
use App\Services\LedgerService;
use Carbon\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Finance\FinanceFixtures as Fx;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->accounts = Fx::chart();
    $this->periods = [];
    foreach ([1, 2, 3] as $month) {
        $this->periods[$month] = Period::create(['year' => 2026, 'month' => $month, 'status' => 'open']);
    }

    // 60 jurnal seimbang, campuran penjualan ber-PPN, biaya, modal, beli peralatan, bunga, biaya bank.
    mt_srand(20261124);
    $a = $this->accounts;
    $amount = fn () => mt_rand(1000, 500_000_000); // sen
    for ($i = 0; $i < 60; $i++) {
        $month = [1, 2, 3][$i % 3];
        $date = sprintf('2026-%02d-%02d', $month, mt_rand(1, 28));
        $gross = $amount();
        $kind = $i % 6;
        $payWith = mt_rand(0, 1) ? $a['cash'] : $a['bank'];

        if ($kind === 0) { // penjualan ber-PPN 11% (inklusif)
            $dpp = (int) round($gross / 1.11);
            $tax = $gross - $dpp;
            $lines = [[$payWith, Fx::fromCents($gross), '0'], [$a['revenue'], '0', Fx::fromCents($dpp)], [$a['ppnOut'], '0', Fx::fromCents($tax)]];
        } elseif ($kind === 1) { // biaya gaji tunai
            $lines = [[$a['opex'], Fx::fromCents($gross), '0'], [$payWith, '0', Fx::fromCents($gross)]];
        } elseif ($kind === 2) { // setoran modal
            $lines = [[$payWith, Fx::fromCents($gross), '0'], [$a['capital'], '0', Fx::fromCents($gross)]];
        } elseif ($kind === 3) { // beli peralatan sebagian hutang
            $paid = intdiv($gross, 3);
            $lines = [[$a['equipment'], Fx::fromCents($gross), '0'], [$payWith, '0', Fx::fromCents($paid)], [$a['payable'], '0', Fx::fromCents($gross - $paid)]];
        } elseif ($kind === 4) { // HPP dan pendapatan lain
            $lines = [[$a['cogs'], Fx::fromCents($gross), '0'], [$a['payable'], '0', Fx::fromCents($gross)]];
        } else { // bunga bank dan biaya admin bank
            $fee = intdiv($gross, 50);
            $lines = [[$a['bank'], Fx::fromCents($gross - $fee), '0'], [$a['otherExpense'], Fx::fromCents($fee), '0'], [$a['otherIncome'], '0', Fx::fromCents($gross)]];
        }

        Fx::post($this->periods[$month], $date, $lines);
    }

    $this->trialBalance = fn (int $month = 3) => $this->actingAs($this->admin)->get("/ledger/trial-balance?year=2026&month={$month}")->assertOk();
    $this->balanceSheet = fn (int $month = 3) => $this->actingAs($this->admin)->get("/reports/balance-sheet?year=2026&month={$month}")->assertOk();
    $this->netProfit = function (int $month = 3) {
        $t = app(IncomeStatementService::class)->ytdTotals(2026, $month);

        return $t['revenue'] - $t['cogs'] - $t['opex'] + $t['otherIncome'] - $t['otherExpense'];
    };
});

test('setiap jurnal: total header = jumlah baris dan debit = kredit (dihitung BCMath)', function () {
    foreach (Journal::with('lines')->get() as $journal) {
        $debit = '0';
        $credit = '0';
        foreach ($journal->lines as $line) {
            $debit = bcadd($debit, (string) $line->debit, 2);
            $credit = bcadd($credit, (string) $line->credit, 2);
        }

        expect(bccomp($debit, $credit, 2))->toBe(0, "Jurnal {$journal->journal_no} tidak seimbang")
            ->and(bccomp($debit, (string) $journal->total_debit, 2))->toBe(0)
            ->and(bccomp($credit, (string) $journal->total_credit, 2))->toBe(0);
    }
});

test('Neraca Saldo: total debit = total kredit pada setiap bulan', function () {
    foreach ([1, 2, 3] as $month) {
        $response = ($this->trialBalance)($month);

        expect($response->viewData('totalDebit'))->toEqualWithDelta($response->viewData('totalCredit'), 0.005);
    }
});

test('Neraca: Aset = Kewajiban + Ekuitas pada setiap bulan', function () {
    foreach ([1, 2, 3] as $month) {
        $r = ($this->balanceSheet)($month);

        expect($r->viewData('totalAssets'))
            ->toEqualWithDelta($r->viewData('totalLiabilities') + $r->viewData('totalEquity'), 0.005);
    }
});

test('Laba Rugi tahun berjalan = laba/rugi tahun berjalan di Neraca', function () {
    foreach ([1, 2, 3] as $month) {
        $r = ($this->balanceSheet)($month);

        expect(($this->netProfit)($month))->toEqualWithDelta($r->viewData('currentYearEarnings'), 0.005);
    }
});

test('Perubahan Ekuitas: ekuitas akhir = total ekuitas di Neraca', function () {
    $equity = app(EquityChangeService::class)->compute(2026, 3);
    $r = ($this->balanceSheet)(3);

    expect($equity['closingEquity'])->toEqualWithDelta($r->viewData('totalEquity'), 0.005);
});

test('Arus Kas: kas akhir = saldo seluruh akun kas/bank dari jurnal approved', function () {
    $cashIds = Account::where('is_cash', true)->pluck('id');
    $expected = '0';
    foreach (JournalLine::whereIn('account_id', $cashIds)->get() as $line) {
        $expected = bcadd($expected, bcsub((string) $line->debit, (string) $line->credit, 2), 2);
    }

    $report = app(CashFlowService::class)->forMonth(2026, 3);

    expect($report['closing'])->toEqualWithDelta((float) $expected, 0.005)
        ->and($report['opening'] + $report['net'])->toEqualWithDelta($report['closing'], 0.005);
});

test('Arus Kas: kas akhir bulan ini = kas awal bulan berikutnya', function () {
    $feb = app(CashFlowService::class)->forMonth(2026, 2);
    $mar = app(CashFlowService::class)->forMonth(2026, 3);

    expect($feb['closing'])->toEqualWithDelta($mar['opening'], 0.005);
});

test('Buku Besar: saldo akhir tiap akun = saldo di Neraca Saldo', function () {
    $sections = app(LedgerService::class)->sections(Carbon::create(2026, 3, 1), Carbon::create(2026, 3, 31));
    $trial = ($this->trialBalance)(3)->viewData('rows')->keyBy('code');

    foreach ($sections as $section) {
        $row = $trial[$section->account->code];
        $trialBalance = $section->account->normal_balance === 'D' ? $row->debit - $row->credit : $row->credit - $row->debit;

        expect($section->closing)->toEqualWithDelta($trialBalance, 0.01, "Akun {$section->account->code}");
    }
});

test('setelah tutup buku Maret: Neraca Saldo & Neraca tetap seimbang, laba tidak berubah', function () {
    $profitBefore = ($this->netProfit)(3);
    $equityBefore = ($this->balanceSheet)(3)->viewData('totalEquity');

    app(ClosingService::class)->closePeriod($this->periods[3], $this->admin->id);

    $trial = ($this->trialBalance)(3);
    $bs = ($this->balanceSheet)(3);

    expect($trial->viewData('totalDebit'))->toEqualWithDelta($trial->viewData('totalCredit'), 0.005)
        ->and($bs->viewData('totalAssets'))->toEqualWithDelta($bs->viewData('totalLiabilities') + $bs->viewData('totalEquity'), 0.005)
        ->and($bs->viewData('totalEquity'))->toEqualWithDelta($equityBefore, 0.005)
        ->and(($this->netProfit)(3))->toEqualWithDelta($profitBefore, 0.005);
});

test('API neraca sama dengan neraca web (satu sumber kebenaran)', function () {
    $web = ($this->balanceSheet)(3);
    Sanctum::actingAs($this->admin);
    $api = $this->getJson('/api/v1/reports/balance-sheet?year=2026&month=3')->assertOk();

    expect((float) $api->json('total_assets'))->toEqualWithDelta($web->viewData('totalAssets'), 0.005)
        ->and((float) $api->json('total_liabilities'))->toEqualWithDelta($web->viewData('totalLiabilities'), 0.005)
        ->and((float) $api->json('total_equity'))->toEqualWithDelta($web->viewData('totalEquity'), 0.005);
});
