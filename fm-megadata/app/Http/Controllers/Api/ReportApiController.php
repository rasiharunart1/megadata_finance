<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Services\EquityChangeService;
use App\Services\IncomeStatementService;
use Carbon\Carbon;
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
     */
    public function balanceSheet(Request $request): JsonResponse
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $accounts = Account::where('is_active', true)
            ->whereIn('category', Account::BALANCE_CATEGORIES)
            ->withSum(['journalLines as total_debit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))],
                'debit')
            ->withSum(['journalLines as total_credit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))],
                'credit')
            ->orderBy('code')
            ->get();

        $assets = $accounts->whereIn('category', Account::ASSET_CATEGORIES)
            ->map(fn ($a) => ['code' => $a->code, 'name' => $a->name, 'balance' => (float) $a->total_debit - (float) $a->total_credit])
            ->filter(fn ($r) => abs($r['balance']) > 0.005)
            ->values();

        $liabilities = $accounts->where('category', 'hutang')
            ->map(fn ($a) => ['code' => $a->code, 'name' => $a->name, 'balance' => (float) $a->total_credit - (float) $a->total_debit])
            ->filter(fn ($r) => abs($r['balance']) > 0.005)
            ->values();

        // Laba rugi bersih kumulatif dari awal buku (NET nominal balances) —
        // otomatis benar sebelum maupun sesudah jurnal penutup (closing).
        $retainedEarnings = $this->netNominalBalance($year, $month, $period);
        $priorYearsEarnings = app(EquityChangeService::class)->netNominalBalance(sprintf('%04d-01-01', $year), $period);

        $equity = $accounts->where('category', 'ekuitas')
            ->map(fn ($a) => ['code' => $a->code, 'name' => $a->name, 'balance' => (float) $a->total_credit - (float) $a->total_debit])
            ->filter(fn ($r) => abs($r['balance']) > 0.005)
            ->values()
            ->when(abs($priorYearsEarnings) > 0.005, fn ($rows) => $rows->push(['code' => 'LABA_LALU', 'name' => 'Laba Rugi Tahun Lalu (belum ditutup)', 'balance' => $priorYearsEarnings]))
            ->push(['code' => 'LABA', 'name' => 'Laba Rugi Tahun Berjalan', 'balance' => $retainedEarnings - $priorYearsEarnings]);

        return response()->json([
            'year' => $year,
            'month' => $month,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => $assets->sum('balance'),
            'total_liabilities' => $liabilities->sum('balance'),
            'total_equity' => $equity->sum('balance'),
        ]);
    }

    /**
     * Laba rugi bersih kumulatif dari awal buku berjalan s.d. akhir bulan tertentu,
     * dihitung dari saldo NET akun nominal (credit - debit). Immune terhadap jurnal
     * penutup: closing men-debit pendapatan dan men-kredit beban sehingga net tetap benar.
     */
    private function netNominalBalance(int $year, int $month, ?Period $period): float
    {
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');

        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $nextMonth)
            ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES);
        Journal::applyBookBoundary($query, $period);

        return (float) $query->sum(\DB::raw('journal_lines.credit - journal_lines.debit'));
    }
}
