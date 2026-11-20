<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    /**
     * Buku besar umum: rincian transaksi seluruh akun dalam satu periode (bulan).
     * Kode akun menaut ke buku besar akun tersebut untuk penelusuran lebih lanjut.
     */
    public function index(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $search = trim((string) $request->input('search', ''));

        $period = Period::where('year', $year)->where('month', $month)->first();
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');

        $accounts = Account::where('is_active', true)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->orderBy('code')
            ->get();

        $opening = collect();
        $linesByAccount = collect();

        if ($period) {
            $openingQuery = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                // Jurnal saldo awal (dari input COA) yang jatuh di periode ini dihitung sebagai saldo awal, bukan transaksi.
                ->where(fn ($w) => $w
                    ->where('journals.transaction_date', '<', $until)
                    ->orWhere(fn ($o) => $o->where('journals.type', 'opening')->where('journals.transaction_date', '<', $nextMonth)));
            Journal::applyBookBoundary($openingQuery, $period);

            $opening = $openingQuery
                ->groupBy('journal_lines.account_id')
                ->selectRaw('journal_lines.account_id, COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) as balance')
                ->pluck('balance', 'account_id');

            $linesByAccount = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.type', '!=', 'opening')
                ->where('journals.period_id', $period->id)
                ->orderBy('journals.transaction_date')
                ->orderBy('journals.id')
                ->orderBy('journal_lines.line_order')
                ->select('journal_lines.account_id', 'journal_lines.debit', 'journal_lines.credit', 'journal_lines.ref', 'journals.id as journal_id', 'journals.journal_no', 'journals.transaction_date', 'journals.description as journal_description')
                ->get()
                ->groupBy('account_id');
        }

        $sections = $accounts->map(function (Account $account) use ($opening, $linesByAccount) {
            $sign = $account->normal_balance === 'D' ? 1 : -1;
            $openingBalance = (float) ($opening[$account->id] ?? 0) * $sign;
            $running = $openingBalance;

            $rows = ($linesByAccount[$account->id] ?? collect())->map(function ($line) use (&$running, $sign) {
                $running += ((float) $line->debit - (float) $line->credit) * $sign;

                return (object) [
                    'journal_id' => $line->journal_id,
                    'journal_no' => $line->journal_no,
                    'date' => $line->transaction_date,
                    'description' => $line->journal_description,
                    'ref' => $line->ref,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                    'balance' => $running,
                ];
            });

            return (object) [
                'account' => $account,
                'opening' => $openingBalance,
                'rows' => $rows,
                'total_debit' => $rows->sum('debit'),
                'total_credit' => $rows->sum('credit'),
                'closing' => $running,
            ];
        })->filter(fn ($section) => $section->rows->isNotEmpty() || abs($section->opening) > 0.005)->values();

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.index', [
            'sections' => $sections,
            'year' => $year,
            'month' => $month,
            'search' => $search,
            'periods' => $periods,
            'periodExists' => (bool) $period,
        ]);
    }

    /**
     * Buku besar: mutasi per akun dalam satu periode (bulan).
     */
    public function accountLedger(Request $request, Account $account): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $period = Period::where('year', $year)->where('month', $month)->first();
        $allTransactions = $request->input('scope') === 'all';

        $lines = collect();
        $openingBalance = 0.0;

        if ($allTransactions) {
            $nextMonth = Carbon::parse(sprintf('%04d-%02d-01', $year, $month))->addMonth()->format('Y-m-d');
            $lines = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journal_lines.account_id', $account->id)
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))
                ->orderBy('journals.transaction_date')
                ->orderBy('journals.id')
                ->select('journal_lines.*', 'journals.id as journal_id', 'journals.journal_no', 'journals.transaction_date', 'journals.description as journal_description')
                ->get();
        } elseif ($period) {
            // Saldo awal = semua jurnal approved sebelum periode ini (akun D/K),
            // dikecualikan dari buku historis terarsip (double-count guard).
            $start = sprintf('%04d-%02d-01', $year, $month);
            $end = Carbon::parse($start)->addMonth()->format('Y-m-d');

            $openingQuery = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journal_lines.account_id', $account->id)
                ->where('journals.status', 'approved')
                // Jurnal saldo awal (dari input COA) di periode ini dihitung sebagai saldo awal, bukan transaksi.
                ->where(fn ($w) => $w
                    ->where('journals.transaction_date', '<', $start)
                    ->orWhere(fn ($o) => $o->where('journals.type', 'opening')->where('journals.transaction_date', '<', $end)));
            Journal::applyBookBoundary($openingQuery, $period);

            // Saldo sesuai saldo normal akun (debit-normal: D - K, kredit-normal: K - D)
            $openingSigned = (float) ($openingQuery
                ->selectRaw('COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) as balance')
                ->value('balance') ?? 0);
            $openingBalance = $account->normal_balance === 'D' ? $openingSigned : -$openingSigned;

            $lines = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journal_lines.account_id', $account->id)
                ->where('journals.status', 'approved')
                ->where('journals.type', '!=', 'opening')
                ->where('journals.period_id', $period->id)
                ->orderBy('journals.transaction_date')
                ->orderBy('journals.id')
                ->select('journal_lines.*', 'journals.id as journal_id', 'journals.journal_no', 'journals.transaction_date', 'journals.description as journal_description')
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
                'journal_id' => $line->journal_id,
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
            'allTransactions' => $allTransactions,
        ]);
    }

    /**
     * Neraca saldo: seluruh akun COA aktif dengan saldo kumulatif s.d. periode tertentu.
     */
    public function trialBalance(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $accounts = Account::where('is_active', true)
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

        $rows = $accounts->map(function ($account) {
            $net = (float) $account->total_debit - (float) $account->total_credit;

            return (object) [
                'code' => $account->code,
                'name' => $account->name,
                'category' => $account->category,
                'id' => $account->id,
                'normal_balance' => $account->normal_balance,
                'debit' => $net > 0 ? abs($net) : 0,
                'credit' => $net < 0 ? abs($net) : 0,
                'abnormal' => $account->hasAbnormalBalance($net),
            ];
        })->values();

        $totalDebit = $rows->sum('debit');
        $totalCredit = $rows->sum('credit');
        $abnormalCount = $rows->where('abnormal', true)->count();

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.trial-balance', compact('rows', 'totalDebit', 'totalCredit', 'abnormalCount', 'year', 'month', 'periods'));
    }
}
