<?php

namespace App\Services\Reports;

use App\Models\Account;
use App\Models\Period;
use Carbon\CarbonInterface;

/**
 * FIN-015: akun Laba Rugi (nominal) dimulai dari nol tiap 1 Januari di Buku Besar dan Neraca Saldo.
 *
 * Bila tahun lalu belum ditutup buku (jurnal penutup 31 Desember belum dibuat), sisa saldo akun pendapatan
 * & beban sebelum 1 Januari dipindahkan ke Laba Ditahan HANYA untuk tampilan, tanpa membuat jurnal, sama
 * seperti Neraca. Neraca Saldo tetap seimbang dan angka Buku Besar akun Laba Rugi = Laba Rugi YTD.
 *
 * Contoh: 2026 belum ditutup, Pendapatan Jasa 2026 = K 900.000, Gaji = D 1.000.000. Januari 2027:
 * saldo awal Pendapatan Jasa 0, Gaji 0, Laba Ditahan bertambah D 100.000 (rugi tahun lalu).
 *
 * Bila tahun lalu sudah ditutup, saldo akun nominal sebelum 1 Januari sudah nol sehingga tidak ada pemindahan.
 */
final class PriorYearCarryForward
{
    /** @var array<int, string> account_id => saldo (debit − kredit) akun nominal sebelum 1 Januari */
    private array $nominal = [];

    private string $total = '0.00';

    private ?int $retainedAccountId;

    public function __construct(?Period $target, private CarbonInterface $yearStart)
    {
        $this->yearStart = $yearStart->copy()->startOfYear();

        $rows = LedgerTotals::approvedLines($target)
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('accounts.category', Account::NOMINAL_CATEGORIES)
            ->where('journals.transaction_date', '<', $this->yearStart->toDateString())
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
            ->get();

        foreach ($rows as $row) {
            $net = bcsub(LedgerTotals::money($row->debit), LedgerTotals::money($row->credit), 2);
            if (bccomp($net, '0', 2) !== 0) {
                $this->nominal[(int) $row->account_id] = $net;
                $this->total = bcadd($this->total, $net, 2);
            }
        }

        $this->retainedAccountId = Account::where('is_retained_earnings', true)->where('is_active', true)->value('id');
    }

    public static function for(?Period $target, CarbonInterface $date): self
    {
        return new self($target, $date);
    }

    /**
     * Koreksi saldo (debit − kredit) akun untuk tampilan: akun nominal dikurangi sisa tahun lalu,
     * akun Laba Ditahan ditambah seluruh sisa itu.
     */
    public function adjustment(Account $account): string
    {
        $delta = '0.00';
        if (isset($this->nominal[$account->id])) {
            $delta = bcsub($delta, $this->nominal[$account->id], 2);
        }
        if ($this->retainedAccountId !== null && $account->id === $this->retainedAccountId) {
            $delta = bcadd($delta, $this->total, 2);
        }

        return $delta;
    }

    /** Ada laba/rugi tahun-tahun lalu yang belum ditutup ke Laba Ditahan. */
    public function hasUnclosed(): bool
    {
        return bccomp($this->total, '0', 2) !== 0;
    }

    /** Laba (positif) atau rugi (negatif) tahun-tahun lalu yang belum ditutup. */
    public function unclosedProfit(): string
    {
        return bcsub('0', $this->total, 2);
    }

    /** Saldo (debit − kredit) yang dipindah ke Laba Ditahan. */
    public function retainedDelta(): string
    {
        return $this->total;
    }

    public function retainedAccountId(): ?int
    {
        return $this->retainedAccountId;
    }

    /** Tahun terakhir yang belum ditutup (tahun sebelum tahun yang dilihat). */
    public function previousYear(): int
    {
        return $this->yearStart->year - 1;
    }
}
