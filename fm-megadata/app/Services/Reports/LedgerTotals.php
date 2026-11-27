<?php

namespace App\Services\Reports;

use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Agregat SQL (SUM ... GROUP BY) atas baris jurnal approved, dipakai bersama semua laporan.
 * Hasil berupa string desimal (BCMath), bukan float.
 */
final class LedgerTotals
{
    /**
     * Baris jurnal approved dalam buku berjalan (periode archived dikecualikan kecuali yang dilihat).
     */
    public static function approvedLines(?Period $target): Builder
    {
        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved');
        Journal::applyBookBoundary($query, $target);

        return $query;
    }

    /**
     * Σ debit dan Σ kredit per akun, untuk tanggal <= $until (dan >= $from bila diisi).
     *
     * @return array<int, array{debit: string, credit: string}>
     */
    public static function perAccount(?Period $target, CarbonInterface $until, ?CarbonInterface $from = null, bool $excludeClosing = false): array
    {
        $rows = self::approvedLines($target)
            ->where('journals.transaction_date', '<', self::dayAfter($until))
            ->when($from !== null, fn ($q) => $q->where('journals.transaction_date', '>=', $from->toDateString()))
            ->when($excludeClosing, fn ($q) => $q->where('journals.type', '!=', 'closing'))
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $totals[(int) $row->account_id] = [
                'debit' => self::money($row->debit),
                'credit' => self::money($row->credit),
            ];
        }

        return $totals;
    }

    /**
     * Saldo bersih (kredit - debit) seluruh akun pada kategori tertentu.
     *
     * @param  list<string>  $categories
     */
    public static function creditMinusDebit(?Period $target, array $categories, CarbonInterface $until, ?CarbonInterface $from = null, bool $excludeClosing = false): string
    {
        $row = self::approvedLines($target)
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('accounts.category', $categories)
            ->where('journals.transaction_date', '<', self::dayAfter($until))
            ->when($from !== null, fn ($q) => $q->where('journals.transaction_date', '>=', $from->toDateString()))
            ->when($excludeClosing, fn ($q) => $q->where('journals.type', '!=', 'closing'))
            ->selectRaw('COALESCE(SUM(journal_lines.credit), 0) as credit, COALESCE(SUM(journal_lines.debit), 0) as debit')
            ->first();

        return bcsub(self::money($row?->credit), self::money($row?->debit), 2);
    }

    /**
     * Batas atas eksklusif (hari berikutnya). Membandingkan dengan '<= Y-m-d' keliru di SQLite karena
     * tanggal tersimpan sebagai 'Y-m-d 00:00:00'; '< hari berikutnya' benar di SQLite dan PostgreSQL.
     */
    public static function dayAfter(CarbonInterface|string $date): string
    {
        $date = is_string($date) ? Carbon::parse($date) : $date;

        return $date->copy()->addDay()->toDateString();
    }

    public static function money(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        $string = is_float($value) ? sprintf('%.2f', $value) : (string) $value;

        return bcadd($string, '0', 2);
    }

    /** @param  list<string>  $values */
    public static function sum(array $values): string
    {
        $total = '0.00';
        foreach ($values as $value) {
            $total = bcadd($total, $value, 2);
        }

        return $total;
    }
}
