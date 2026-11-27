<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Services\Reports\BalanceSheetReport;
use App\Services\Reports\IncomeStatementReport;
use App\Services\Reports\PeriodFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Hub "Laporan Keuangan": ringkasan bulan terpilih dari layanan laporan yang sama dengan halaman
 * Laba Rugi dan Neraca (FinancialReportController), sehingga angkanya selalu cocok.
 */
class ReportController extends Controller
{
    public function index(Request $request, IncomeStatementReport $incomeStatement, BalanceSheetReport $balanceSheet): View
    {
        $default = Period::query()->exists() ? Period::defaultReportPeriod() : null;
        $year = (int) $request->input('year', $default?->year ?? now()->year);
        $month = (int) $request->input('month', $default?->month ?? now()->month);
        $filter = PeriodFilter::monthly($year, $month);

        $income = $incomeStatement->generate($filter);
        $balance = $balanceSheet->generate($filter);

        return view('reports.index', [
            'year' => $year,
            'month' => $month,
            'revenue' => $income['revenue'],
            'netProfit' => $income['netProfit'],
            'totalAssets' => $balance['totalAssets'],
            'totalLiabilities' => $balance['totalLiabilities'],
            'totalEquity' => $balance['totalEquity'],
            'periods' => Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get(),
        ]);
    }
}
