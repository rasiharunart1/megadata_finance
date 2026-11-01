<?php

namespace App\Http\Controllers;

use App\Exports\JournalExport;
use App\Exports\TrialBalanceExport;
use App\Http\Controllers\ReportController;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportController extends Controller
{
    public function journalsExcel(Request $request): BinaryFileResponse
    {
        $filename = 'jurnal-' . now()->format('Ymd-His') . '.xlsx';

        $this->logExport($request, 'jurnal', $filename, [
            'status' => $request->input('status'),
            'search' => $request->input('search'),
        ]);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new JournalExport($request->input('status'), $request->input('search')),
            $filename,
        );
    }

    public function trialBalanceExcel(Request $request): BinaryFileResponse
    {
        $default = \App\Models\Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $filename = sprintf('neraca-saldo-%04d-%02d.xlsx', $year, $month);

        $this->logExport($request, 'neraca-saldo', $filename, ['year' => $year, 'month' => $month]);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new TrialBalanceExport($year, $month),
            $filename,
        );
    }

    public function incomeStatementPdf(Request $request)
    {
        $default = \App\Models\Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $this->logExport($request, 'laba-rugi', sprintf('laba-rugi-%04d-%02d.pdf', $year, $month), ['year' => $year, 'month' => $month]);

        // Reuse ReportController logic via view data
        $controller = app(ReportController::class);
        $view = $controller->incomeStatement($request->merge(['year' => $year, 'month' => $month]));

        $data = $view->getData();
        $data['isPdf'] = true;

        $pdf = Pdf::loadView('reports.pdf.income-statement', compact('data'));

        return $pdf->download(sprintf('laba-rugi-%04d-%02d.pdf', $year, $month));
    }

    public function worksheetExcel(Request $request): BinaryFileResponse
    {
        $default = \App\Models\Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $filename = sprintf('kertas-kerja-%04d-%02d.xlsx', $year, $month);

        $this->logExport($request, 'kertas-kerja', $filename, ['year' => $year, 'month' => $month]);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\WorksheetExport($year, $month),
            $filename,
        );
    }

    public function balanceSheetPdf(Request $request)
    {
        $default = \App\Models\Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $this->logExport($request, 'neraca', sprintf('neraca-%04d-%02d.pdf', $year, $month), ['year' => $year, 'month' => $month]);

        $controller = app(ReportController::class);
        $view = $controller->balanceSheet($request->merge(['year' => $year, 'month' => $month]));

        $data = $view->getData();
        $data['isPdf'] = true;

        $pdf = Pdf::loadView('reports.pdf.balance-sheet', compact('data'));

        return $pdf->download(sprintf('neraca-%04d-%02d.pdf', $year, $month));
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
