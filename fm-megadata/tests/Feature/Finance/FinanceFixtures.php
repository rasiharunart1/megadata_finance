<?php

namespace Tests\Feature\Finance;

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Journal;
use App\Models\Period;

/**
 * Bahan bantu test finance: bagan akun contoh dan jurnal approved langsung lewat model
 * (tidak bergantung pada alur UI). Semua nominal berupa string desimal dan dijumlah dengan BCMath.
 * Data fiktif.
 */
final class FinanceFixtures
{
    private static int $sequence = 0;

    /**
     * @return array<string, Account>
     */
    public static function chart(): array
    {
        $rows = [
            'cash' => ['1-10100', 'Kas', 'aset_lancar', 'D', ['is_cash' => true]],
            'bank' => ['1-10200', 'Bank', 'aset_lancar', 'D', ['is_cash' => true]],
            'receivable' => ['1-10300', 'Piutang Usaha', 'aset_lancar', 'D', []],
            'ppnIn' => ['1-10500', 'PPN Masukan', 'aset_lancar', 'D', ['tax_role' => 'ppn_in']],
            'equipment' => ['1-20001', 'Peralatan', 'aset_tidak_lancar', 'D', []],
            'accum' => ['1-20002', 'Akumulasi Penyusutan Peralatan', 'aset_tidak_lancar', 'K', ['is_contra' => true]],
            'payable' => ['2-20100', 'Hutang Usaha', 'hutang', 'K', []],
            'bhpPayable' => ['2-20400', 'Hutang BHP USO', 'hutang', 'K', ['tax_role' => 'bhp_payable']],
            'ppnOut' => ['2-20500', 'PPN Keluaran', 'hutang', 'K', ['tax_role' => 'ppn_out']],
            'capital' => ['3-30000', 'Modal Pemilik', 'ekuitas', 'K', []],
            'retained' => ['3-30100', 'Laba Ditahan', 'ekuitas', 'K', ['is_retained_earnings' => true]],
            'revenue' => ['4-40100', 'Pendapatan Jasa', 'pendapatan', 'K', []],
            'cogs' => ['5-50100', 'Harga Pokok Penjualan', 'biaya_produksi', 'D', []],
            'opex' => ['6-60100', 'Beban Gaji', 'biaya_operasional', 'D', []],
            'depExpense' => ['6-60200', 'Beban Penyusutan', 'biaya_operasional', 'D', []],
            'otherIncome' => ['7-70100', 'Pendapatan Bunga', 'pendapatan_lain', 'K', []],
            'otherExpense' => ['8-80100', 'Beban Administrasi Bank', 'beban_lain', 'D', []],
            'bhpExpense' => ['9-90000', 'Beban BHP USO', 'biaya_operasional', 'D', ['tax_role' => 'bhp_expense']],
        ];

        $accounts = [];
        foreach ($rows as $key => [$code, $name, $category, $normal, $extra]) {
            $accounts[$key] = Account::create([
                'code' => $code, 'name' => $name, 'category' => $category,
                'normal_balance' => $normal, 'is_active' => true,
            ] + $extra);
        }

        return $accounts;
    }

    /**
     * Jurnal langsung lewat model. Setiap baris: [Account, debit, kredit] (string desimal).
     *
     * @param  list<array{0: Account, 1: string, 2: string}>  $lines
     */
    public static function post(
        Period $period,
        string $date,
        array $lines,
        string $status = 'approved',
        string $type = 'transaction',
        ?string $journalNo = null,
        ?int $userId = null,
    ): Journal {
        $debit = '0';
        $credit = '0';
        foreach ($lines as [, $d, $c]) {
            $debit = bcadd($debit, (string) $d, 2);
            $credit = bcadd($credit, (string) $c, 2);
        }

        $journal = Journal::create([
            'journal_no' => $journalNo ?? sprintf('J-FIN-%06d', ++self::$sequence),
            'period_id' => $period->id,
            'transaction_date' => $date,
            'type' => $type,
            'status' => $status,
            'description' => 'Fixture finance',
            'total_debit' => $debit,
            'total_credit' => $credit,
            'created_by' => $userId,
        ]);

        foreach ($lines as $i => [$account, $d, $c]) {
            $journal->lines()->create([
                'account_id' => $account->id,
                'debit' => $d,
                'credit' => $c,
                'line_order' => $i + 1,
            ]);
        }

        return $journal;
    }

    /**
     * Rupiah dari bilangan sen (integer) menjadi string desimal 2 digit.
     */
    public static function fromCents(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /**
     * Payload form/API jurnal.
     *
     * @param  list<array{0: Account, 1: string, 2: string}>  $lines
     * @return array<string, mixed>
     */
    public static function payload(array $lines, string $date = '2026-03-10', int $month = 3, string $type = 'transaction'): array
    {
        return [
            'transaction_date' => $date,
            'type' => $type,
            'description' => 'Uji finance',
            'year' => (int) substr($date, 0, 4),
            'month' => $month,
            'lines' => array_map(fn ($l) => ['account_id' => $l[0]->id, 'debit' => $l[1], 'credit' => $l[2],
                'cash_flow_code_id' => $l[0]->is_cash ? self::cashFlowCode()->id : null], $lines),
        ];
    }

    /** Kode Arus Kas contoh untuk baris akun Kas/Bank (wajib sejak penyelarasan template Excel). */
    public static function cashFlowCode(string $code = 'OPR-001', string $activity = 'operasi'): CashFlowCode
    {
        return CashFlowCode::firstOrCreate(['code' => $code], ['name' => 'Kode uji '.$code, 'activity' => $activity]);
    }
}
