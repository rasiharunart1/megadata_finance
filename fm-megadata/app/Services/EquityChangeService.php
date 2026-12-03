<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Support\Money;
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

        // FIN-007: dijumlah tepat (BCMath); float hanya bentuk keluaran lama.
        $openingEquity = Money::add($this->netNominalBalanceAmount($yearStart, $prevPeriod), ...$this->equityBalances($yearStart, $prevPeriod)->values()->all());

        // Mutasi tahun berjalan TANPA jurnal penutup: tutup buku hanya memindahkan laba dari akun
        // nominal ke laba ditahan (net nol), jadi laba tetap terbaca sebagai laba, bukan "modal lainnya".
        $netProfit = $this->nominalFlowAmount($yearStart, $nextMonth, $currentPeriod);
        $equityFlow = $this->equityBalances($nextMonth, $currentPeriod, $yearStart);

        $equityAccounts = Account::where('category', 'ekuitas')->get(['id', 'name', 'is_contra'])->keyBy('id');
        $drawings = '0.00';
        $otherAdditions = '0.00';
        foreach ($equityFlow as $accountId => $change) {
            // Prive = akun ekuitas kontra (template: 300003), atau dikenali dari namanya untuk COA lama.
            $account = $equityAccounts->get($accountId);
            if ($account?->is_contra || preg_match(self::DRAWING_PATTERN, (string) $account?->name)) {
                $drawings = Money::sub($drawings, $change);
            } else {
                $otherAdditions = Money::add($otherAdditions, $change);
            }
        }

        $totalAddition = Money::sub(Money::add($netProfit, $otherAdditions), $drawings);

        return [
            'openingEquity' => Money::toFloat($openingEquity),
            'netProfit' => Money::toFloat($netProfit),
            'otherAdditions' => Money::toFloat($otherAdditions),
            'drawings' => Money::toFloat($drawings),
            'totalAddition' => Money::toFloat($totalAddition),
            'closingEquity' => Money::toFloat(Money::add($openingEquity, $totalAddition)),
        ];
    }

    /**
     * Saldo (kredit - debit) tiap akun ekuitas aktif untuk jurnal approved sebelum tanggal tertentu.
     * Bila $from diisi: hanya mutasi mulai $from, tanpa jurnal penutup.
     *
     * @return Collection<int, float>
     */
    private function equityBalances(string $before, ?Period $period, ?string $from = null)
    {
        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $before)
            ->where('accounts.is_active', true)
            ->where('accounts.category', 'ekuitas')
            ->when($from !== null, fn ($q) => $q
                ->where('journals.transaction_date', '>=', $from)
                ->where('journals.type', '!=', 'closing'));
        Journal::applyBookBoundary($query, $period);

        return $query->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, COALESCE(SUM(journal_lines.credit), 0) - COALESCE(SUM(journal_lines.debit), 0) as balance')
            ->pluck('balance', 'account_id')
            ->map(fn ($v) => Money::normalize((string) $v));
    }

    /**
     * Laba rugi bersih dari mutasi akun nominal dalam rentang tanggal, tanpa jurnal penutup.
     */
    private function nominalFlowAmount(string $from, string $before, ?Period $period): string
    {
        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.type', '!=', 'closing')
            ->where('journals.transaction_date', '>=', $from)
            ->where('journals.transaction_date', '<', $before)
            ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES);
        Journal::applyBookBoundary($query, $period);

        return Money::sub(...$this->creditDebitSums($query));
    }

    /**
     * Laba rugi bersih kumulatif dari awal buku s.d. sebelum tanggal tertentu (saldo net akun nominal).
     */
    public function netNominalBalanceAmount(string $before, ?Period $period): string
    {
        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $before)
            ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES);
        Journal::applyBookBoundary($query, $period);

        return Money::sub(...$this->creditDebitSums($query));
    }

    /** Float untuk pemanggil lama (Neraca lama, test); dihitung tepat. */
    public function netNominalBalance(string $before, ?Period $period): float
    {
        return Money::toFloat($this->netNominalBalanceAmount($before, $period));
    }

    /** @return array{0: string, 1: string} Σ kredit, Σ debit */
    private function creditDebitSums($query): array
    {
        $row = $query->selectRaw('COALESCE(SUM(journal_lines.credit), 0) as credit, COALESCE(SUM(journal_lines.debit), 0) as debit')->first();

        return [Money::normalize((string) ($row?->credit ?? '0')), Money::normalize((string) ($row?->debit ?? '0'))];
    }
}
