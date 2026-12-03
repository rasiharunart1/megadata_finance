<?php

namespace App\Services\Reports;

use App\Models\Account;
use App\Models\Period;
use Carbon\CarbonInterface;

/**
 * Buku Besar per akun (template Excel, sheet Buku Besar) untuk rentang tanggal.
 *
 * Saldo awal = saldo awal akun (jurnal saldo awal dari COA) + mutasi sebelum rentang. Baris diurutkan
 * tanggal lalu nomor jurnal. Saldo berjalan MENGIKUTI SALDO NORMAL akun (perbaikan template yang selalu
 * memakai saldo + Debet − Kredit): akun normal Kredit memakai saldo + Kredit − Debet, sehingga hutang,
 * modal, dan pendapatan tampil positif.
 */
class GeneralLedgerReport
{
    /**
     * @return array{account: Account, opening: string, rows: list<array<string, mixed>>, totalDebit: string, totalCredit: string, closing: string, carryForward: PriorYearCarryForward}
     */
    public function generate(Account $account, CarbonInterface $from, CarbonInterface $to): array
    {
        $target = Period::where('year', $to->year)->where('month', $to->month)->first();
        $start = $from->toDateString();
        $endExclusive = LedgerTotals::dayAfter($to);
        $debitNormal = $account->normal_balance === 'D';
        $signed = fn (string $debit, string $credit): string => $debitNormal ? bcsub($debit, $credit, 2) : bcsub($credit, $debit, 2);

        $openingRow = LedgerTotals::approvedLines($target)
            ->where('journal_lines.account_id', $account->id)
            ->where(fn ($w) => $w
                ->where('journals.transaction_date', '<', $start)
                ->orWhere(fn ($o) => $o->where('journals.type', 'opening')->where('journals.transaction_date', '<', $endExclusive)))
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
            ->first();
        // FIN-015: akun Laba Rugi mulai 1 Januari; sisa tahun lalu yang belum ditutup ke Laba Ditahan.
        $carryForward = PriorYearCarryForward::for($target, $from);
        $openingDebitMinusCredit = bcadd(bcsub(LedgerTotals::money($openingRow?->debit), LedgerTotals::money($openingRow?->credit), 2), $carryForward->adjustment($account), 2);
        $opening = $debitNormal ? $openingDebitMinusCredit : bcsub('0', $openingDebitMinusCredit, 2);

        $lines = LedgerTotals::approvedLines($target)
            ->leftJoin('cash_flow_codes', 'cash_flow_codes.id', '=', 'journal_lines.cash_flow_code_id')
            ->where('journal_lines.account_id', $account->id)
            ->where('journals.type', '!=', 'opening')
            ->where('journals.transaction_date', '>=', $start)->where('journals.transaction_date', '<', $endExclusive)
            ->orderBy('journals.transaction_date')
            ->orderBy('journals.id')
            ->orderBy('journal_lines.line_order')
            ->select('journal_lines.debit', 'journal_lines.credit', 'journal_lines.description as line_description',
                'journals.id as journal_id', 'journals.journal_no', 'journals.transaction_date', 'journals.description as journal_description',
                'cash_flow_codes.code as cash_flow_code')
            ->get();

        $running = $opening;
        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $rows = [];
        foreach ($lines as $line) {
            $debit = LedgerTotals::money($line->debit);
            $credit = LedgerTotals::money($line->credit);
            $running = bcadd($running, $signed($debit, $credit), 2);
            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);
            $date = PeriodFilter::parseDate((string) $line->transaction_date);

            $rows[] = [
                'journal_id' => (int) $line->journal_id,
                'date' => $date,
                'month' => $date->month, // angka bulan seperti template (=MONTH(tanggal))
                'description' => $line->line_description ?: $line->journal_description,
                'voucher' => $line->journal_no,
                'account_name' => $account->name,
                'cash_flow_code' => $line->cash_flow_code,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $running,
            ];
        }

        return [
            'account' => $account,
            'opening' => $opening,
            'rows' => $rows,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'closing' => $running,
            'carryForward' => $carryForward,
        ];
    }
}
