<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Services\LedgerService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    /**
     * Buku besar umum: rincian transaksi seluruh akun dalam satu periode (bulan).
     * Kode akun menaut ke buku besar akun tersebut untuk penelusuran lebih lanjut.
     */
    public function index(Request $request, LedgerService $ledger): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $search = trim((string) $request->input('search', ''));

        $period = Period::where('year', $year)->where('month', $month)->first();
        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.index', [
            'sections' => $ledger->sections(
                Carbon::create($year, $month, 1),
                Carbon::create($year, $month, 1)->endOfMonth(),
                $search,
            ),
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
        $openingBalance = '0.00';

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
            $openingRow = $openingQuery
                ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
                ->first();
            $openingSigned = Money::sub((string) ($openingRow?->debit ?? '0'), (string) ($openingRow?->credit ?? '0'));
            $openingBalance = $account->normal_balance === 'D' ? $openingSigned : Money::mul($openingSigned, '-1');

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
        // FIN-007: saldo berjalan dihitung tepat (BCMath); float hanya untuk tampilan.
        $running = Money::normalize((string) $openingBalance);
        $rows = $lines->map(function ($line) use (&$running, $account) {
            $movement = $account->normal_balance === 'D'
                ? Money::sub((string) $line->debit, (string) $line->credit)
                : Money::sub((string) $line->credit, (string) $line->debit);
            $running = Money::add($running, $movement);

            return (object) [
                'journal_id' => $line->journal_id,
                'journal_no' => $line->journal_no,
                'date' => $line->transaction_date,
                'description' => $line->journal_description,
                'debit' => Money::toFloat((string) $line->debit),
                'credit' => Money::toFloat((string) $line->credit),
                'balance' => Money::toFloat($running),
            ];
        });

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.account', [
            'account' => $account,
            'rows' => $rows,
            'openingBalance' => Money::toFloat((string) $openingBalance),
            'closingBalance' => Money::toFloat($running),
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
            $net = Money::sub((string) ($account->total_debit ?? '0'), (string) ($account->total_credit ?? '0'));
            $side = Money::cmp($net, '0');

            return (object) [
                'code' => $account->code,
                'name' => $account->name,
                'category' => $account->category,
                'id' => $account->id,
                'normal_balance' => $account->normal_balance,
                'debit' => $side > 0 ? Money::toFloat($net) : 0,
                'credit' => $side < 0 ? Money::toFloat(Money::abs($net)) : 0,
                'debit_exact' => $side > 0 ? $net : '0.00',
                'credit_exact' => $side < 0 ? Money::abs($net) : '0.00',
                'abnormal' => $account->hasAbnormalBalance($net),
            ];
        })->values();

        // FIN-007: total Neraca Saldo dijumlah tepat; float hanya bentuk keluaran.
        $totalDebit = Money::toFloat(Money::add(...$rows->pluck('debit_exact')->all()));
        $totalCredit = Money::toFloat(Money::add(...$rows->pluck('credit_exact')->all()));
        $abnormalCount = $rows->where('abnormal', true)->count();

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.trial-balance', compact('rows', 'totalDebit', 'totalCredit', 'abnormalCount', 'year', 'month', 'periods'));
    }
}
