<?php

namespace App\Services\Reports;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Neraca Saldo: saldo seluruh akun aktif s.d. akhir bulan. Dipakai halaman dan export Excel agar sama.
 *
 * Akun neraca (aset, kewajiban, modal) kumulatif sejak awal; akun Laba Rugi mulai 1 Januari tahun yang
 * dilihat (FIN-015). Sisa laba/rugi tahun lalu yang belum ditutup tampil di Laba Ditahan (atau baris
 * "Laba Ditahan (laba tahun lalu belum ditutup)" bila belum ada akun penanda), sehingga tetap seimbang.
 */
class TrialBalanceReport
{
    /**
     * @return array{rows: Collection<int, object>, totalDebit: float, totalCredit: float, abnormalCount: int, carryForward: PriorYearCarryForward}
     */
    public function generate(int $year, int $month): array
    {
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $nextMonth = $monthStart->copy()->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $scope = fn ($q) => $q
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved')
            ->where('journals.transaction_date', '<', $nextMonth)
            ->tap(fn ($q) => Journal::applyBookBoundary($q, $period));

        $accounts = Account::where('is_active', true)
            ->withSum(['journalLines as total_debit' => $scope], 'debit')
            ->withSum(['journalLines as total_credit' => $scope], 'credit')
            ->orderBy('code')
            ->get();

        $carry = PriorYearCarryForward::for($period, $monthStart);

        $rows = $accounts->map(function (Account $account) use ($carry) {
            $net = Money::add(
                Money::sub((string) ($account->total_debit ?? '0'), (string) ($account->total_credit ?? '0')),
                $carry->adjustment($account),
            );

            return $this->row($account->id, $account->code, $account->name, $account->category, $account->normal_balance, $net, $account->hasAbnormalBalance($net));
        })->values();

        if ($carry->hasUnclosed() && $carry->retainedAccountId() === null) {
            $rows->push($this->row(null, '', 'Laba Ditahan (laba tahun lalu belum ditutup)', 'ekuitas', 'K', $carry->retainedDelta(), false));
        }

        // FIN-007: total dijumlah tepat; float hanya bentuk keluaran.
        return [
            'rows' => $rows,
            'totalDebit' => Money::toFloat(Money::add(...$rows->pluck('debit_exact')->all())),
            'totalCredit' => Money::toFloat(Money::add(...$rows->pluck('credit_exact')->all())),
            'abnormalCount' => $rows->where('abnormal', true)->count(),
            'carryForward' => $carry,
        ];
    }

    private function row(?int $id, string $code, string $name, string $category, string $normalBalance, string $net, bool $abnormal): object
    {
        $side = Money::cmp($net, '0');

        return (object) [
            'code' => $code,
            'name' => $name,
            'category' => $category,
            'id' => $id,
            'normal_balance' => $normalBalance,
            'debit' => $side > 0 ? Money::toFloat($net) : 0,
            'credit' => $side < 0 ? Money::toFloat(Money::abs($net)) : 0,
            'debit_exact' => $side > 0 ? Money::normalize($net) : '0.00',
            'credit_exact' => $side < 0 ? Money::abs($net) : '0.00',
            'abnormal' => $abnormal,
        ];
    }
}
