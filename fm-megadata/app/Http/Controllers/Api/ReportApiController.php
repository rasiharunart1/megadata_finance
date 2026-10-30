<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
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
            $revenue = (float) JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                ->where('journals.period_id', $currentPeriod->id)
                ->where('journals.status', 'approved')
                ->whereIn('accounts.category', ['pendapatan', 'pendapatan_lain'])
                ->sum('journal_lines.credit');

            $expense = (float) JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                ->where('journals.period_id', $currentPeriod->id)
                ->where('journals.status', 'approved')
                ->whereIn('accounts.category', ['biaya_produksi', 'biaya_operasional', 'beban_lain', 'beban_bhp_uso'])
                ->sum('journal_lines.debit');

            $pendingApprovals = Journal::where('period_id', $currentPeriod->id)
                ->where('status', 'draft')
                ->count();
        }

        $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

        return response()->json([
            'period' => $currentPeriod ? [
                'year' => $currentPeriod->year,
                'month' => $currentPeriod->month,
                'label' => $months[$currentPeriod->month] . ' ' . $currentPeriod->year,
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

        [$revenue, $cogs, $opex, $otherIncome, $otherExpense, $usoExpense] = $this->incomeStatementData($year, $month);

        $grossProfit = $revenue - $cogs;
        $operatingProfit = $grossProfit - $opex;
        $netProfit = $operatingProfit + $otherIncome - $otherExpense - $usoExpense;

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
            'uso_expense' => $usoExpense,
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
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $accounts = \App\Models\Account::where('is_active', true)
            ->whereIn('category', ['aset', 'hutang', 'ekuitas'])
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

        $assets = $accounts->where('category', 'aset')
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

        $equity = $accounts->where('category', 'ekuitas')
            ->map(fn ($a) => ['code' => $a->code, 'name' => $a->name, 'balance' => (float) $a->total_credit - (float) $a->total_debit])
            ->filter(fn ($r) => abs($r['balance']) > 0.005)
            ->values()
            ->push(['code' => 'LABA', 'name' => 'Laba Rugi Tahun Berjalan', 'balance' => $retainedEarnings]);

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
     * Data laba rugi YTD (hanya jurnal approved) — sama dengan ReportController.
     */
    private function incomeStatementData(int $year, int $month): array
    {
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $sumByCategory = function (array $categories, string $column) use ($year, $nextMonth, $period) {
            $query = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '>=', "{$year}-01-01")
                ->where('journals.transaction_date', '<', $nextMonth)
                ->whereIn('accounts.category', $categories);
            Journal::applyBookBoundary($query, $period);

            return (float) $query->sum($column);
        };

        return [
            $sumByCategory(['pendapatan'], 'credit'),
            $sumByCategory(['biaya_produksi'], 'debit'),
            $sumByCategory(['biaya_operasional'], 'debit'),
            $sumByCategory(['pendapatan_lain'], 'credit'),
            $sumByCategory(['beban_lain'], 'debit'),
            $sumByCategory(['beban_bhp_uso'], 'debit'),
        ];
    }

    /**
     * Laba rugi bersih kumulatif dari awal buku berjalan s.d. akhir bulan tertentu,
     * dihitung dari saldo NET akun nominal (credit - debit). Immune terhadap jurnal
     * penutup: closing men-debit pendapatan dan men-kredit beban sehingga net tetap benar.
     */
    private function netNominalBalance(int $year, int $month, ?Period $period): float
    {
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');

        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $nextMonth)
            ->whereIn('accounts.category', ['pendapatan', 'pendapatan_lain', 'biaya_produksi', 'biaya_operasional', 'beban_lain', 'beban_bhp_uso']);
        Journal::applyBookBoundary($query, $period);

        return (float) $query->sum(\DB::raw('journal_lines.credit - journal_lines.debit'));
    }
}
