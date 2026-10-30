<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\BumdesAdjustment;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\Signatory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Hub laporan: ringkasan angka keuangan s.d. periode default/terpilih.
     */
    public function index(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        [$revenue, $cogs, $opex, $otherIncome, $otherExpense, $usoExpense] = $this->incomeStatementData($year, $month);
        $netProfit = $revenue - $cogs - $opex + $otherIncome - $otherExpense - $usoExpense;

        [$totalAssets, $totalLiabilities, $totalEquity] = $this->balanceTotals($year, $month);

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.index', [
            'year' => $year, 'month' => $month,
            'revenue' => $revenue, 'netProfit' => $netProfit,
            'totalAssets' => $totalAssets, 'totalLiabilities' => $totalLiabilities, 'totalEquity' => $totalEquity,
            'periods' => $periods,
        ]);
    }

    /**
     * Laba Rugi: pendapatan - beban untuk periode tertentu (bulan berjalan + YTD).
     */
    public function incomeStatement(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $version = $request->input('version') === 'bumdes' ? 'bumdes' : 'standard';

        [$revenue, $cogs, $opex, $otherIncome, $otherExpense, $usoExpense] = $this->incomeStatementData($year, $month);

        // Versi BUMDes: kurangi beban sesuai penyesuaian (LABA RUGI kolom G, H = E - G)
        $bumdesAdjustments = collect();
        if ($version === 'bumdes') {
            $bumdesAdjustments = BumdesAdjustment::active()
                ->where(function ($q) use ($year, $month) {
                    $q->whereNull('year')->orWhere(function ($q2) use ($year, $month) {
                        $q2->where('year', $year)->where(function ($q3) use ($month) {
                            $q3->whereNull('month')->orWhere('month', '>=', $month);
                        });
                    });
                })
                ->with('account')
                ->get();

            foreach ($bumdesAdjustments as $adj) {
                $category = $adj->account?->category;
                if ($category === 'biaya_operasional') {
                    $opex -= (float) $adj->adjustment;
                } elseif ($category === 'biaya_produksi') {
                    $cogs -= (float) $adj->adjustment;
                } elseif ($category === 'beban_lain') {
                    $otherExpense -= (float) $adj->adjustment;
                } elseif ($category === 'beban_bhp_uso') {
                    $usoExpense -= (float) $adj->adjustment;
                } elseif ($category === 'pendapatan') {
                    $revenue -= (float) $adj->adjustment;
                } elseif ($category === 'pendapatan_lain') {
                    $otherIncome -= (float) $adj->adjustment;
                }
            }
        }

        $grossProfit = $revenue - $cogs;
        $operatingProfit = $grossProfit - $opex;
        $netProfit = $operatingProfit + $otherIncome - $otherExpense - $usoExpense;

        // YoY: bulan sama tahun lalu
        [$prevRevenue, $prevCogs, $prevOpex, $prevOtherIncome, $prevOtherExpense, $prevUsoExpense] = $this->incomeStatementData($year - 1, $month);
        $prevNet = $prevRevenue - $prevCogs - $prevOpex + $prevOtherIncome - $prevOtherExpense - $prevUsoExpense;

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.income-statement', [
            'year' => $year, 'month' => $month, 'version' => $version,
            'revenue' => $revenue, 'cogs' => $cogs, 'opex' => $opex,
            'otherIncome' => $otherIncome, 'otherExpense' => $otherExpense, 'usoExpense' => $usoExpense,
            'grossProfit' => $grossProfit, 'operatingProfit' => $operatingProfit, 'netProfit' => $netProfit,
            'prevNet' => $prevNet,
            'bumdesAdjustments' => $bumdesAdjustments,
            'signatories' => $this->activeSignatories(),
            'periods' => $periods,
        ]);
    }

    /**
     * Neraca: posisi aset/hutang/ekuitas s.d. akhir periode.
     */
    public function balanceSheet(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);
        $version = $request->input('version') === 'bumdes' ? 'bumdes' : 'standard';
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $accounts = Account::where('is_active', true)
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

        // YoY: saldo per akun s.d. bulan sama tahun lalu (NERACA kolom E-F: SELISIH 2024 / PERUBAHAN 2025)
        $prevYear = $year - 1;
        $prevUntil = sprintf('%04d-%02d-01', $prevYear, $month);
        $prevNextMonth = \Carbon\Carbon::parse($prevUntil)->addMonth()->format('Y-m-d');
        $prevPeriod = Period::where('year', $prevYear)->where('month', $month)->first();

        $prevAccounts = Account::where('is_active', true)
            ->whereIn('category', ['aset', 'hutang', 'ekuitas'])
            ->withSum(['journalLines as prev_debit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $prevNextMonth)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $prevPeriod))],
                'debit')
            ->withSum(['journalLines as prev_credit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $prevNextMonth)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $prevPeriod))],
                'credit')
            ->get()
            ->keyBy('code');

        // Versi BUMDes: penyesuaian nilai manual per akun (NERACA kolom N/O)
        $bumdesAdjustments = collect();
        if ($version === 'bumdes') {
            $bumdesAdjustments = BumdesAdjustment::active()
                ->where(function ($q) use ($year, $month) {
                    $q->whereNull('year')->orWhere(function ($q2) use ($year, $month) {
                        $q2->where('year', $year)->where(function ($q3) use ($month) {
                            $q3->whereNull('month')->orWhere('month', '>=', $month);
                        });
                    });
                })
                ->with('account')
                ->get()
                ->groupBy(fn ($adj) => $adj->account?->code);
        }

        $mapRow = function ($a, string $sign) use ($prevAccounts, $bumdesAdjustments, $version) {
            $balance = $sign === 'D'
                ? (float) $a->total_debit - (float) $a->total_credit
                : (float) $a->total_credit - (float) $a->total_debit;

            $prev = $prevAccounts->get($a->code);
            $prevBalance = $prev ? ($sign === 'D'
                ? (float) $prev->prev_debit - (float) $prev->prev_credit
                : (float) $prev->prev_credit - (float) $prev->prev_debit) : 0.0;

            $row = (object) [
                'code' => $a->code, 'name' => $a->name, 'report_note' => $a->report_note,
                'balance' => $balance,
                'prev_balance' => $prevBalance,
                'change' => $balance - $prevBalance,
                'bumdes_note' => null,
            ];

            if ($version === 'bumdes' && $bumdesAdjustments->has($a->code)) {
                $adj = $bumdesAdjustments->get($a->code)->first();
                $row->bumdes_note = $adj->note;
            }

            return $row;
        };

        $assets = $accounts->where('category', 'aset')->map(fn ($a) => $mapRow($a, 'D'))->filter(fn ($r) => abs($r->balance) > 0.005);
        $liabilities = $accounts->where('category', 'hutang')->map(fn ($a) => $mapRow($a, 'K'))->filter(fn ($r) => abs($r->balance) > 0.005);

        // Laba rugi bersih kumulatif dari awal buku (NET nominal balances) —
        // otomatis benar sebelum maupun sesudah jurnal penutup (closing).
        $retainedEarnings = $this->netNominalBalance($year, $month, $period);

        $equityAccounts = $accounts->where('category', 'ekuitas')->map(fn ($a) => $mapRow($a, 'K'))->filter(fn ($r) => abs($r->balance) > 0.005);

        $totalAssets = $assets->sum('balance');
        $totalLiabilities = $liabilities->sum('balance');
        $totalEquity = $equityAccounts->sum('balance') + $retainedEarnings;

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.balance-sheet', [
            'year' => $year, 'month' => $month, 'version' => $version,
            'assets' => $assets, 'liabilities' => $liabilities, 'equityAccounts' => $equityAccounts,
            'retainedEarnings' => $retainedEarnings,
            'totalAssets' => $totalAssets, 'totalLiabilities' => $totalLiabilities, 'totalEquity' => $totalEquity,
            'bumdesAdjustments' => $bumdesAdjustments->flatten(),
            'signatories' => $this->activeSignatories(),
            'periods' => $periods,
        ]);
    }

    /**
     * Pejabat TTD aktif untuk blok tanda tangan laporan.
     */
    private function activeSignatories(): array
    {
        return [
            'approvers' => Signatory::approvers()->orderBy('name')->get(),
            'makers' => Signatory::makers()->orderBy('name')->get(),
        ];
    }

    /**
     * Total aset/hutang/ekuitas s.d. akhir periode (untuk ringkasan hub laporan).
     */
    private function balanceTotals(int $year, int $month): array
    {
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $row = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $nextMonth)
            ->where('accounts.is_active', true)
            ->whereIn('accounts.category', ['aset', 'hutang', 'ekuitas'])
            ->when($period, fn ($q) => Journal::applyBookBoundary($q, $period))
            ->selectRaw("
                SUM(CASE WHEN accounts.category = 'aset' THEN journal_lines.debit - journal_lines.credit ELSE 0 END) as total_assets,
                SUM(CASE WHEN accounts.category = 'hutang' THEN journal_lines.credit - journal_lines.debit ELSE 0 END) as total_liabilities,
                SUM(CASE WHEN accounts.category = 'ekuitas' THEN journal_lines.credit - journal_lines.debit ELSE 0 END) as total_equity_accounts
            ")
            ->first();

        $retainedEarnings = $this->netNominalBalance($year, $month, $period);

        return [
            (float) ($row->total_assets ?? 0),
            (float) ($row->total_liabilities ?? 0),
            (float) ($row->total_equity_accounts ?? 0) + $retainedEarnings,
        ];
    }

    /**
     * Data laba rugi s.d. bulan tertentu (YTD, hanya jurnal approved).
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
            $sumByCategory(['pendapatan'], 'credit'),                    // pendapatan usaha
            $sumByCategory(['biaya_produksi'], 'debit'),                 // HPP / biaya produksi
            $sumByCategory(['biaya_operasional'], 'debit'),              // beban operasional
            $sumByCategory(['pendapatan_lain'], 'credit'),               // pendapatan lain
            $sumByCategory(['beban_lain'], 'debit'),                     // beban lain
            $sumByCategory(['beban_bhp_uso'], 'debit'),                  // beban BHP USO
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

        $net = (float) $query->sum(\DB::raw('journal_lines.credit - journal_lines.debit'));

        return $net;
    }
}
