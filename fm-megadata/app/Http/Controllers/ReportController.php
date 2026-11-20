<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Models\Signatory;
use App\Services\EquityChangeService;
use Carbon\Carbon;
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

        [$revenue, $cogs, $opex, $otherIncome, $otherExpense] = $this->incomeStatementData($year, $month);
        $netProfit = $revenue - $cogs - $opex + $otherIncome - $otherExpense;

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

        [$revenue, $cogs, $opex, $otherIncome, $otherExpense] = $this->incomeStatementData($year, $month);

        $grossProfit = $revenue - $cogs;
        $operatingProfit = $grossProfit - $opex;
        $netProfit = $operatingProfit + $otherIncome - $otherExpense;

        // Definisi NET: laba bersih kumulatif dari saldo nominal (credit - debit)
        // s.d. akhir bulan — dipakai di neraca sebagai laba ditahan. Selisih
        // dengan GROSS (YTD) berasal dari jurnal periode buku sebelumnya.
        $period = Period::where('year', $year)->where('month', $month)->first();
        $netProfitCumulative = $this->netNominalBalance($year, $month, $period);
        $profitReconciliation = $netProfitCumulative - $netProfit;

        // YoY: bulan sama tahun lalu
        [$prevRevenue, $prevCogs, $prevOpex, $prevOtherIncome, $prevOtherExpense] = $this->incomeStatementData($year - 1, $month);
        $prevNet = $prevRevenue - $prevCogs - $prevOpex + $prevOtherIncome - $prevOtherExpense;

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.income-statement', [
            'details' => $this->incomeStatementDetails($year, $month),
            'year' => $year, 'month' => $month,
            'revenue' => $revenue, 'cogs' => $cogs, 'opex' => $opex,
            'otherIncome' => $otherIncome, 'otherExpense' => $otherExpense,
            'grossProfit' => $grossProfit, 'operatingProfit' => $operatingProfit, 'netProfit' => $netProfit,
            'netProfitCumulative' => $netProfitCumulative,
            'profitReconciliation' => $profitReconciliation,
            'prevNet' => $prevNet,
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

        // YoY: saldo per akun s.d. bulan sama tahun lalu (NERACA kolom E-F: SELISIH 2024 / PERUBAHAN 2025)
        $prevYear = $year - 1;
        $prevUntil = sprintf('%04d-%02d-01', $prevYear, $month);
        $prevNextMonth = Carbon::parse($prevUntil)->addMonth()->format('Y-m-d');
        $prevPeriod = Period::where('year', $prevYear)->where('month', $month)->first();

        $prevAccounts = Account::where('is_active', true)
            ->whereIn('category', Account::BALANCE_CATEGORIES)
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

        $mapRow = function ($a, string $sign) use ($prevAccounts) {
            $balance = $sign === 'D'
                ? (float) $a->total_debit - (float) $a->total_credit
                : (float) $a->total_credit - (float) $a->total_debit;

            $prev = $prevAccounts->get($a->code);
            $prevBalance = $prev ? ($sign === 'D'
                ? (float) $prev->prev_debit - (float) $prev->prev_credit
                : (float) $prev->prev_credit - (float) $prev->prev_debit) : 0.0;

            $row = (object) [
                'code' => $a->code, 'name' => $a->name, 'category' => $a->category, 'report_note' => $a->report_note,
                'balance' => $balance,
                'prev_balance' => $prevBalance,
                'change' => $balance - $prevBalance,
                'abnormal' => $a->hasAbnormalBalance((float) $a->total_debit - (float) $a->total_credit),
            ];

            return $row;
        };

        $assets = $accounts->whereIn('category', Account::ASSET_CATEGORIES)->map(fn ($a) => $mapRow($a, 'D'))->filter(fn ($r) => abs($r->balance) > 0.005);
        $liabilities = $accounts->where('category', 'hutang')->map(fn ($a) => $mapRow($a, 'K'))->filter(fn ($r) => abs($r->balance) > 0.005);

        // Laba rugi bersih kumulatif dari awal buku (NET nominal balances) —
        // otomatis benar sebelum maupun sesudah jurnal penutup (closing).
        $retainedEarnings = $this->netNominalBalance($year, $month, $period);

        $equityAccounts = $accounts->where('category', 'ekuitas')->map(fn ($a) => $mapRow($a, 'K'))->filter(fn ($r) => abs($r->balance) > 0.005);

        $abnormalCount = $assets->where('abnormal', true)->count()
            + $liabilities->where('abnormal', true)->count()
            + $equityAccounts->where('abnormal', true)->count();

        $totalAssets = $assets->sum('balance');
        $totalLiabilities = $liabilities->sum('balance');
        $totalEquity = $equityAccounts->sum('balance') + $retainedEarnings;

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.balance-sheet', [
            'year' => $year, 'month' => $month,
            'assets' => $assets, 'liabilities' => $liabilities, 'equityAccounts' => $equityAccounts,
            'retainedEarnings' => $retainedEarnings,
            'totalAssets' => $totalAssets, 'totalLiabilities' => $totalLiabilities, 'totalEquity' => $totalEquity,
            'abnormalCount' => $abnormalCount,
            'signatories' => $this->activeSignatories(),
            'periods' => $periods,
        ]);
    }

    /**
     * Laporan perubahan modal: modal awal tahun, laba/rugi netto, prive, dan modal akhir.
     */
    public function equityChanges(Request $request, EquityChangeService $equity): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        return view('reports.equity-changes', $equity->compute($year, $month) + [
            'year' => $year,
            'month' => $month,
            'signatories' => $this->activeSignatories(),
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
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $row = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $nextMonth)
            ->where('accounts.is_active', true)
            ->whereIn('accounts.category', Account::BALANCE_CATEGORIES)
            ->when($period, fn ($q) => Journal::applyBookBoundary($q, $period))
            ->selectRaw("
                SUM(CASE WHEN accounts.category in ('aset_lancar','aset_tidak_lancar') THEN journal_lines.debit - journal_lines.credit ELSE 0 END) as total_assets,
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
    /**
     * Rincian per akun untuk Laba Rugi (YTD, jurnal approved, aturan periode buku yang sama
     * dengan total). Jumlah per kategori sama persis dengan total di incomeStatementData:
     * pendapatan memakai kredit, biaya memakai debit. Akun bernilai nol dilewati.
     *
     * @return array<string, list<array{id:int, code:string, name:string, amount:float}>>
     */
    private function incomeStatementDetails(int $year, int $month): array
    {
        $nextMonth = Carbon::parse(sprintf('%04d-%02d-01', $year, $month))->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();
        $creditCategories = ['pendapatan', 'pendapatan_lain'];

        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '>=', "{$year}-01-01")
            ->where('journals.transaction_date', '<', $nextMonth)
            ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES);
        Journal::applyBookBoundary($query, $period);

        $details = array_fill_keys(Account::NOMINAL_CATEGORIES, []);

        $rows = $query
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.category')
            ->selectRaw('accounts.id, accounts.code, accounts.name, accounts.category, SUM(journal_lines.debit) as total_debit, SUM(journal_lines.credit) as total_credit')
            ->orderBy('accounts.code')
            ->get();

        foreach ($rows as $row) {
            $amount = (float) (in_array($row->category, $creditCategories, true) ? $row->total_credit : $row->total_debit);
            if (abs($amount) < 0.005) {
                continue;
            }
            $details[$row->category][] = ['id' => (int) $row->id, 'code' => $row->code, 'name' => $row->name, 'amount' => $amount];
        }

        return $details;
    }

    private function incomeStatementData(int $year, int $month): array
    {
        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');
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
        ];
    }

    /**
     * Laba rugi bersih kumulatif dari awal buku berjalan s.d. akhir bulan tertentu,
     * dihitung dari saldo NET akun nominal (credit - debit). Immune terhadap jurnal
     * penutup: closing men-debit pendapatan dan men-kredit beban sehingga net tetap benar.
     */
    private function netNominalBalance(int $year, int $month, ?Period $period): float
    {
        $nextMonth = Carbon::parse(sprintf('%04d-%02d-01', $year, $month))->addMonth()->format('Y-m-d');

        return app(EquityChangeService::class)->netNominalBalance($nextMonth, $period);
    }
}
