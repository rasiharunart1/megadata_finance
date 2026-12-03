<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Services\LedgerService;
use App\Services\Reports\PriorYearCarryForward;
use App\Services\Reports\TrialBalanceReport;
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
            'carryForward' => PriorYearCarryForward::for($period, Carbon::create($year, $month, 1)),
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
        $carryForward = null;

        if ($allTransactions) {
            $monthStart = Carbon::parse(sprintf('%04d-%02d-01', $year, $month));
            $nextMonth = $monthStart->copy()->addMonth()->format('Y-m-d');
            // FIN-015: akun Laba Rugi hanya transaksi sejak 1 Januari; sisa tahun lalu yang belum ditutup
            // tampil sebagai saldo awal Laba Ditahan, sehingga saldo akhir = Neraca Saldo.
            $carryForward = PriorYearCarryForward::for($period, $monthStart);
            $isNominal = in_array($account->category, Account::NOMINAL_CATEGORIES, true);
            $openingSigned = $carryForward->adjustment($account);
            if ($isNominal) {
                $openingSigned = '0.00';
            }
            $openingBalance = $account->normal_balance === 'D' ? Money::normalize($openingSigned) : Money::mul($openingSigned, '-1');
            $lines = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journal_lines.account_id', $account->id)
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->when($isNominal, fn ($q) => $q->where('journals.transaction_date', '>=', $monthStart->copy()->startOfYear()->format('Y-m-d')))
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
            // FIN-015: akun Laba Rugi mulai 1 Januari; sisa tahun lalu yang belum ditutup ke Laba Ditahan.
            $carryForward = PriorYearCarryForward::for($period, Carbon::parse($start));
            $openingSigned = Money::add($openingSigned, $carryForward->adjustment($account));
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
            'carryForward' => $carryForward,
        ]);
    }

    /**
     * Neraca saldo: seluruh akun COA aktif dengan saldo kumulatif s.d. periode tertentu.
     */
    public function trialBalance(Request $request, TrialBalanceReport $report): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $data = $report->generate($year, $month);
        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('ledger.trial-balance', $data + compact('year', 'month', 'periods'));
    }
}
