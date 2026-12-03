<?php

namespace App\Http\Controllers;

use App\Exports\TemplateReportExport;
use App\Models\Account;
use App\Models\Period;
use App\Models\Signatory;
use App\Services\CashFlowService;
use App\Services\Reports\BalanceSheetReport;
use App\Services\Reports\CashFlowReport;
use App\Services\Reports\EquityChangeReport;
use App\Services\Reports\GeneralLedgerReport;
use App\Services\Reports\IncomeStatementReport;
use App\Services\Reports\JournalTransactionsReport;
use App\Services\Reports\PeriodFilter;
use App\Support\IndoDate;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Laporan format template Excel: Laba Rugi, Neraca, Perubahan Modal, Arus Kas, Buku Besar.
 * Setiap laporan punya tampilan web, PDF, dan Excel dari data yang sama (Reports\*).
 */
class FinancialReportController extends Controller
{
    /** @var array<string, array{title: string, view: string, yearly: bool}> */
    public const REPORTS = [
        'income-statement' => ['title' => 'Laporan Laba Rugi', 'view' => 'income-statement', 'yearly' => true],
        'balance-sheet' => ['title' => 'Laporan Neraca', 'view' => 'balance-sheet', 'yearly' => true],
        'equity-changes' => ['title' => 'Laporan Perubahan Modal', 'view' => 'equity-changes', 'yearly' => true],
        'cash-flow' => ['title' => 'Laporan Arus Kas', 'view' => 'cash-flow', 'yearly' => true],
        'general-ledger' => ['title' => 'Buku Besar', 'view' => 'general-ledger', 'yearly' => false],
        'journal' => ['title' => 'Jurnal Transaksi', 'view' => 'journal', 'yearly' => true],
    ];

    public function incomeStatement(Request $request): View
    {
        return $this->page('income-statement', $request);
    }

    public function balanceSheet(Request $request): View
    {
        return $this->page('balance-sheet', $request);
    }

    public function equityChanges(Request $request): View
    {
        return $this->page('equity-changes', $request);
    }

    public function cashFlow(Request $request): View
    {
        $view = $this->page('cash-flow', $request);
        $filter = $view->getData()['filter'];

        // Proyeksi 3 bulan (dari CashFlowService; kas bersih bulanan sama dengan laporan berbasis kode).
        return $view->with('projection', app(CashFlowService::class)->forecast($filter->year, $filter->month));
    }

    public function journal(Request $request): View
    {
        return $this->page('journal', $request);
    }

    public function generalLedger(Request $request): View
    {
        return $this->page('general-ledger', $request);
    }

    public function export(Request $request, string $report, string $format): Response|BinaryFileResponse
    {
        return $format === 'xlsx' ? $this->excel($request, $report) : $this->pdf($request, $report);
    }

    public function pdf(Request $request, string $report): Response
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $data = $this->data($report, $request);
        $this->logExport($request, $report, 'pdf', $data);

        return Pdf::loadView('reports.template.pdf', $data)
            ->setPaper('a4', in_array($report, ['general-ledger', 'journal'], true) ? 'landscape' : 'portrait')
            ->download($this->filename($report, $data, 'pdf'));
    }

    public function excel(Request $request, string $report): BinaryFileResponse
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $data = $this->data($report, $request);
        $this->logExport($request, $report, 'xlsx', $data);

        return Excel::download(new TemplateReportExport($data), $this->filename($report, $data, 'xlsx'));
    }

    private function page(string $report, Request $request): View
    {
        return view('reports.template.page', $this->data($report, $request) + [
            'periods' => Period::orderByDesc('year')->orderByDesc('month')->limit(36)->get(),
            'years' => Period::query()->distinct()->orderByDesc('year')->pluck('year'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(string $report, Request $request): array
    {
        $meta = self::REPORTS[$report];
        $tenant = TenantContext::tenant() ?? $request->user()?->tenant;
        $base = [
            'reportKey' => $report,
            'reportTitle' => $meta['title'],
            'reportView' => $meta['view'],
            'allowYearly' => $meta['yearly'],
            'companyName' => $tenant?->brandName() ?? '',
            'companyCity' => $tenant?->city ?: null,
            'signatories' => [
                'approvers' => Signatory::approvers()->orderBy('name')->get(),
                'makers' => Signatory::makers()->orderBy('name')->get(),
            ],
        ];

        if ($report === 'general-ledger') {
            return $base + $this->ledgerData($request);
        }

        $filter = PeriodFilter::fromRequest($request);
        $base['filter'] = $filter;
        $base['subtitle'] = in_array($report, ['balance-sheet', 'equity-changes'], true) ? $filter->asOfLabel() : $filter->label();

        return $base + match ($report) {
            'income-statement' => $this->incomeStatementData($filter),
            'balance-sheet' => $this->balanceSheetData($filter),
            'equity-changes' => ['report' => app(EquityChangeReport::class)->generate($filter)],
            'cash-flow' => ['report' => app(CashFlowReport::class)->generate($filter)],
            'journal' => ['report' => app(JournalTransactionsReport::class)->generate($filter)],
        };
    }

    /** @return array<string, mixed> */
    private function incomeStatementData(PeriodFilter $filter): array
    {
        $report = app(IncomeStatementReport::class)->generate($filter);

        return [
            'report' => $report,
            'revenue' => $report['revenue'],
            'opex' => $report['opex'],
            'netProfit' => $report['netProfit'],
        ];
    }

    /** @return array<string, mixed> */
    private function balanceSheetData(PeriodFilter $filter): array
    {
        $report = app(BalanceSheetReport::class)->generate($filter);

        return [
            'report' => $report,
            // Kunci ringkas (string desimal) untuk test invariant dan ringkasan.
            'totalAssets' => $report['totalAssets'],
            'totalLiabilities' => $report['totalLiabilities'],
            'totalEquity' => $report['totalEquity'],
            'currentYearEarnings' => $report['currentEarnings'],
            'abnormalCount' => $report['abnormalCount'],
        ];
    }

    /** @return array<string, mixed> */
    private function ledgerData(Request $request): array
    {
        $accounts = Account::orderBy('code')->get(['id', 'code', 'name', 'normal_balance', 'is_active']);
        $default = Period::query()->exists() ? Period::defaultReportPeriod() : null;
        $defaultTo = $default ? sprintf('%04d-%02d', $default->year, $default->month) : now()->format('Y-m');

        $fromMonth = $this->monthInput($request->input('from'), substr($defaultTo, 0, 4).'-01');
        $toMonth = $this->monthInput($request->input('to'), $defaultTo);
        $from = Carbon::createFromFormat('Y-m-d', $fromMonth.'-01')->startOfDay();
        $to = Carbon::createFromFormat('Y-m-d', $toMonth.'-01')->endOfMonth()->startOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfMonth(), $from->copy()->endOfMonth()->startOfDay()];
        }

        $account = $request->filled('account_id')
            ? Account::find($request->integer('account_id'))
            : $accounts->firstWhere('is_active', true);

        return [
            'accounts' => $accounts,
            'fromMonth' => $from->format('Y-m'),
            'toMonth' => $to->format('Y-m'),
            'subtitle' => 'Periode : '.IndoDate::format($from, true).' - '.IndoDate::format($to, true),
            'report' => $account ? app(GeneralLedgerReport::class)->generate($account, $from, $to) : null,
        ];
    }

    private function monthInput(mixed $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) ? $value : $fallback;
    }

    /** @param  array<string, mixed>  $data */
    private function filename(string $report, array $data, string $extension): string
    {
        $suffix = isset($data['filter']) ? $data['filter']->slug() : ($data['fromMonth'].'_'.$data['toMonth']);

        return "{$report}-{$suffix}.{$extension}";
    }

    /** @param  array<string, mixed>  $data */
    private function logExport(Request $request, string $report, string $format, array $data): void
    {
        activity('export')
            ->causedBy($request->user())
            ->withProperties(['jenis' => $report, 'format' => $format, 'periode' => $data['subtitle'] ?? null])
            ->log("Mengunduh {$data['reportTitle']} ({$format})");
    }
}
