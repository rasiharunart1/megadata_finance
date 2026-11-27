<?php

use App\Exports\JournalExport;
use App\Exports\LedgerExport;
use App\Exports\TrialBalanceExport;
use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantOnboardingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->period = Period::create(['year' => 2026, 'month' => 1, 'status' => 'open']);

    $this->cash = Account::create(['code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_active' => true]);
    $this->revenue = Account::create(['code' => '4010', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan', 'normal_balance' => 'K', 'is_active' => true]);

    $journal = Journal::create([
        'journal_no' => 'J-2026-0001',
        'period_id' => $this->period->id,
        'transaction_date' => '2026-01-15',
        'type' => 'transaction',
        'status' => 'approved',
        'description' => 'Test export',
        'total_debit' => 1000000,
        'total_credit' => 1000000,
        'created_by' => $this->user->id,
    ]);
    $journal->lines()->createMany([
        ['account_id' => $this->cash->id, 'debit' => 1000000, 'credit' => 0, 'line_order' => 1],
        ['account_id' => $this->revenue->id, 'debit' => 0, 'credit' => 1000000, 'line_order' => 2],
    ]);
});

test('journals export downloads xlsx', function () {
    $response = $this->actingAs($this->user)->get('/exports/journals.xlsx');

    $response->assertOk();
    $response->assertDownload();
});

test('trial balance export downloads xlsx', function () {
    $response = $this->actingAs($this->user)->get('/exports/trial-balance.xlsx?year=2026&month=1');

    $response->assertOk();
    $response->assertDownload();
});

test('income statement pdf downloads', function () {
    $response = $this->actingAs($this->user)->get('/exports/income-statement.pdf?year=2026&month=1');

    $response->assertOk();
    $response->assertDownload();
});

test('balance sheet pdf downloads', function () {
    $response = $this->actingAs($this->user)->get('/exports/balance-sheet.pdf?year=2026&month=1');

    $response->assertOk();
    $response->assertDownload();
});

test('exports require authentication', function () {
    $this->get('/exports/journals.xlsx')->assertRedirect('/login');
    $this->get('/exports/trial-balance.xlsx')->assertRedirect('/login');
    $this->get('/exports/income-statement.pdf')->assertRedirect('/login');
    $this->get('/exports/balance-sheet.pdf')->assertRedirect('/login');
});

test('excel exports have grid borders, a styled frozen header and auto sized columns', function () {
    $exports = [
        new TrialBalanceExport(2026, 1),
        new JournalExport,
    ];

    foreach ($exports as $export) {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, Maatwebsite\Excel\Facades\Excel::raw($export, Excel::XLSX));
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        @unlink($path);

        $last = $sheet->getHighestColumn().$sheet->getHighestRow();
        $thin = Border::BORDER_THIN;

        expect($sheet->getStyle('A1')->getBorders()->getLeft()->getBorderStyle())->toBe($thin)
            ->and($sheet->getStyle($last)->getBorders()->getBottom()->getBorderStyle())->toBe($thin)
            ->and($sheet->getStyle($last)->getBorders()->getRight()->getBorderStyle())->toBe($thin)
            ->and($sheet->getStyle('A1')->getFont()->getBold())->toBeTrue()
            ->and($sheet->getFreezePane())->toBe('A2')
            ->and($sheet->getColumnDimension('B')->getWidth())->toBeGreaterThan(10.0);
    }
});

test('pdf reports show the company name and city instead of the platform brand', function () {
    app(TenantOnboardingService::class)->createTenant([
        'name' => 'Toko Maju Jaya', 'slug' => 'toko-maju', 'city' => 'Purwokerto', 'plan_id' => null,
        'admin_name' => 'Admin Maju', 'admin_email' => 'admin@majujaya.test', 'admin_password' => 'Password#123',
    ]);
    $admin = User::where('email', 'admin@majujaya.test')->first();

    $captured = [];
    $fake = Mockery::mock(Barryvdh\DomPDF\PDF::class);
    $fake->shouldReceive('setPaper')->andReturnSelf();
    $fake->shouldReceive('download')->andReturn(response('pdf'));
    Pdf::shouldReceive('loadView')->twice()
        ->withArgs(function ($view, $vars) use (&$captured) {
            $captured[$vars['reportKey']] = $vars;

            return $view === 'reports.template.pdf';
        })->andReturn($fake);

    $this->actingAs($admin)->get('/exports/balance-sheet.pdf?year=2026&month=1')->assertOk();
    $this->actingAs($admin)->get('/exports/income-statement.pdf?year=2026&month=1')->assertOk();

    foreach (['balance-sheet', 'income-statement'] as $report) {
        expect($captured[$report]['companyName'])->toBe('Toko Maju Jaya')
            ->and($captured[$report]['companyCity'])->toBe('Purwokerto');

        $html = view('reports.template.pdf', $captured[$report])->render();
        expect($html)->toContain('Toko Maju Jaya')->toContain('Purwokerto, ')
            ->not->toContain('NHMedia')->not->toContain('Banyumas');
    }
});

test('a company without a brand name uses its company name, never the platform brand', function () {
    $tenant = new Tenant(['name' => 'CV Tanpa Brand']);
    expect($tenant->brandName())->toBe('CV Tanpa Brand');

    $tenant->company_name = 'Brand Resmi';
    expect($tenant->brandName())->toBe('Brand Resmi');
});

test('ledger export lists opening balance, mutations with type and running balance for a date range', function () {
    $export = new LedgerExport(Carbon\Carbon::parse('2026-01-01'), Carbon\Carbon::parse('2026-01-31'));

    expect($export->headings())->toBe(['Kode Akun', 'Nama Akun', 'Tanggal', 'Tipe Transaksi', 'Keterangan', 'Debit', 'Kredit', 'Saldo Akhir']);

    $rows = $export->collection()->values();
    // Kas: saldo awal + 1 mutasi, lalu Pendapatan: saldo awal + 1 mutasi
    expect($rows)->toHaveCount(4)
        ->and($rows[0])->toBe(['1010', 'Kas', '31/12/2025', '', 'Saldo awal', null, null, 0.0])
        ->and($rows[1])->toBe(['1010', 'Kas', '15/01/2026', 'Transaksi', 'Test export', 1000000.0, null, 1000000.0])
        ->and($rows[3][6])->toBe(1000000.0)
        ->and($rows[3][7])->toBe(1000000.0);
});

test('ledger excel and pdf downloads accept a date range and reject an inverted one', function () {
    $this->actingAs($this->user)->get('/exports/ledger.xlsx?from=2026-01-01&to=2026-12-31')->assertOk()->assertDownload();
    $this->actingAs($this->user)->get('/exports/ledger.pdf?from=2026-01-01&to=2026-12-31')->assertOk()->assertDownload();
    $this->actingAs($this->user)->get('/exports/ledger.pdf?from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');
});
