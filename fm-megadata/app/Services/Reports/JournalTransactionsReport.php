<?php

namespace App\Services\Reports;

use App\Models\Account;

/**
 * Laporan "Jurnal Transaksi" (template Excel, sheet Jurnal Transaksi): satu baris per baris jurnal
 * dengan kolom Tanggal, Bulan, Keterangan, No. Voucher, Tipe Akun, No. Akun, Nama Akun, Debet, Kredit,
 * Kode Arus Kas, plus indikator global BALANCE / CEK ULANG (Σ Debet = Σ Kredit).
 *
 * Hanya jurnal approved (yang masuk laporan). Bulan ditulis sebagai angka seperti template (=MONTH(A2)).
 */
class JournalTransactionsReport
{
    /**
     * @return array{filter: PeriodFilter, rows: list<array<string, mixed>>, totalDebit: string, totalCredit: string, balanced: bool, difference: string}
     */
    public function generate(PeriodFilter $filter): array
    {
        $lines = LedgerTotals::approvedLines($filter->targetPeriod())
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->leftJoin('cash_flow_codes', 'cash_flow_codes.id', '=', 'journal_lines.cash_flow_code_id')
            ->where('journals.transaction_date', '>=', $filter->from()->toDateString())
            ->where('journals.transaction_date', '<', LedgerTotals::dayAfter($filter->to()))
            ->orderBy('journals.transaction_date')
            ->orderBy('journals.id')
            ->orderBy('journal_lines.line_order')
            ->select(
                'journal_lines.debit', 'journal_lines.credit', 'journal_lines.description as line_description',
                'journals.id as journal_id', 'journals.type as journal_type', 'journals.journal_no', 'journals.transaction_date', 'journals.description as journal_description',
                'accounts.id as account_id', 'accounts.code as account_code', 'accounts.name as account_name',
                'accounts.category', 'accounts.is_cash', 'accounts.is_retained_earnings', 'accounts.is_current_earnings',
                'cash_flow_codes.code as cash_flow_code',
            )
            ->get();

        $rows = [];
        $totalDebit = '0.00';
        $totalCredit = '0.00';
        foreach ($lines as $line) {
            $date = PeriodFilter::parseDate((string) $line->transaction_date);
            $debit = LedgerTotals::money($line->debit);
            $credit = LedgerTotals::money($line->credit);
            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);

            $rows[] = [
                'journal_id' => (int) $line->journal_id,
                'date' => $date,
                'month' => $date->month,
                'description' => $line->line_description ?: $line->journal_description,
                'voucher' => $line->journal_no,
                'account_type' => $this->typeLabel($line),
                'account_code' => $line->account_code,
                'account_name' => $line->account_name,
                'debit' => $debit,
                'credit' => $credit,
                'cash_flow_code' => $line->cash_flow_code,
                // Seperti hint template "Isi Kode Arus Kas"; jurnal saldo awal/penutup memang tanpa kode.
                'needs_code' => (bool) $line->is_cash && ! $line->cash_flow_code && ! in_array($line->journal_type, ['opening', 'closing'], true),
            ];
        }

        $difference = bcsub($totalDebit, $totalCredit, 2);

        return [
            'filter' => $filter,
            'rows' => $rows,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'balanced' => bccomp($difference, '0', 2) === 0,
            'difference' => $difference,
        ];
    }

    /** Label Tipe Akun yang sama dengan Account::typeLabel(), dari kolom hasil join (tanpa query tambahan). */
    private function typeLabel(object $line): string
    {
        $account = new Account;
        $account->forceFill([
            'name' => $line->account_name,
            'category' => $line->category,
            'is_cash' => (bool) $line->is_cash,
            'is_retained_earnings' => (bool) $line->is_retained_earnings,
            'is_current_earnings' => (bool) $line->is_current_earnings,
        ]);

        return $account->typeLabel();
    }
}
