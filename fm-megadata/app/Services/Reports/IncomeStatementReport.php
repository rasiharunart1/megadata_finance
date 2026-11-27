<?php

namespace App\Services\Reports;

use App\Models\Account;

/**
 * Laporan Laba Rugi (Bulanan / Tahunan) dengan susunan template Excel:
 * Pendapatan → Total Pendapatan; Beban Operasional → Total; Laba Operasional;
 * Biaya Lain → Total; Laba/Rugi Bersih. Grup HPP dan Pendapatan Lain (tidak ada di template)
 * hanya tampil bila perusahaan punya akunnya.
 *
 * Nilai per akun mengikuti sisi normal GRUPNYA: grup pendapatan = kredit − debit, grup beban = debit − kredit.
 * Akibatnya akun kontra (Retur/Potongan Pendapatan, saldo normal Debit) bernilai negatif dan MENGURANGI
 * total grup (bug template: retur ikut dijumlahkan sehingga pendapatan membengkak). Pendapatan tidak memakai
 * saldo awal; jurnal penutup dikecualikan. Laba/Rugi Bersih bulanan/tahunan = Laba Periode Berjalan
 * di Neraca untuk rentang yang sama.
 */
class IncomeStatementReport
{
    /** @var array<string, array{label: string, side: string}> */
    public const GROUPS = [
        'pendapatan' => ['label' => 'Pendapatan', 'side' => 'credit'],
        'biaya_produksi' => ['label' => 'Harga Pokok / Biaya Produksi', 'side' => 'debit'],
        'biaya_operasional' => ['label' => 'Beban Operasional', 'side' => 'debit'],
        'pendapatan_lain' => ['label' => 'Pendapatan Lain', 'side' => 'credit'],
        'beban_lain' => ['label' => 'Biaya Lain', 'side' => 'debit'],
    ];

    /**
     * @return array{
     *     filter: PeriodFilter,
     *     groups: array<string, array{label: string, rows: list<array{id: int, code: string, name: string, amount: string, contra: bool}>, total: string, visible: bool}>,
     *     revenue: string, cogs: string, opex: string, operatingProfit: string, otherIncome: string, otherExpense: string, netProfit: string
     * }
     */
    public function generate(PeriodFilter $filter): array
    {
        $totals = LedgerTotals::perAccount($filter->targetPeriod(), $filter->to(), $filter->from(), excludeClosing: true);
        $accounts = Account::whereIn('category', array_keys(self::GROUPS))->orderBy('code')->get();

        $groups = [];
        foreach (self::GROUPS as $category => $meta) {
            $rows = [];
            foreach ($accounts->where('category', $category) as $account) {
                $sums = $totals[$account->id] ?? ['debit' => '0.00', 'credit' => '0.00'];
                $amount = $meta['side'] === 'credit'
                    ? bcsub($sums['credit'], $sums['debit'], 2)
                    : bcsub($sums['debit'], $sums['credit'], 2);

                // Akun nonaktif tanpa mutasi tidak ditampilkan; akun aktif tampil walau nol (seperti template).
                if (! $account->is_active && bccomp($amount, '0', 2) === 0) {
                    continue;
                }

                $rows[] = [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'amount' => $amount,
                    'contra' => (bool) $account->is_contra,
                    'report_note' => $account->report_note,
                ];
            }

            $total = LedgerTotals::sum(array_column($rows, 'amount'));
            $groups[$category] = [
                'label' => $meta['label'],
                'rows' => $rows,
                'total' => $total,
                // Template hanya punya Pendapatan, Beban Operasional, Biaya Lain.
                'visible' => in_array($category, ['pendapatan', 'biaya_operasional', 'beban_lain'], true) || $rows !== [],
            ];
        }

        $revenue = $groups['pendapatan']['total'];
        $cogs = $groups['biaya_produksi']['total'];
        $opex = $groups['biaya_operasional']['total'];
        $otherIncome = $groups['pendapatan_lain']['total'];
        $otherExpense = $groups['beban_lain']['total'];
        $operatingProfit = bcsub(bcsub($revenue, $cogs, 2), $opex, 2);
        $netProfit = bcsub(bcadd($operatingProfit, $otherIncome, 2), $otherExpense, 2);

        return [
            'filter' => $filter,
            'groups' => $groups,
            'revenue' => $revenue,
            'cogs' => $cogs,
            'opex' => $opex,
            'operatingProfit' => $operatingProfit,
            'otherIncome' => $otherIncome,
            'otherExpense' => $otherExpense,
            'netProfit' => $netProfit,
        ];
    }
}
