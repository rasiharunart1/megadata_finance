<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

        $openingEquity = $this->equityBalances($yearStart, $prevPeriod)->sum()
            + $this->netNominalBalance($yearStart, $prevPeriod);

        // Mutasi tahun berjalan TANPA jurnal penutup: tutup buku hanya memindahkan laba dari akun
        // nominal ke laba ditahan (net nol), jadi laba tetap terbaca sebagai laba, bukan "modal lainnya".
        $netProfit = $this->nominalFlow($yearStart, $nextMonth, $currentPeriod);
        $equityFlow = $this->equityBalances($nextMonth, $currentPeriod, $yearStart);

        $equityAccounts = Account::where('category', 'ekuitas')->get(['id', 'name', 'is_contra'])->keyBy('id');
        $drawings = 0.0;
        $otherAdditions = 0.0;
        foreach ($equityFlow as $accountId => $change) {
            // Prive = akun ekuitas kontra (template: 300003), atau dikenali dari namanya untuk COA lama.
            $account = $equityAccounts->get($accountId);
            if ($account?->is_contra || preg_match(self::DRAWING_PATTERN, (string) $account?->name)) {
                $drawings += -$change;
            } else {
                $otherAdditions += $change;
            }
        }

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
            ->selectRaw('journal_lines.account_id, SUM(journal_lines.credit - journal_lines.debit) as balance')
            ->pluck('balance', 'account_id')
            ->map(fn ($v) => (float) $v);
    }

    /**
     * Laba rugi bersih dari mutasi akun nominal dalam rentang tanggal, tanpa jurnal penutup.
     */
    private function nominalFlow(string $from, string $before, ?Period $period): float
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

        return (float) $query->sum(DB::raw('journal_lines.credit - journal_lines.debit'));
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
