<?php

/**
 * Skenario wajib penyelarasan template Excel (FinanceScenarioSeeder): semua angka laporan harus tepat.
 * Data fiktif.
 */

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Journal;
use App\Models\Period;
use App\Services\ClosingService;
use App\Services\JournalService;
use App\Services\Reports\BalanceSheetReport;
use App\Services\Reports\CashFlowReport;
use App\Services\Reports\EquityChangeReport;
use App\Services\Reports\GeneralLedgerReport;
use App\Services\Reports\IncomeStatementReport;
use App\Services\Reports\JournalTransactionsReport;
use App\Services\Reports\PeriodFilter;
use App\Support\Navigation;
use Carbon\Carbon;
use Database\Seeders\FinanceScenarioSeeder;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Finance\TemplateFixtures as T;

beforeEach(function () {
    [$this->tenant, $this->admin] = T::company('skenario');
    T::within($this->tenant, fn () => FinanceScenarioSeeder::scenario($this->admin->id));
    $this->acc = T::accountIds($this->tenant);
    $this->code = T::codeIds($this->tenant);
    $this->in = fn (callable $fn) => T::within($this->tenant, $fn);
    $this->amount = fn (array $rows, string $code) => collect($rows)->firstWhere('code', $code)['amount'] ?? null;
});

test('Laba Rugi Agustus 2026: pendapatan 900.000, beban operasional 1.010.000, laba/rugi bersih −110.000', function () {
    $r = ($this->in)(fn () => app(IncomeStatementReport::class)->generate(PeriodFilter::monthly(2026, 8)));

    expect($r['revenue'])->toBe('900000.00')
        ->and($r['opex'])->toBe('1010000.00')
        ->and($r['operatingProfit'])->toBe('-110000.00')
        ->and($r['otherExpense'])->toBe('0.00')
        ->and($r['netProfit'])->toBe('-110000.00')
        ->and(($this->amount)($r['groups']['biaya_operasional']['rows'], '600010'))->toBe('10000.00')
        ->and(($this->amount)($r['groups']['biaya_operasional']['rows'], '600001'))->toBe('1000000.00');

    // September tidak ada pendapatan/beban.
    $sep = ($this->in)(fn () => app(IncomeStatementReport::class)->generate(PeriodFilter::monthly(2026, 9)));
    expect($sep['netProfit'])->toBe('0.00');
});

test('Neraca per 31-08-2026: Total Aktiva 5.640.000 = Hutang 2.750.000 + Ekuitas 2.890.000 → BALANCE', function () {
    $r = ($this->in)(fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 8)));
    $current = $r['assetGroups']['aset_lancar']['rows'];
    $liab = $r['liabilities']['rows'];
    $equity = $r['equity']['rows'];

    expect(($this->amount)($current, '111001'))->toBe('3000000.00')
        ->and(($this->amount)($current, '112001'))->toBe('2640000.00')
        ->and(($this->amount)($current, '113001'))->toBe('0.00')
        ->and($r['totalAssets'])->toBe('5640000.00')
        ->and(($this->amount)($liab, '220001'))->toBe('1750000.00')
        ->and(($this->amount)($liab, '230001'))->toBe('950000.00')
        ->and(($this->amount)($liab, '240001'))->toBe('50000.00')
        ->and($r['totalLiabilities'])->toBe('2750000.00')
        ->and(($this->amount)($equity, '300001'))->toBe('1000000.00')
        ->and(($this->amount)($equity, '300002'))->toBe('2000000.00')
        ->and(($this->amount)($equity, '300004'))->toBe('0.00')
        ->and(($this->amount)($equity, '300005'))->toBe('-110000.00')
        ->and($r['totalEquity'])->toBe('2890000.00')
        ->and($r['totalLiabilitiesEquity'])->toBe('5640000.00')
        ->and($r['balanced'])->toBeTrue();
});

test('Perubahan Modal per 31-08-2026: Modal Akhir 2.890.000', function () {
    $r = ($this->in)(fn () => app(EquityChangeReport::class)->generate(PeriodFilter::monthly(2026, 8)));

    expect($r['closingEquity'])->toBe('2890000.00')
        ->and(collect($r['rows'])->pluck('code')->all())->toBe(['300001', '300002', '300003', '300004', '300005']);
});

test('Arus Kas Agustus 2026: kenaikan 4.640.000, saldo akhir 5.640.000 = Kas + Bank di Neraca', function () {
    $r = ($this->in)(fn () => app(CashFlowReport::class)->generate(PeriodFilter::monthly(2026, 8)));

    expect(($this->amount)($r['sections']['operasi']['rows'], 'OPR-001'))->toBe('2650000.00')
        ->and(($this->amount)($r['sections']['operasi']['rows'], 'OPR-004'))->toBe('-10000.00')
        ->and($r['sections']['operasi']['total'])->toBe('2640000.00')
        ->and($r['sections']['investasi']['total'])->toBe('0.00')
        ->and(($this->amount)($r['sections']['pendanaan']['rows'], 'FIN-001'))->toBe('2000000.00')
        ->and($r['sections']['pendanaan']['total'])->toBe('2000000.00')
        ->and($r['netChange'])->toBe('4640000.00')
        ->and($r['openingCash'])->toBe('1000000.00')
        ->and($r['closingCash'])->toBe('5640000.00')
        ->and($r['ledgerCash'])->toBe('5640000.00')
        ->and($r['reconciled'])->toBeTrue()
        ->and($r['uncodedLines'])->toBeEmpty();

    $bs = ($this->in)(fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 8)));
    expect($bs['cashTotal'])->toBe($r['closingCash']);
});

test('Arus Kas September 2026: OPR-003 −950.000, saldo awal 5.640.000, saldo akhir 4.690.000', function () {
    $r = ($this->in)(fn () => app(CashFlowReport::class)->generate(PeriodFilter::monthly(2026, 9)));

    expect(($this->amount)($r['sections']['operasi']['rows'], 'OPR-003'))->toBe('-950000.00')
        ->and($r['openingCash'])->toBe('5640000.00')
        ->and($r['closingCash'])->toBe('4690000.00')
        ->and($r['reconciled'])->toBeTrue();
});

test('Arus Kas Tahunan 2026: saldo awal = saldo awal COA 1.000.000, saldo akhir 4.690.000', function () {
    $r = ($this->in)(fn () => app(CashFlowReport::class)->generate(PeriodFilter::yearly(2026)));

    expect($r['openingCash'])->toBe('1000000.00')
        ->and($r['netChange'])->toBe('3690000.00')
        ->and($r['closingCash'])->toBe('4690000.00')
        ->and($r['reconciled'])->toBeTrue();
});

test('Neraca per 30-09-2026: Bank 1.690.000, Aktiva 4.690.000, Hutang 1.800.000, Ekuitas 2.890.000 → BALANCE', function () {
    $r = ($this->in)(fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 9)));

    expect(($this->amount)($r['assetGroups']['aset_lancar']['rows'], '112001'))->toBe('1690000.00')
        ->and($r['totalAssets'])->toBe('4690000.00')
        ->and($r['totalLiabilities'])->toBe('1800000.00')
        ->and($r['totalEquity'])->toBe('2890000.00')
        ->and($r['balanced'])->toBeTrue();
});

test('Buku Besar Bank ICBC Agustus–September: 0 → 2.650.000 → 2.640.000 → 1.690.000', function () {
    $r = ($this->in)(fn () => app(GeneralLedgerReport::class)->generate(
        Account::find($this->acc['112001']), Carbon::parse('2026-08-01'), Carbon::parse('2026-09-30')));

    expect($r['opening'])->toBe('0.00')
        ->and(array_column($r['rows'], 'balance'))->toBe(['2650000.00', '2640000.00', '1690000.00'])
        ->and(array_column($r['rows'], 'voucher'))->toBe(['BKM-2026-08-002', 'BKK-2026-08-001', 'BKK-2026-09-002'])
        ->and($r['rows'][0]['month'])->toBe(8)
        ->and($r['closing'])->toBe('1690000.00');
});

test('Buku Besar Hutang Gaji (saldo normal Kredit) tampil positif: 0 → 950.000 → 0', function () {
    $r = ($this->in)(fn () => app(GeneralLedgerReport::class)->generate(
        Account::find($this->acc['230001']), Carbon::parse('2026-08-01'), Carbon::parse('2026-09-30')));

    expect($r['opening'])->toBe('0.00')
        ->and(array_column($r['rows'], 'balance'))->toBe(['950000.00', '0.00']);

    // Mulai di tengah: saldo awal September = mutasi Agustus.
    $sep = ($this->in)(fn () => app(GeneralLedgerReport::class)->generate(
        Account::find($this->acc['230001']), Carbon::parse('2026-09-01'), Carbon::parse('2026-09-30')));
    expect($sep['opening'])->toBe('950000.00');

    $kas = ($this->in)(fn () => app(GeneralLedgerReport::class)->generate(
        Account::find($this->acc['111001']), Carbon::parse('2026-08-01'), Carbon::parse('2026-08-31')));
    expect($kas['opening'])->toBe('1000000.00')->and($kas['closing'])->toBe('3000000.00');
});

test('Retur Pendapatan 100.000 mengurangi Total Pendapatan; Laba/Rugi Bersih = Laba Periode Berjalan di Neraca', function () {
    $retur = ($this->in)(fn () => app(JournalService::class)->create([
        'transaction_date' => '2026-08-30', 'year' => 2026, 'month' => 8, 'description' => 'Retur jasa',
        'lines' => [
            ['account_id' => $this->acc['400003'], 'debit' => '100000'],
            ['account_id' => $this->acc['113001'], 'credit' => '100000'],
        ],
    ], $this->admin->id));
    ($this->in)(fn () => $retur->update(['status' => 'approved']));

    $pl = ($this->in)(fn () => app(IncomeStatementReport::class)->generate(PeriodFilter::monthly(2026, 8)));
    $bs = ($this->in)(fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 8)));

    expect(($this->amount)($pl['groups']['pendapatan']['rows'], '400003'))->toBe('-100000.00')
        ->and($pl['revenue'])->toBe('800000.00')
        ->and($pl['netProfit'])->toBe('-210000.00')
        ->and(($this->amount)($bs['equity']['rows'], '300005'))->toBe($pl['netProfit'])
        ->and($bs['balanced'])->toBeTrue();
});

test('jurnal tidak balance dan baris Kas/Bank tanpa kode arus kas ditolak', function () {
    $service = app(JournalService::class);

    expect(fn () => ($this->in)(fn () => $service->create([
        'transaction_date' => '2026-08-30', 'year' => 2026, 'month' => 8,
        'lines' => [['account_id' => $this->acc['600004'], 'debit' => '100'], ['account_id' => $this->acc['210001'], 'credit' => '90']],
    ], $this->admin->id)))->toThrow(ValidationException::class, 'tidak balance');

    expect(fn () => ($this->in)(fn () => $service->create([
        'transaction_date' => '2026-08-30', 'year' => 2026, 'month' => 8,
        'lines' => [['account_id' => $this->acc['600004'], 'debit' => '100'], ['account_id' => $this->acc['111001'], 'credit' => '100']],
    ], $this->admin->id)))->toThrow(ValidationException::class, 'wajib diisi Kode Arus Kas');
});

test('data Agustus 2025 tidak ikut laporan Agustus 2026 (filter tahun + bulan)', function () {
    ($this->in)(function () {
        $period = Period::create(['year' => 2025, 'month' => 8, 'status' => 'open']);
        $journal = app(JournalService::class)->create([
            'transaction_date' => '2025-08-15', 'year' => 2025, 'month' => 8, 'description' => 'Pendapatan 2025',
            'lines' => [
                ['account_id' => $this->acc['111001'], 'debit' => '777000', 'cash_flow_code_id' => $this->code['OPR-001']],
                ['account_id' => $this->acc['400001'], 'credit' => '777000'],
            ],
        ], $this->admin->id);
        $journal->update(['status' => 'approved']);
    });

    $pl = ($this->in)(fn () => app(IncomeStatementReport::class)->generate(PeriodFilter::monthly(2026, 8)));
    $cf = ($this->in)(fn () => app(CashFlowReport::class)->generate(PeriodFilter::monthly(2026, 8)));
    $pl2025 = ($this->in)(fn () => app(IncomeStatementReport::class)->generate(PeriodFilter::monthly(2025, 8)));

    expect($pl['revenue'])->toBe('900000.00')
        ->and(($this->amount)($cf['sections']['operasi']['rows'], 'OPR-001'))->toBe('2650000.00')
        ->and($pl2025['revenue'])->toBe('777000.00');

    // Laba 2025 yang belum ditutup masuk Laba Ditahan, bukan Laba Periode Berjalan 2026.
    $bs = ($this->in)(fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 8)));
    expect(($this->amount)($bs['equity']['rows'], '300004'))->toBe('777000.00')
        ->and(($this->amount)($bs['equity']['rows'], '300005'))->toBe('-110000.00')
        ->and($bs['balanced'])->toBeTrue();
});

test('halaman laporan, PDF, dan Excel bisa dibuka dengan angka skenario', function () {
    $q = '?year=2026&month=8&mode=monthly';
    $this->actingAs($this->admin)->get('/reports/income-statement'.$q)->assertOk()
        ->assertSee('Laporan Laba Rugi')->assertSee('Periode : 01 Agustus 2026 - 31 Agustus 2026')
        ->assertSee('(Rp 110.000)')->assertSee('PT. Maju Mundur');
    $this->actingAs($this->admin)->get('/reports/balance-sheet'.$q)->assertOk()
        ->assertSee('Per 31 Agustus 2026')->assertSee('BALANCE')->assertSee('Rp 5.640.000');
    $this->actingAs($this->admin)->get('/reports/equity-changes'.$q)->assertOk()->assertSee('Modal Akhir')->assertSee('Rp 2.890.000');
    $this->actingAs($this->admin)->get('/reports/cash-flow'.$q)->assertOk()->assertSee('COCOK')->assertSee('Rp 5.640.000')->assertSee('Proyeksi Kas');
    $this->actingAs($this->admin)->get('/reports/general-ledger?account_id='.$this->acc['112001'].'&from=2026-08&to=2026-09')->assertOk()
        ->assertSee('Bank ICBC')->assertSee('Rp 1.690.000');
    $this->actingAs($this->admin)->get('/reports/income-statement?year=2026&mode=yearly')->assertOk()
        ->assertSee('Periode : 01 Januari 2026 - 31 Desember 2026');
    $this->actingAs($this->admin)->get('/reports?year=2026&month=8')->assertOk()->assertSee('Rp 5.640.000');

    foreach (['income-statement', 'balance-sheet', 'equity-changes', 'cash-flow'] as $report) {
        $this->actingAs($this->admin)->get("/reports/{$report}/export/pdf{$q}")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get("/reports/{$report}/export/xlsx{$q}")->assertOk()->assertDownload();
    }
    $this->actingAs($this->admin)->get('/reports/general-ledger/export/pdf?account_id='.$this->acc['112001'])->assertOk();
    $this->actingAs($this->admin)->get('/exports/balance-sheet.pdf'.$q)->assertOk();
});

test('nomor voucher skenario mengikuti PREFIX-YYYY-MM-NNN', function () {
    $numbers = ($this->in)(fn () => Journal::orderBy('id')->pluck('journal_no')->all());

    expect($numbers)->toBe([
        'JU-2026-08-001',   // saldo awal
        'BKM-2026-08-001',  // setor modal
        'INV-2026-08-001',
        'BKM-2026-08-002',  // pelunasan
        'BKK-2026-08-001',
        'AJP-2026-08-001',
        'BKK-2026-09-002',  // penghitung BKK berlanjut sepanjang tahun
    ]);
});

test('Tutup Buku Tahun 2026: laba −110.000 pindah ke Laba Ditahan; saldo akhir jadi saldo awal 2027', function () {
    $journal = ($this->in)(fn () => app(ClosingService::class)->closeYear(2026, $this->admin->id));

    expect($journal->journal_no)->toBe('JU-2026-12-002')
        ->and((string) $journal->lines->firstWhere('account_id', $this->acc['300004'])->debit)->toBe('110000.00');

    // Laporan 2026 tidak berubah: laba tetap tampil sebagai laba tahun itu.
    $pl2026 = ($this->in)(fn () => app(IncomeStatementReport::class)->generate(PeriodFilter::yearly(2026)));
    $dec = ($this->in)(fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2026, 12)));
    expect($pl2026['netProfit'])->toBe('-110000.00')
        ->and(($this->amount)($dec['equity']['rows'], '300005'))->toBe('-110000.00')
        ->and(($this->amount)($dec['equity']['rows'], '300004'))->toBe('0.00')
        ->and($dec['totalEquity'])->toBe('2890000.00')
        ->and($dec['balanced'])->toBeTrue();

    // Januari 2027: laba 2026 sudah di Laba Ditahan, Laba Periode Berjalan mulai dari nol, kas terbawa.
    ($this->in)(fn () => Period::create(['year' => 2027, 'month' => 1, 'status' => 'open']));
    $jan = ($this->in)(fn () => app(BalanceSheetReport::class)->generate(PeriodFilter::monthly(2027, 1)));
    $cf = ($this->in)(fn () => app(CashFlowReport::class)->generate(PeriodFilter::yearly(2027)));
    expect(($this->amount)($jan['equity']['rows'], '300004'))->toBe('-110000.00')
        ->and(($this->amount)($jan['equity']['rows'], '300005'))->toBe('0.00')
        ->and($jan['totalEquity'])->toBe('2890000.00')
        ->and($jan['totalAssets'])->toBe('4690000.00')
        ->and($jan['balanced'])->toBeTrue()
        ->and($cf['openingCash'])->toBe('4690000.00');

    // Akun pendapatan mulai dari nol di 2027.
    $ledger = ($this->in)(fn () => app(GeneralLedgerReport::class)->generate(
        Account::find($this->acc['400001']), Carbon::parse('2027-01-01'), Carbon::parse('2027-01-31')));
    expect($ledger['opening'])->toBe('0.00');

    // Periode 2026 terkunci: jurnal baru ditolak.
    expect(fn () => ($this->in)(fn () => app(JournalService::class)->create([
        'transaction_date' => '2026-09-10', 'year' => 2026, 'month' => 9,
        'lines' => [['account_id' => $this->acc['600004'], 'debit' => '1'], ['account_id' => $this->acc['210001'], 'credit' => '1']],
    ], $this->admin->id)))->toThrow(ValidationException::class);
});

test('Jurnal Transaksi Agustus 2026: satu baris per baris jurnal, bulan angka, BALANCE global', function () {
    $r = ($this->in)(fn () => app(JournalTransactionsReport::class)->generate(PeriodFilter::monthly(2026, 8)));

    // Saldo awal 2 + setor modal 2 + invoice 3 + pelunasan 2 + admin bank 2 + AJP gaji 3.
    expect($r['rows'])->toHaveCount(14)
        ->and($r['totalDebit'])->toBe('9310000.00')
        ->and($r['totalCredit'])->toBe('9310000.00')
        ->and($r['balanced'])->toBeTrue();

    $first = $r['rows'][0];
    expect($first['voucher'])->toBe('JU-2026-08-001')
        ->and($first['month'])->toBe(8)
        ->and($first['account_code'])->toBe('111001')
        ->and($first['account_type'])->toBe('Cash/Bank')
        ->and($first['needs_code'])->toBeFalse(); // jurnal saldo awal memang tanpa kode

    $setor = collect($r['rows'])->firstWhere('voucher', 'BKM-2026-08-001');
    expect($setor['cash_flow_code'])->toBe('FIN-001')->and($setor['debit'])->toBe('2000000.00');
    expect(collect($r['rows'])->firstWhere('account_code', '220001')['account_type'])->toBe('Kewajiban');

    $q = '?year=2026&month=8&mode=monthly';
    $this->actingAs($this->admin)->get('/reports/journal'.$q)->assertOk()
        ->assertSee('Jurnal Transaksi')->assertSee('BALANCE')->assertSee('INV-2026-08-001')->assertSee('Rp 9.310.000');
    $this->actingAs($this->admin)->get('/reports/journal/export/pdf'.$q)->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->admin)->get('/reports/journal/export/xlsx'.$q)->assertOk()->assertDownload();
});

test('AJP mencatat dan mencetak Dibayarkan Kepada serta Nomor Invoice', function () {
    $invoice = ($this->in)(fn () => Invoice::sole());
    $ajp = ($this->in)(fn () => app(JournalService::class)->create([
        'transaction_date' => '2026-08-31', 'year' => 2026, 'month' => 8, 'voucher_type' => 'AJP',
        'description' => 'Penyesuaian deposit', 'counterparty' => 'Rieska Dwi Rifayanti', 'invoice_id' => $invoice->id,
        'lines' => [['account_id' => $this->acc['220001'], 'debit' => '1000'], ['account_id' => $this->acc['400001'], 'credit' => '1000']],
    ], $this->admin->id));

    $html = ($this->in)(fn () => view('journals.voucher-pdf', [
        'journal' => $ajp->fresh(['lines.account', 'lines.cashFlowCode', 'invoice', 'creator', 'approver']),
        'cashLine' => null,
        'tenant' => $this->tenant->fresh(),
    ])->render());

    expect($html)->toContain('AYAT JURNAL PENYESUAIAN')
        ->toContain('Dibayarkan Kepada :')->toContain('Rieska Dwi Rifayanti')
        ->toContain('Nomor Invoice :')->toContain('INV-2026-08-001');
    $this->actingAs($this->admin)->get("/journals/{$ajp->id}")->assertOk()->assertSee('Dibayarkan kepada');
});

test('Profil Perusahaan ada di menu Master Data untuk admin perusahaan', function () {
    $groups = collect(Navigation::groups($this->admin));
    $master = collect($groups->firstWhere('key', 'master')['items'])->pluck('label');
    $admin = collect($groups->firstWhere('key', 'administrasi')['items'] ?? [])->pluck('label');

    expect($master)->toContain('Profil Perusahaan')
        ->and($admin)->not->toContain('Profil Perusahaan');
    expect(collect($groups->firstWhere('key', 'laporan')['items'])->pluck('label'))->toContain('Jurnal Transaksi');
});
