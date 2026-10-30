<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalLine;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    /**
     * Buku besar: mutasi per akun dalam satu periode (bulan).
     */
    public function accountLedger(Request $request, Account $account): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $period = Period::where('year', $year)->where('month', $month)->first();

        $lines = collect();
        $openingBalance = 0.0;

        if ($period) {
            // Saldo awal = semua jurnal approved sebelum periode ini (akun D/K),
            // dikecualikan dari buku historis terarsip (double-count guard).
            $openingQuery = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journal_lines.account_id', $account->id)
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', sprintf('%04d-%02d-01', $year, $month));
            \App\Models\Journal::applyBookBoundary($openingQuery, $period);

            $openingBalance = $openingQuery
                ->selectRaw("COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) as balance")
                ->value('balance') ?? 0;

            $lines = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journal_lines.account_id', $account->id)
                ->where('journals.status', 'approved')
                ->where('journals.period_id', $period->id)
                ->orderBy('journals.transaction_date')
                ->orderBy('journals.id')
                ->select('journal_lines.*', 'journals.journal_no', 'journals.transaction_date', 'journals.description as journal_description')
                ->get();
        }

        // Hitung running balance
        $running = (float) $openingBalance;
        $rows = $lines->map(function ($line) use (&$running, $account) {
            $movement = $account->normal_balance === 'D'
                ? (float) $line->debit - (float) $line->credit
                : (float) $line->credit - (float) $line->debit;
            $running += $movement;

            return (object) [
                'journal_no' => $line->journal_no,
                'date' => $line->transaction_date,
                'description' => $line->journal_description,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
                'balance' => $running,
            ];
        });

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.account', [
            'account' => $account,
            'rows' => $rows,
            'openingBalance' => (float) $openingBalance,
            'closingBalance' => $running,
            'year' => $year,
            'month' => $month,
            'periods' => $periods,
            'periodExists' => (bool) $period,
        ]);
    }

    /**
     * Neraca saldo: semua akun dengan saldo kumulatif s.d. periode tertentu.
     */
    public function trialBalance(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $accounts = Account::where('is_active', true)
            ->whereNotIn('category', ['pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain', 'beban_bhp_uso'])
            ->withSum(['journalLines as total_debit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'debit')
            ->withSum(['journalLines as total_credit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'credit')
            ->orderBy('code')
            ->get();

        $rows = $accounts->map(function ($account) {
            $net = (float) $account->total_debit - (float) $account->total_credit;

            return (object) [
                'code' => $account->code,
                'name' => $account->name,
                'category' => $account->category,
                'debit' => $net > 0 ? abs($net) : 0,
                'credit' => $net < 0 ? abs($net) : 0,
            ];
        })->filter(fn ($r) => $r->debit > 0 || $r->credit > 0);

        $totalDebit = $rows->sum('debit');
        $totalCredit = $rows->sum('credit');

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.trial-balance', compact('rows', 'totalDebit', 'totalCredit', 'year', 'month', 'periods'));
    }
}
