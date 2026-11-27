<?php

namespace App\Services\Reports;

use App\Models\Account;

/**
 * Neraca per akhir bulan (kumulatif), susunan template Excel:
 * Aktiva Lancar (111–113) → Aktiva Tetap (12x) → Total Aktiva; Hutang (2xx) → Total Hutang;
 * Ekuitas (300001–300005) → Total Ekuitas; Total Hutang + Ekuitas; status BALANCE / CEK ULANG + selisih.
 *
 * Saldo setiap akun = saldo awal (jurnal saldo awal dari COA) + mutasi kumulatif s.d. tanggal posisi,
 * mengikuti sisi normal grupnya (aset: debit − kredit; hutang & ekuitas: kredit − debit). Akun kontra
 * (Prive, Akumulasi Penyusutan) otomatis bernilai negatif sehingga mengurangi grupnya.
 *
 * Ekuitas dari laba:
 * - Laba Periode Berjalan = saldo akun itu sendiri (saldo awal) + laba bersih 1 Januari s.d. tanggal posisi
 *   tanpa jurnal penutup. Nilainya sama dengan Laba/Rugi Bersih Tahunan (YTD).
 * - Laba Ditahan = saldo akunnya + laba tahun-tahun lalu yang belum ditutup (dan dikoreksi jurnal penutup
 *   tahun berjalan, mis. tutup buku bulanan lama), sehingga total ekuitas selalu = saldo semua akun ekuitas
 *   + seluruh saldo akun pendapatan/beban, dan Neraca tetap seimbang.
 */
class BalanceSheetReport
{
    public const ASSET_GROUPS = [
        'aset_lancar' => 'Aktiva Lancar',
        'aset_tidak_lancar' => 'Aktiva Tetap',
    ];

    /**
     * @return array{
     *     filter: PeriodFilter,
     *     assetGroups: array<string, array{label: string, rows: list<array<string, mixed>>, total: string}>,
     *     liabilities: array{label: string, rows: list<array<string, mixed>>, total: string},
     *     equity: array{label: string, rows: list<array<string, mixed>>, total: string},
     *     totalAssets: string, totalLiabilities: string, totalEquity: string, totalLiabilitiesEquity: string,
     *     difference: string, balanced: bool, cashTotal: string, currentEarnings: string, abnormalCount: int
     * }
     */
    public function generate(PeriodFilter $filter): array
    {
        $target = $filter->targetPeriod();
        $asOf = $filter->asOf();
        $totals = LedgerTotals::perAccount($target, $asOf);
        $accounts = Account::whereIn('category', Account::BALANCE_CATEGORIES)->orderBy('code')->get();

        $abnormal = 0;
        $row = function (Account $account, string $side) use ($totals, &$abnormal): ?array {
            $sums = $totals[$account->id] ?? ['debit' => '0.00', 'credit' => '0.00'];
            $amount = $side === 'debit' ? bcsub($sums['debit'], $sums['credit'], 2) : bcsub($sums['credit'], $sums['debit'], 2);
            if (! $account->is_active && bccomp($amount, '0', 2) === 0) {
                return null;
            }
            // Saldo tidak wajar (mis. Kas minus, Hutang bersaldo debit), toleransi Rp 1.
            $isAbnormal = $account->hasAbnormalBalance((float) bcsub($sums['debit'], $sums['credit'], 2));
            if ($isAbnormal) {
                $abnormal++;
            }

            return [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'amount' => $amount,
                'contra' => (bool) $account->is_contra,
                'is_cash' => (bool) $account->is_cash,
                'report_note' => $account->report_note,
                'abnormal' => $isAbnormal,
            ];
        };

        $assetGroups = [];
        foreach (self::ASSET_GROUPS as $category => $label) {
            $rows = $accounts->where('category', $category)->map(fn (Account $a) => $row($a, 'debit'))->filter()->values()->all();
            $assetGroups[$category] = ['label' => $label, 'rows' => $rows, 'total' => LedgerTotals::sum(array_column($rows, 'amount'))];
        }

        $liabilityRows = $accounts->where('category', 'hutang')->map(fn (Account $a) => $row($a, 'credit'))->filter()->values()->all();
        $liabilities = ['label' => 'Hutang', 'rows' => $liabilityRows, 'total' => LedgerTotals::sum(array_column($liabilityRows, 'amount'))];

        $equity = $this->equitySection($filter, $accounts->where('category', 'ekuitas'), $row);

        $totalAssets = LedgerTotals::sum(array_column($assetGroups, 'total'));
        $totalLiabilitiesEquity = bcadd($liabilities['total'], $equity['total'], 2);
        $difference = bcsub($totalAssets, $totalLiabilitiesEquity, 2);
        $cashTotal = '0.00';
        foreach ($assetGroups as $group) {
            foreach ($group['rows'] as $r) {
                if ($r['is_cash']) {
                    $cashTotal = bcadd($cashTotal, $r['amount'], 2);
                }
            }
        }

        return [
            'filter' => $filter,
            'assetGroups' => $assetGroups,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $liabilities['total'],
            'totalEquity' => $equity['total'],
            'totalLiabilitiesEquity' => $totalLiabilitiesEquity,
            'difference' => $difference,
            'balanced' => bccomp($difference, '0', 2) === 0,
            'cashTotal' => $cashTotal,
            'currentEarnings' => $equity['currentEarnings'],
            'abnormalCount' => $abnormal,
        ];
    }

    /**
     * Bagian ekuitas (dipakai juga oleh Laporan Perubahan Modal agar Modal Akhir = Total Ekuitas).
     *
     * @param  iterable<Account>  $equityAccounts
     * @return array{label: string, rows: list<array<string, mixed>>, total: string, currentEarnings: string}
     */
    public function equitySection(PeriodFilter $filter, iterable $equityAccounts, callable $row): array
    {
        $target = $filter->targetPeriod();
        $asOf = $filter->asOf();

        // Seluruh saldo akun nominal s.d. tanggal posisi (termasuk jurnal penutup) vs laba tahun berjalan.
        $allNominal = LedgerTotals::creditMinusDebit($target, Account::NOMINAL_CATEGORIES, $asOf);
        $currentEarnings = LedgerTotals::creditMinusDebit($target, Account::NOMINAL_CATEGORIES, $asOf, $filter->yearStart(), excludeClosing: true);
        $retainedAdjustment = bcsub($allNominal, $currentEarnings, 2);

        $rows = [];
        $hasRetained = false;
        $hasCurrent = false;
        foreach ($equityAccounts as $account) {
            $r = $row($account, 'credit');
            if ($account->is_current_earnings) {
                $r ??= ['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'amount' => '0.00', 'contra' => false, 'is_cash' => false, 'report_note' => null];
                $r['amount'] = bcadd($r['amount'], $currentEarnings, 2);
                $r['computed'] = true;
                $hasCurrent = true;
            } elseif ($account->is_retained_earnings) {
                $r ??= ['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'amount' => '0.00', 'contra' => false, 'is_cash' => false, 'report_note' => null];
                $r['amount'] = bcadd($r['amount'], $retainedAdjustment, 2);
                $hasRetained = true;
            }
            if ($r !== null) {
                $rows[] = $r;
            }
        }

        // COA lama tanpa akun penanda: baris virtual agar Neraca tetap lengkap dan seimbang.
        if (! $hasRetained && bccomp($retainedAdjustment, '0', 2) !== 0) {
            $rows[] = ['id' => null, 'code' => '', 'name' => 'Laba Ditahan', 'amount' => $retainedAdjustment, 'contra' => false, 'is_cash' => false, 'report_note' => null, 'computed' => true];
        }
        if (! $hasCurrent) {
            $rows[] = ['id' => null, 'code' => '', 'name' => 'Laba Periode Berjalan', 'amount' => $currentEarnings, 'contra' => false, 'is_cash' => false, 'report_note' => null, 'computed' => true];
        }

        return [
            'label' => 'Ekuitas',
            'rows' => $rows,
            'total' => LedgerTotals::sum(array_column($rows, 'amount')),
            'currentEarnings' => $currentEarnings,
        ];
    }
}
