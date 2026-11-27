<?php

/**
 * Tes audit akuntansi (docs/finance-audit). Data fiktif, database tes in-memory.
 * Tes yang menunjukkan defek terkonfirmasi ditandai ->skip() dengan ID temuan setelah
 * dijalankan dan gagal; hasil eksekusinya tercatat di docs/finance-audit/07-TEST-RESULTS.md.
 */

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\User;
use App\Services\CashFlowService;
use App\Services\EquityChangeService;
use App\Services\JournalService;
use App\Services\LedgerService;
use App\Services\Reports\BalanceSheetReport;
use App\Services\Reports\EquityChangeReport;
use App\Services\Reports\IncomeStatementReport;
use App\Services\Reports\PeriodFilter;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 3, 'status' => 'open']);

    $make = fn (string $code, string $name, string $category, string $nb, array $extra = []) => Account::create(
        ['code' => $code, 'name' => $name, 'category' => $category, 'normal_balance' => $nb, 'is_active' => true] + $extra
    );
    $this->cash = $make('1010', 'Kas', 'aset_lancar', 'D', ['is_cash' => true]);
    $this->receivable = $make('1100', 'Piutang Usaha', 'aset_lancar', 'D');
    $this->equipment = $make('1500', 'Peralatan', 'aset_tidak_lancar', 'D');
    $this->payable = $make('2100', 'Hutang Usaha', 'hutang', 'K');
    $this->capital = $make('3100', 'Modal Pemilik', 'ekuitas', 'K');
    $this->revenue = $make('4100', 'Pendapatan Jasa', 'pendapatan', 'K');
    $this->expense = $make('6100', 'Beban Gaji', 'biaya_operasional', 'D');

    // Jurnal approved langsung (fixture), lewat model agar tidak bergantung pada alur UI.
    $this->post = function (string $date, array $lines, string $status = 'approved', ?Period $period = null) {
        $journal = Journal::create([
            'journal_no' => 'J-AUD-'.uniqid(), 'period_id' => ($period ?? $this->period)->id, 'transaction_date' => $date,
            'type' => 'transaction', 'status' => $status,
            'total_debit' => collect($lines)->sum(1), 'total_credit' => collect($lines)->sum(2), 'created_by' => $this->admin->id,
        ]);
        foreach ($lines as $i => [$account, $debit, $credit]) {
            $journal->lines()->create(['account_id' => $account->id, 'debit' => $debit, 'credit' => $credit, 'line_order' => $i + 1]);
        }

        return $journal;
    };

    // Laporan format template (Reports\*) untuk Maret 2026.
    $this->balanceSheet = fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 3));
    $this->incomeStatement = fn () => app(IncomeStatementReport::class)->generate(PeriodFilter::monthly(2026, 3));
    $this->equityRow = fn (array $bs, string $name) => collect($bs['equity']['rows'])->firstWhere('name', $name)['amount'] ?? '0.00';

    // Baris akun Kas/Bank wajib membawa Kode Arus Kas (template Excel).
    $this->flowCode = CashFlowCode::create(['code' => 'OPR-001', 'name' => 'Penerimaan Pelanggan', 'activity' => 'operasi']);
    $this->servicePayload = fn (array $lines, string $date = '2026-03-10', int $month = 3) => [
        'transaction_date' => $date, 'type' => 'transaction', 'description' => 'Audit', 'year' => 2026, 'month' => $month,
        'lines' => array_map(fn ($l) => ['account_id' => $l[0]->id, 'debit' => $l[1], 'credit' => $l[2],
            'cash_flow_code_id' => $l[0]->is_cash ? $this->flowCode->id : null], $lines),
    ];
});

// ---------- A. Double entry ----------

test('AUD-A1 balanced journal is accepted as draft with matching totals', function () {
    $journal = app(JournalService::class)->create(($this->servicePayload)([[$this->cash, 150000.50, 0], [$this->revenue, 0, 150000.50]]), $this->admin->id);

    expect($journal->status)->toBe('draft')
        ->and((float) $journal->total_debit)->toBe(150000.5)
        ->and((float) $journal->total_credit)->toBe(150000.5)
        ->and($journal->lines()->count())->toBe(2);
});

test('AUD-A2 unbalanced journal is rejected and nothing is stored', function () {
    expect(fn () => app(JournalService::class)->create(($this->servicePayload)([[$this->cash, 100, 0], [$this->revenue, 0, 90]]), $this->admin->id))
        ->toThrow(ValidationException::class);
    expect(Journal::count())->toBe(0)->and(JournalLine::count())->toBe(0);
});

test('AUD-A3 zero-value line, single line and both-sided line are rejected', function () {
    $svc = app(JournalService::class);
    expect(fn () => $svc->create(($this->servicePayload)([[$this->cash, 0, 0], [$this->revenue, 0, 0]]), $this->admin->id))->toThrow(ValidationException::class)
        ->and(fn () => $svc->create(($this->servicePayload)([[$this->cash, 100, 0]]), $this->admin->id))->toThrow(ValidationException::class)
        ->and(fn () => $svc->create(($this->servicePayload)([[$this->cash, 100, 100], [$this->revenue, 0, 0]]), $this->admin->id))->toThrow(ValidationException::class);
});

test('AUD-A4 negative amounts are rejected at the HTTP boundary', function () {
    $payload = ($this->servicePayload)([[$this->cash, -100, 0], [$this->revenue, -100, 0]]);
    $this->actingAs($this->admin)->post('/journals', $payload)->assertSessionHasErrors(['lines.0.debit', 'lines.1.debit']);
    expect(Journal::count())->toBe(0);
});

test('AUD-A5 negative amounts are rejected by the journal service itself', function () {
    // Balanced in total (0 = 0) but economically meaningless.
    expect(fn () => app(JournalService::class)->create(($this->servicePayload)([[$this->cash, -100, 0], [$this->revenue, 100, 0]]), $this->admin->id))
        ->toThrow(ValidationException::class, 'Nominal debit/kredit tidak boleh negatif. Untuk membalik, pindahkan nilainya ke sisi seberang.');
});

test('AUD-A6 approving twice does not duplicate postings', function () {
    $journal = ($this->post)('2026-03-05', [[$this->cash, 500, 0], [$this->revenue, 0, 500]], 'draft');
    $this->actingAs($this->admin)->post("/journals/{$journal->id}/approve");
    $this->actingAs($this->admin)->post("/journals/{$journal->id}/approve");

    expect(Journal::where('status', 'approved')->count())->toBe(1)
        ->and((float) JournalLine::where('account_id', $this->cash->id)->sum('debit'))->toBe(500.0);
});

test('AUD-A7 transaction date must fall inside the selected accounting period', function () {
    $payload = ($this->servicePayload)([[$this->cash, 100, 0], [$this->revenue, 0, 100]], '2025-07-15', 3);

    expect(fn () => app(JournalService::class)->create($payload, $this->admin->id))->toThrow(ValidationException::class);

    $journal = app(JournalService::class)->create(($this->servicePayload)([[$this->cash, 100, 0], [$this->revenue, 0, 100]], '2026-03-15', 3), $this->admin->id);
    expect(fn () => app(JournalService::class)->updateDraft($journal, ['transaction_date' => '2026-04-01', 'lines' => $payload['lines']]))
        ->toThrow(ValidationException::class);
});

test('AUD-A8 maker-checker: the creator cannot approve their own journal', function () {
    $journal = ($this->post)('2026-03-05', [[$this->cash, 500, 0], [$this->revenue, 0, 500]], 'draft');
    $this->actingAs($this->admin)->post("/journals/{$journal->id}/approve");

    expect($journal->fresh()->status)->toBe('draft');
})->skip('CTL-01 accepted by the owner (2026-11-20): admins may approve their own journals.');

// ---------- B/C. Ledger & trial balance ----------

test('AUD-C1 trial balance is balanced and ledger closing equals opening plus movements', function () {
    $prev = Period::create(['year' => 2026, 'month' => 2, 'status' => 'open']);
    ($this->post)('2026-02-01', [[$this->cash, 10000, 0], [$this->capital, 0, 10000]], 'approved', $prev);
    ($this->post)('2026-03-02', [[$this->cash, 2500, 0], [$this->revenue, 0, 2500]]);
    ($this->post)('2026-03-02', [[$this->expense, 1000, 0], [$this->cash, 0, 1000]]);
    ($this->post)('2026-03-03', [[$this->expense, 999, 0], [$this->cash, 0, 999]], 'draft');

    $tb = $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=3')->viewData('rows');
    expect(round($tb->sum('debit'), 2))->toBe(round($tb->sum('credit'), 2));

    $sections = app(LedgerService::class)->sections(Carbon\Carbon::parse('2026-03-01'), Carbon\Carbon::parse('2026-03-31'));
    $cash = $sections->first(fn ($s) => $s->account->id === $this->cash->id);
    expect($cash->opening)->toBe(10000.0)
        ->and($cash->closing)->toBe(10000.0 + 2500 - 1000)
        ->and($cash->closing)->toBe($cash->opening + $cash->total_debit - $cash->total_credit);
});

// ---------- D. Report relationships ----------

test('AUD-D1 balance sheet equation holds: assets = liabilities + equity', function () {
    ($this->post)('2026-03-01', [[$this->cash, 50000, 0], [$this->capital, 0, 50000]]);
    ($this->post)('2026-03-02', [[$this->equipment, 20000, 0], [$this->payable, 0, 20000]]);
    ($this->post)('2026-03-03', [[$this->receivable, 8000, 0], [$this->revenue, 0, 8000]]);
    ($this->post)('2026-03-04', [[$this->expense, 3000, 0], [$this->cash, 0, 3000]]);

    $data = ($this->balanceSheet)();

    expect($data['totalAssets'])->toBe('75000.00')
        ->and($data['totalLiabilitiesEquity'])->toBe('75000.00')
        ->and($data['balanced'])->toBeTrue()
        ->and($data['currentEarnings'])->toBe('5000.00');
});

test('AUD-D2 income statement nets contra entries (sales returns, expense refunds)', function () {
    ($this->post)('2026-03-01', [[$this->cash, 1000, 0], [$this->revenue, 0, 1000]]);
    ($this->post)('2026-03-02', [[$this->revenue, 100, 0], [$this->cash, 0, 100]]);    // retur penjualan
    ($this->post)('2026-03-03', [[$this->expense, 400, 0], [$this->cash, 0, 400]]);
    ($this->post)('2026-03-04', [[$this->cash, 50, 0], [$this->expense, 0, 50]]);      // refund beban

    $data = ($this->incomeStatement)();

    expect($data['revenue'])->toBe('900.00')
        ->and($data['opex'])->toBe('350.00')
        ->and($data['netProfit'])->toBe('550.00')
        ->and(($this->balanceSheet)()['currentEarnings'])->toBe('550.00')
        ->and($data['groups']['pendapatan']['rows'][0]['amount'])->toBe('900.00');

    $dashboard = $this->actingAs($this->admin)->getJson('/dashboard/data?year=2026&month=3')->json('kpi');
    expect($dashboard['revenue'])->toEqual(900)
        ->and($dashboard['expense'])->toEqual(350)
        ->and($dashboard['profit'])->toEqual(550);
});

test('AUD-D2b closing journals do not zero out the income statement', function () {
    ($this->post)('2026-03-01', [[$this->cash, 1000, 0], [$this->revenue, 0, 1000]]);
    ($this->post)('2026-03-02', [[$this->expense, 400, 0], [$this->cash, 0, 400]]);
    ($this->post)('2026-03-31', [[$this->revenue, 1000, 0], [$this->expense, 0, 400], [$this->capital, 0, 600]])
        ->update(['type' => 'closing']);

    $data = ($this->incomeStatement)();

    expect($data['revenue'])->toBe('1000.00')
        ->and($data['opex'])->toBe('400.00')
        ->and($data['netProfit'])->toBe('600.00');
});

test('AUD-D6 balance sheet separates unclosed prior-year profit from current-year profit (ACC-04)', function () {
    $prior = Period::create(['year' => 2025, 'month' => 12, 'status' => 'open']);
    ($this->post)('2025-12-10', [[$this->cash, 700, 0], [$this->revenue, 0, 700]], 'approved', $prior);
    ($this->post)('2026-03-01', [[$this->cash, 1000, 0], [$this->revenue, 0, 1000]]);
    ($this->post)('2026-03-02', [[$this->expense, 400, 0], [$this->cash, 0, 400]]);

    $bs = ($this->balanceSheet)();
    $pl = ($this->incomeStatement)();

    // Laba 2025 yang belum ditutup tampil sebagai Laba Ditahan; laba 2026 sebagai Laba Periode Berjalan.
    expect(($this->equityRow)($bs, 'Laba Ditahan'))->toBe('700.00')
        ->and($bs['currentEarnings'])->toBe('600.00')
        ->and($bs['currentEarnings'])->toBe($pl['netProfit'])
        ->and(bcadd(($this->equityRow)($bs, 'Laba Ditahan'), ($this->equityRow)($bs, 'Laba Periode Berjalan'), 2))->toBe('1300.00')
        ->and($bs['balanced'])->toBeTrue();
});

test('AUD-D3 net income reconciles with equity movement (statement of changes in equity)', function () {
    ($this->post)('2026-03-01', [[$this->cash, 10000, 0], [$this->capital, 0, 10000]]);
    ($this->post)('2026-03-02', [[$this->cash, 3000, 0], [$this->revenue, 0, 3000]]);
    ($this->post)('2026-03-03', [[$this->expense, 1200, 0], [$this->cash, 0, 1200]]);

    $eq = app(EquityChangeService::class)->compute(2026, 3);
    $bs = ($this->balanceSheet)();

    expect($eq['netProfit'])->toBe(1800.0)
        ->and(sprintf('%.2f', $eq['closingEquity']))->toBe($bs['totalEquity'])
        ->and(app(EquityChangeReport::class)->generate(PeriodFilter::monthly(2026, 3))['closingEquity'])->toBe($bs['totalEquity']);
});

test('AUD-D4 cash flow closing balance equals the cash account balance', function () {
    ($this->post)('2026-03-01', [[$this->cash, 10000, 0], [$this->capital, 0, 10000]]);
    ($this->post)('2026-03-02', [[$this->cash, 3000, 0], [$this->revenue, 0, 3000]]);
    ($this->post)('2026-03-03', [[$this->equipment, 4000, 0], [$this->cash, 0, 4000]]);

    $report = app(CashFlowService::class)->forMonth(2026, 3);
    $cashBalance = (float) JournalLine::where('account_id', $this->cash->id)->sum(DB::raw('debit - credit'));

    expect(round($report['closing'], 2))->toBe($cashBalance);
});

test('AUD-D5 reversal + approval nets the original to zero in every report', function () {
    $original = ($this->post)('2026-03-05', [[$this->cash, 700, 0], [$this->revenue, 0, 700]]);
    $reversal = app(JournalService::class)->reverse($original, $this->admin->id);
    $reversal->update(['status' => 'approved']);

    $tb = $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=3')->viewData('rows');
    $bs = ($this->balanceSheet)();

    expect($tb->sum('debit'))->toEqual(0)
        ->and($bs['totalAssets'])->toBe('0.00')
        ->and($bs['currentEarnings'])->toBe('0.00');
});

// ---------- E. Precision ----------

test('AUD-E1 decimal precision: many small amounts do not drift', function () {
    for ($i = 0; $i < 30; $i++) {
        ($this->post)('2026-03-10', [[$this->cash, 0.10, 0], [$this->revenue, 0, 0.10]]);
    }
    $tb = $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=3')->viewData('rows');

    expect(round($tb->sum('debit'), 2))->toBe(3.0)
        ->and(round($tb->sum('debit') - $tb->sum('credit'), 2))->toEqual(0.0);
});

// ---------- F. Audit trail ----------

test('AUD-F1 editing an approved journal is logged with its previous state', function () {
    $journal = ($this->post)('2026-03-05', [[$this->cash, 500, 0], [$this->revenue, 0, 500]]);
    $payload = ($this->servicePayload)([[$this->cash, 800, 0], [$this->revenue, 0, 800]], '2026-03-05');

    $this->actingAs($this->admin)->put("/journals/{$journal->id}", $payload)->assertRedirect();

    $log = Activity::where('subject_id', $journal->id)->latest('id')->first();
    expect((float) $journal->fresh()->total_debit)->toBe(800.0)
        ->and($journal->fresh()->status)->toBe('approved')
        ->and($log->description)->toContain('terkonfirmasi')
        ->and((float) $log->properties['sebelum']['total'])->toBe(500.0)
        // CTL-02: isi baris lengkap sebelum dan sesudah ikut tersimpan.
        ->and($log->properties['sebelum']['baris'])->toHaveCount(2)
        ->and($log->properties['sebelum']['baris'][0]['akun'])->toBe('1010 Kas')
        ->and((float) $log->properties['sebelum']['baris'][0]['debit'])->toBe(500.0)
        ->and((float) $log->properties['sesudah']['baris'][0]['debit'])->toBe(800.0);
});

test('AUD-F2 unauthenticated and owner users cannot post journals', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $payload = ($this->servicePayload)([[$this->cash, 100, 0], [$this->revenue, 0, 100]]);

    $this->post('/journals', $payload)->assertRedirect('/login');
    $this->actingAs($owner)->post('/journals', $payload)->assertForbidden();
    expect(Journal::count())->toBe(0);
});

test('AUD-B1 an account with a balance cannot be deactivated, so reports stay balanced', function () {
    ($this->post)('2026-03-01', [[$this->cash, 50000, 0], [$this->capital, 0, 50000]]);
    ($this->post)('2026-03-02', [[$this->equipment, 20000, 0], [$this->cash, 0, 20000]]);

    $this->actingAs($this->admin)->delete("/accounts/{$this->equipment->id}")->assertSessionHas('error');
    $this->actingAs($this->admin)->post('/accounts/bulk-update', ['ids' => [$this->equipment->id], 'action' => 'deactivate'])
        ->assertSessionHas('success', fn ($m) => str_contains($m, '1 tetap aktif'));
    $this->actingAs($this->admin)->delete('/accounts/bulk-destroy', ['ids' => [$this->equipment->id]])
        ->assertSessionHas('success', fn ($m) => str_contains($m, '1 tetap aktif'));
    $this->actingAs($this->admin)->put("/accounts/{$this->equipment->id}", [
        'code' => '1500', 'name' => 'Peralatan', 'category' => 'aset_tidak_lancar', 'normal_balance' => 'D', 'is_active' => false,
    ])->assertSessionHasErrors('is_active');
    expect($this->equipment->fresh()->is_active)->toBeTrue();

    $tb = $this->actingAs($this->admin)->get('/ledger/trial-balance?year=2026&month=3')->viewData('rows');
    $bs = ($this->balanceSheet)();

    expect(round($tb->sum('debit') - $tb->sum('credit'), 2))->toEqual(0.0)
        ->and($bs['totalAssets'])->toBe($bs['totalLiabilitiesEquity']);
});

test('AUD-B1b an account whose balance is zero can still be deactivated', function () {
    ($this->post)('2026-03-01', [[$this->equipment, 20000, 0], [$this->cash, 0, 20000]]);
    ($this->post)('2026-03-02', [[$this->cash, 20000, 0], [$this->equipment, 0, 20000]]);

    $this->actingAs($this->admin)->delete("/accounts/{$this->equipment->id}")->assertSessionHas('success');

    expect($this->equipment->fresh()->is_active)->toBeFalse();
});
