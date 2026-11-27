<?php

namespace App\Services\Reports;

/**
 * Laporan Perubahan Modal per akhir bulan (kumulatif s.d. bulan terpilih), susunan template Excel:
 * Modal Awal, Tambahan Modal disetor, Prive (kontra, dalam kurung), Laba Ditahan, Laba Periode Berjalan
 * → Modal Akhir. Angka diambil dari bagian ekuitas Neraca sehingga Modal Akhir selalu = Total Ekuitas.
 */
class EquityChangeReport
{
    public function __construct(private readonly BalanceSheetReport $balanceSheet) {}

    /**
     * @return array{filter: PeriodFilter, rows: list<array<string, mixed>>, closingEquity: string, currentEarnings: string}
     */
    public function generate(PeriodFilter $filter): array
    {
        $equity = $this->balanceSheet->generate($filter)['equity'];

        return [
            'filter' => $filter,
            'rows' => $equity['rows'],
            'closingEquity' => $equity['total'],
            'currentEarnings' => $equity['currentEarnings'],
        ];
    }
}
