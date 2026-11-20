<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan perubahan modal: modal awal tahun + laba/rugi netto + penambahan lain - prive = modal akhir.
 * Modal akhir selalu sama dengan total ekuitas di Neraca pada periode yang sama.
 */
class EquityChangeService
{
    /** Akun ekuitas dengan nama berikut dianggap prive (penarikan pemilik). */
    private const DRAWING_PATTERN = '/prive|penarikan|pengambilan/i';

    /**
     * @return array{openingEquity: float, netProfit: float, otherAdditions: float, drawings: float, totalAddition: float, closingEquity: float}
     */
    public function compute(int $year, int $month): array
    {
        $yearStart = sprintf('%04d-01-01', $year);
        $nextMonth = Carbon::create($year, $month, 1)->addMonth()->format('Y-m-d');

        $prevPeriod = Period::where('year', $year - 1)->where('month', 12)->first();
        $currentPeriod = Period::where('year', $year)->where('month', $month)->first();

        $equityBefore = $this->equityBalances($yearStart, $prevPeriod);
        $equityNow = $this->equityBalances($nextMonth, $currentPeriod);

        $openingNet = $this->netNominalBalance($yearStart, $prevPeriod);
        $closingNet = $this->netNominalBalance($nextMonth, $currentPeriod);
        $openingEquity = $equityBefore->sum() + $openingNet;

        $names = Account::where('category', 'ekuitas')->pluck('name', 'id');
        $drawings = 0.0;
        $otherAdditions = 0.0;
        foreach ($equityNow->keys()->merge($equityBefore->keys())->unique() as $accountId) {
            $change = (float) ($equityNow[$accountId] ?? 0) - (float) ($equityBefore[$accountId] ?? 0);
            if (preg_match(self::DRAWING_PATTERN, (string) ($names[$accountId] ?? ''))) {
                $drawings += -$change;
            } else {
                $otherAdditions += $change;
            }
        }

        $netProfit = $closingNet - $openingNet;
        $totalAddition = $netProfit + $otherAdditions - $drawings;

        return [
            'openingEquity' => (float) $openingEquity,
            'netProfit' => (float) $netProfit,
            'otherAdditions' => (float) $otherAdditions,
            'drawings' => (float) $drawings,
            'totalAddition' => (float) $totalAddition,
            'closingEquity' => (float) ($openingEquity + $totalAddition),
        ];
    }

    /**
     * Saldo (kredit - debit) tiap akun ekuitas aktif untuk jurnal approved sebelum tanggal tertentu.
     *
     * @return Collection<int, float>
     */
    private function equityBalances(string $before, ?Period $period)
    {
        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $before)
            ->where('accounts.is_active', true)
            ->where('accounts.category', 'ekuitas');
        Journal::applyBookBoundary($query, $period);

        return $query->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, SUM(journal_lines.credit - journal_lines.debit) as balance')
            ->pluck('balance', 'account_id')
            ->map(fn ($v) => (float) $v);
    }

    /**
     * Laba rugi bersih kumulatif dari awal buku s.d. sebelum tanggal tertentu (saldo net akun nominal).
     */
    public function netNominalBalance(string $before, ?Period $period): float
    {
        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $before)
            ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES);
        Journal::applyBookBoundary($query, $period);

        return (float) $query->sum(\DB::raw('journal_lines.credit - journal_lines.debit'));
    }
}
