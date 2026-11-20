<?php

namespace App\Http\Controllers;

use App\Exports\JournalExport;
use App\Exports\LedgerExport;
use App\Exports\TrialBalanceExport;
use App\Exports\WorksheetExport;
use App\Models\Period;
use App\Services\EquityChangeService;
use App\Services\LedgerService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function journalsExcel(Request $request): BinaryFileResponse
    {
        $filename = 'jurnal-'.now()->format('Ymd-His').'.xlsx';

        $this->logExport($request, 'jurnal', $filename, [
            'status' => $request->input('status'),
            'search' => $request->input('search'),
            'type' => $request->input('type'),
        ]);

        return Excel::download(
            new JournalExport($request->input('status'), $request->input('search'), $request->input('type')),
            $filename,
        );
    }

    public function trialBalanceExcel(Request $request): BinaryFileResponse
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $filename = sprintf('neraca-saldo-%04d-%02d.xlsx', $year, $month);

        $this->logExport($request, 'neraca-saldo', $filename, ['year' => $year, 'month' => $month]);

        return Excel::download(
            new TrialBalanceExport($year, $month),
            $filename,
        );
    }

    public function ledgerExcel(Request $request): BinaryFileResponse
    {
        [$from, $to, $search] = $this->ledgerRange($request);
        $filename = sprintf('buku-besar-%s-sd-%s.xlsx', $from->format('Ymd'), $to->format('Ymd'));

        $this->logExport($request, 'buku-besar', $filename, ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'search' => $search]);

        return Excel::download(new LedgerExport($from, $to, $search), $filename);
    }

    public function ledgerPdf(Request $request, LedgerService $ledger)
    {
        [$from, $to, $search] = $this->ledgerRange($request);
        $filename = sprintf('buku-besar-%s-sd-%s.pdf', $from->format('Ymd'), $to->format('Ymd'));

        $this->logExport($request, 'buku-besar', $filename, ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'search' => $search]);

        $data = [
            'sections' => $ledger->sections($from, $to, $search),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ] + $this->companyDocumentData();

        return Pdf::loadView('reports.pdf.ledger', compact('data'))->setPaper('a4', 'landscape')->download($filename);
    }

    /**
     * Rentang tanggal export buku besar. Default: 1 Januari tahun periode default s.d. akhir bulannya.
     *
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function ledgerRange(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $default = Period::defaultReportPeriod();
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : Carbon::create($default->year, 1, 1);
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : Carbon::create($default->year, $default->month, 1)->endOfMonth();

        return [$from->startOfDay(), $to->startOfDay(), trim((string) $request->input('search', ''))];
    }

    public function incomeStatementPdf(Request $request)
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $this->logExport($request, 'laba-rugi', sprintf('laba-rugi-%04d-%02d.pdf', $year, $month), ['year' => $year, 'month' => $month]);

        // Reuse ReportController logic via view data
        $controller = app(ReportController::class);
        $view = $controller->incomeStatement($request->merge(['year' => $year, 'month' => $month]));

        $data = $view->getData();
        $data['isPdf'] = true;
        $data += $this->companyDocumentData();

        $pdf = Pdf::loadView('reports.pdf.income-statement', compact('data'));

        return $pdf->download(sprintf('laba-rugi-%04d-%02d.pdf', $year, $month));
    }

    public function equityChangesPdf(Request $request)
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $filename = sprintf('perubahan-modal-%04d-%02d.pdf', $year, $month);

        $this->logExport($request, 'perubahan-modal', $filename, ['year' => $year, 'month' => $month]);

        $view = app(ReportController::class)->equityChanges($request->merge(['year' => $year, 'month' => $month]), app(EquityChangeService::class));
        $data = $view->getData() + $this->companyDocumentData();

        return Pdf::loadView('reports.pdf.equity-changes', compact('data'))->download($filename);
    }

    public function worksheetExcel(Request $request): BinaryFileResponse
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $filename = sprintf('kertas-kerja-%04d-%02d.xlsx', $year, $month);

        $this->logExport($request, 'kertas-kerja', $filename, ['year' => $year, 'month' => $month]);

        return Excel::download(
            new WorksheetExport($year, $month),
            $filename,
        );
    }

    public function balanceSheetPdf(Request $request)
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $this->logExport($request, 'neraca', sprintf('neraca-%04d-%02d.pdf', $year, $month), ['year' => $year, 'month' => $month]);

        $controller = app(ReportController::class);
        $view = $controller->balanceSheet($request->merge(['year' => $year, 'month' => $month]));

        $data = $view->getData();
        $data['isPdf'] = true;
        $data += $this->companyDocumentData();

        $pdf = Pdf::loadView('reports.pdf.balance-sheet', compact('data'));

        return $pdf->download(sprintf('neraca-%04d-%02d.pdf', $year, $month));
    }

    /**
     * Identitas perusahaan untuk dokumen PDF: hanya nama perusahaan tenant aktif (bukan merek platform)
     * dan kotanya untuk blok tanda tangan.
     *
     * @return array{companyName: string, companyCity: ?string}
     */
    private function companyDocumentData(): array
    {
        $tenant = TenantContext::tenant() ?? auth()->user()?->tenant;

        return [
            'companyName' => $tenant?->brandName() ?? '',
            'companyCity' => $tenant?->city ?: null,
        ];
    }

    /**
     * Catat setiap unduhan export ke activity log.
     */
    private function logExport(Request $request, string $jenis, string $filename, array $filters): void
    {
        activity('export')
            ->causedBy($request->user())
            ->withProperties(['jenis' => $jenis, 'filename' => $filename] + $filters)
            ->log("Mengunduh export {$jenis} ({$filename})");
    }
}
