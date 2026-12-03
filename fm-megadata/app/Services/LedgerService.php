<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use App\Services\Reports\PriorYearCarryForward;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Rincian buku besar seluruh akun dalam satu periode (bulan). Dipakai bersama oleh halaman Buku Besar
 * dan export Excel/PDF agar angkanya selalu sama.
 */
class LedgerService
{
    /**
     * @return Collection<int, object{account: Account, opening: float, rows: Collection<int, object>, total_debit: float, total_credit: float, closing: float}>
     */
    public function sections(CarbonInterface $from, CarbonInterface $to, string $search = ''): Collection
    {
        $start = $from->copy()->startOfDay()->format('Y-m-d');
        $end = $to->copy()->startOfDay()->format('Y-m-d');
        $period = Period::where('year', (int) $to->format('Y'))->where('month', (int) $to->format('n'))->first();

        $accounts = Account::where('is_active', true)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->orderBy('code')
            ->get();

        $openingQuery = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved')
            // Jurnal saldo awal (dari input COA) yang jatuh di periode ini dihitung sebagai saldo awal, bukan transaksi.
            ->where(fn ($w) => $w
                ->where('journals.transaction_date', '<', $start)
                ->orWhere(fn ($o) => $o->where('journals.type', 'opening')->where('journals.transaction_date', '<=', $end)));
        Journal::applyBookBoundary($openingQuery, $period);

        $opening = $openingQuery
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) as balance')
            ->pluck('balance', 'account_id');

        // FIN-015: akun Laba Rugi mulai 1 Januari; sisa tahun lalu yang belum ditutup ke Laba Ditahan.
        $carryForward = PriorYearCarryForward::for($period, $from);

        $linesByAccount = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved')
            ->where('journals.type', '!=', 'opening')
            ->where('journals.transaction_date', '>=', $start)
            ->where('journals.transaction_date', '<=', $end)
            ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))
            ->orderBy('journals.transaction_date')
            ->orderBy('journals.id')
            ->orderBy('journal_lines.line_order')
            ->select('journal_lines.account_id', 'journal_lines.debit', 'journal_lines.credit', 'journal_lines.ref', 'journals.id as journal_id', 'journals.journal_no', 'journals.type as journal_type', 'journals.transaction_date', 'journals.description as journal_description')
            ->get()
            ->groupBy('account_id');

        return $accounts->map(function (Account $account) use ($opening, $linesByAccount, $carryForward) {
            // FIN-007: saldo berjalan dihitung tepat (BCMath); nilai float hanya bentuk keluaran untuk tampilan.
            $sign = $account->normal_balance === 'D' ? '1' : '-1';
            $openingBalance = Money::mul(Money::add((string) ($opening[$account->id] ?? '0'), $carryForward->adjustment($account)), $sign);
            $running = $openingBalance;
            $totalDebit = '0.00';
            $totalCredit = '0.00';

            $rows = ($linesByAccount[$account->id] ?? collect())->map(function ($line) use (&$running, &$totalDebit, &$totalCredit, $sign) {
                $running = Money::add($running, Money::mul(Money::sub((string) $line->debit, (string) $line->credit), $sign));
                $totalDebit = Money::add($totalDebit, (string) $line->debit);
                $totalCredit = Money::add($totalCredit, (string) $line->credit);

                return (object) [
                    'journal_id' => $line->journal_id,
                    'journal_no' => $line->journal_no,
                    'type' => $line->journal_type,
                    'type_label' => Journal::TYPE_LABELS[$line->journal_type] ?? ucfirst((string) $line->journal_type),
                    'date' => $line->transaction_date,
                    'description' => $line->journal_description,
                    'ref' => $line->ref,
                    'debit' => Money::toFloat((string) $line->debit),
                    'credit' => Money::toFloat((string) $line->credit),
                    'balance' => Money::toFloat($running),
                ];
            })->values();

            return (object) [
                'account' => $account,
                'opening' => Money::toFloat($openingBalance),
                'rows' => $rows,
                'total_debit' => Money::toFloat($totalDebit),
                'total_credit' => Money::toFloat($totalCredit),
                'closing' => Money::toFloat($running),
                'opening_is_zero' => Money::isZero($openingBalance),
            ];
        })->filter(fn ($section) => $section->rows->isNotEmpty() || ! $section->opening_is_zero)->values();
    }
}
