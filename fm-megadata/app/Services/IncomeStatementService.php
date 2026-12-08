<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Satu-satunya sumber angka laba rugi (web, PDF, dashboard, API).
 *
 * Nilai NETO per akun: pendapatan = kredit - debit, beban = debit - kredit, sehingga retur penjualan,
 * potongan, dan refund beban ikut mengurangi. Jurnal penutup (type=closing) dikecualikan karena hanya
 * memindahkan saldo nominal ke ekuitas; tanpa pengecualian ini laba bulan yang sudah ditutup menjadi nol.
 */
class IncomeStatementService
{
    /**
     * Total laba rugi YTD (1 Januari s.d. akhir bulan) per kelompok.
     *
     * @return array{revenue: float, cogs: float, opex: float, otherIncome: float, otherExpense: float}
     */
    public function ytdTotals(int $year, int $month): array
    {
        $byCategory = $this->ytdQuery($year, $month)
            ->groupBy('accounts.category')
            ->selectRaw('accounts.category, '.$this->netExpression().' as amount')
            ->pluck('amount', 'category');

        $amount = fn (string $category): float => (float) ($byCategory[$category] ?? 0);

        return [
            'revenue' => $amount('pendapatan'),
            'cogs' => $amount('biaya_produksi'),
            'opex' => $amount('biaya_operasional'),
            'otherIncome' => $amount('pendapatan_lain'),
            'otherExpense' => $amount('beban_lain'),
        ];
    }

    /**
     * Rincian per akun YTD; jumlah per kategori sama persis dengan ytdTotals. Akun bernilai nol dilewati.
     *
     * @return array<string, list<array{id: int, code: string, name: string, amount: float}>>
     */
    public function ytdDetails(int $year, int $month): array
    {
        $details = array_fill_keys(Account::NOMINAL_CATEGORIES, []);

        $rows = $this->ytdQuery($year, $month)
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.category')
            ->selectRaw('accounts.id, accounts.code, accounts.name, accounts.category, '.$this->netExpression().' as amount')
            ->orderBy('accounts.code')
            ->get();

        foreach ($rows as $row) {
            $amount = Money::toFloat((string) $row->amount);
            if (Money::isZero((string) $row->amount)) {
                continue;
            }
            $details[$row->category][] = ['id' => (int) $row->id, 'code' => $row->code, 'name' => $row->name, 'amount' => $amount];
        }

        return $details;
    }

    /**
     * Pendapatan dan beban neto per periode (berdasarkan period_id jurnal).
     *
     * @param  list<int>  $periodIds
     * @return Collection<int, array{revenue: float, expense: float}>
     */
    public function totalsByPeriod(array $periodIds): Collection
    {
        if ($periodIds === []) {
            return collect();
        }

        $income = implode(',', array_fill(0, count(Account::INCOME_CATEGORIES), '?'));
        $expense = implode(',', array_fill(0, count(Account::EXPENSE_CATEGORIES), '?'));

        return $this->baseQuery()
            ->whereIn('journals.period_id', $periodIds)
            ->groupBy('journals.period_id')
            ->selectRaw("
                journals.period_id,
                COALESCE(SUM(CASE WHEN accounts.category IN ({$income}) THEN journal_lines.credit - journal_lines.debit ELSE 0 END), 0) as revenue,
                COALESCE(SUM(CASE WHEN accounts.category IN ({$expense}) THEN journal_lines.debit - journal_lines.credit ELSE 0 END), 0) as expense
            ", [...Account::INCOME_CATEGORIES, ...Account::EXPENSE_CATEGORIES])
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->period_id => ['revenue' => (float) $row->revenue, 'expense' => (float) $row->expense]]);
    }

    /**
     * Jumlah pendapatan dan beban neto untuk sekumpulan periode.
     *
     * @param  list<int>  $periodIds
     * @return array{revenue: float, expense: float}
     */
    public function totalsForPeriods(array $periodIds): array
    {
        $rows = $this->totalsByPeriod($periodIds);

        // FIN-007: dijumlah tepat.
        return [
            'revenue' => Money::toFloat(Money::add(...$rows->pluck('revenue')->all())),
            'expense' => Money::toFloat(Money::add(...$rows->pluck('expense')->all())),
        ];
    }

    /**
     * Akun beban neto terbesar dalam satu periode.
     *
     * @return Collection<int, array{code: string, name: string, total: float}>
     */
    public function topExpenses(int $periodId, int $limit = 5): Collection
    {
        return $this->baseQuery()
            ->where('journals.period_id', $periodId)
            ->whereIn('accounts.category', Account::EXPENSE_CATEGORIES)
            ->groupBy('accounts.code', 'accounts.name')
            ->selectRaw('accounts.code, accounts.name, SUM(journal_lines.debit - journal_lines.credit) as total')
            ->get()
            ->map(fn ($row) => ['code' => $row->code, 'name' => $row->name, 'total' => (float) $row->total])
            ->filter(fn ($row) => Money::cmp($row['total'], '0') > 0)
            ->sortByDesc('total')
            ->take($limit)
            ->values();
    }

    /**
     * Rincian neto per akun dalam satu periode untuk satu sisi laba rugi (komposisi dashboard).
     * Pendapatan = kredit - debit, beban = debit - kredit; akun bernilai nol atau negatif dilewati.
     * Diurutkan dari nilai terbesar. Nilai uang berupa string desimal (BCMath).
     *
     * @param  'income'|'expense'  $side
     * @return Collection<int, array{code: string, name: string, total: string}>
     */
    public function breakdownByAccount(int $periodId, string $side): Collection
    {
        $categories = $side === 'income' ? Account::INCOME_CATEGORIES : Account::EXPENSE_CATEGORIES;
        $net = $side === 'income' ? 'journal_lines.credit - journal_lines.debit' : 'journal_lines.debit - journal_lines.credit';

        return $this->baseQuery()
            ->where('journals.period_id', $periodId)
            ->whereIn('accounts.category', $categories)
            ->groupBy('accounts.code', 'accounts.name')
            ->selectRaw("accounts.code, accounts.name, SUM({$net}) as total")
            ->get()
            ->map(fn ($row) => ['code' => $row->code, 'name' => $row->name, 'total' => Money::normalize((string) $row->total)])
            ->filter(fn ($row) => Money::cmp($row['total'], '0') > 0)
            ->sort(fn ($a, $b) => Money::cmp($b['total'], $a['total']) ?: strcmp($a['code'], $b['code']))
            ->values();
    }

    /**
     * Baris jurnal approved non-penutup pada akun nominal.
     */
    private function baseQuery(): Builder
    {
        return JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.type', '!=', 'closing')
            ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES);
    }

    private function ytdQuery(int $year, int $month): Builder
    {
        $nextMonth = Carbon::create($year, $month, 1)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $query = $this->baseQuery()
            ->where('journals.transaction_date', '>=', sprintf('%04d-01-01', $year))
            ->where('journals.transaction_date', '<', $nextMonth);
        Journal::applyBookBoundary($query, $period);

        return $query;
    }

    /**
     * Ekspresi SQL nilai neto sesuai sisi normal kategori (pendapatan: kredit - debit, beban: debit - kredit).
     */
    private function netExpression(): string
    {
        $income = implode(',', array_map(fn (string $c) => "'{$c}'", Account::INCOME_CATEGORIES));

        return "SUM(CASE WHEN accounts.category IN ({$income}) THEN journal_lines.credit - journal_lines.debit ELSE journal_lines.debit - journal_lines.credit END)";
    }
}
