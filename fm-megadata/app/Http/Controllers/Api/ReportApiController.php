<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Period;
use App\Services\IncomeStatementService;
use App\Services\Reports\BalanceSheetReport;
use App\Services\Reports\PeriodFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportApiController extends Controller
{
    /**
     * GET /api/v1/reports/summary — KPI dashboard untuk mobile.
     */
    public function summary(): JsonResponse
    {
        $currentPeriod = Period::where('year', now()->year)
            ->where('month', now()->month)
            ->first()
            ?? Period::whereIn('status', ['open', 'adjustment'])
                ->orderByDesc('year')->orderByDesc('month')->first()
            ?? Period::defaultReportPeriod();

        $revenue = 0.0;
        $expense = 0.0;
        $pendingApprovals = 0;

        if ($currentPeriod) {
            ['revenue' => $revenue, 'expense' => $expense] = app(IncomeStatementService::class)->totalsForPeriods([$currentPeriod->id]);

            $pendingApprovals = Journal::where('period_id', $currentPeriod->id)
                ->where('status', 'draft')
                ->count();
        }

        $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

        return response()->json([
            'period' => $currentPeriod ? [
                'year' => $currentPeriod->year,
                'month' => $currentPeriod->month,
                'label' => $months[$currentPeriod->month].' '.$currentPeriod->year,
                'status' => $currentPeriod->status,
            ] : null,
            'revenue' => $revenue,
            'expense' => $expense,
            'profit' => $revenue - $expense,
            'pending_approvals' => $pendingApprovals,
        ]);
    }

    /**
     * GET /api/v1/reports/income-statement?year=&month= — Laba Rugi YTD.
     */
    public function incomeStatement(Request $request): JsonResponse
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        [
            'revenue' => $revenue, 'cogs' => $cogs, 'opex' => $opex,
            'otherIncome' => $otherIncome, 'otherExpense' => $otherExpense,
        ] = app(IncomeStatementService::class)->ytdTotals($year, $month);

        $grossProfit = $revenue - $cogs;
        $operatingProfit = $grossProfit - $opex;
        $netProfit = $operatingProfit + $otherIncome - $otherExpense;

        return response()->json([
            'year' => $year,
            'month' => $month,
            'revenue' => $revenue,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'opex' => $opex,
            'operating_profit' => $operatingProfit,
            'other_income' => $otherIncome,
            'other_expense' => $otherExpense,
            'net_profit' => $netProfit,
        ]);
    }

    /**
     * GET /api/v1/reports/balance-sheet?year=&month= — Neraca s.d. akhir bulan.
     *
     * FIN-022: memakai BalanceSheetReport, sumber angka yang sama dengan halaman Neraca (web, PDF, Excel),
     * sehingga API tidak bisa berbeda hasil. Bentuk respons lama dipertahankan; nominal dikirim sebagai angka JSON.
     */
    public function balanceSheet(Request $request, BalanceSheetReport $report): JsonResponse
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $r = $report->generate(PeriodFilter::monthly($year, $month));

        $rows = fn (array $rows) => collect($rows)
            ->filter(fn ($row) => bccomp($row['amount'], '0', 2) !== 0)
            ->map(fn ($row) => ['code' => $row['code'], 'name' => $row['name'], 'balance' => (float) $row['amount']])
            ->values();

        return response()->json([
            'year' => $year,
            'month' => $month,
            'assets' => $rows(array_merge(...array_column($r['assetGroups'], 'rows'))),
            'liabilities' => $rows($r['liabilities']['rows']),
            'equity' => $rows($r['equity']['rows']),
            'total_assets' => (float) $r['totalAssets'],
            'total_liabilities' => (float) $r['totalLiabilities'],
            'total_equity' => (float) $r['totalEquity'],
            'balanced' => $r['balanced'],
            'difference' => (float) $r['difference'],
        ]);
    }
}
