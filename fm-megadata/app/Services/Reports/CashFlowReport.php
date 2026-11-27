<?php

namespace App\Services\Reports;

use App\Models\Account;
use App\Models\CashFlowCode;
use App\Models\Period;
use Illuminate\Support\Collection;

/**
 * Laporan Arus Kas metode langsung lewat Kode Arus Kas (template Excel), Bulanan / Tahunan.
 *
 * - Setiap kode: Σ debit − Σ kredit baris jurnal ber-kode itu dalam periode. Kode hanya menempel di
 *   baris Kas/Bank, jadi positif = kas masuk, negatif = kas keluar.
 * - Kelompok Operasi / Investasi / Pendanaan dari kolom `activity` kode (bukan awalan string).
 *   Kode `internal` (mutasi antar Kas/Bank) idealnya nol; bila tidak nol ditampilkan terpisah.
 * - Saldo Kas & Bank Awal = saldo akun Kas/Bank sebelum periode (termasuk jurnal saldo awal).
 * - Saldo Kas & Bank Akhir = Saldo Awal + Total Kenaikan/Penurunan.
 * - Rekonsiliasi: Saldo Akhir harus = saldo Kas/Bank di Neraca pada tanggal yang sama. Selisih berasal dari
 *   baris Kas/Bank tanpa kode (mis. data lama), yang didaftar agar bisa diperbaiki.
 */
class CashFlowReport
{
    public const ACTIVITIES = [
        'operasi' => 'Arus Kas dari aktivitas Operasi',
        'investasi' => 'Arus Kas dari aktivitas Investasi',
        'pendanaan' => 'Arus Kas dari aktivitas Pendanaan',
    ];

    /**
     * @return array{
     *     filter: PeriodFilter,
     *     sections: array<string, array{label: string, rows: list<array{id: int, code: string, name: string, amount: string}>, total: string}>,
     *     internal: array{rows: list<array{id: int, code: string, name: string, amount: string}>, total: string},
     *     netChange: string, openingCash: string, closingCash: string, ledgerCash: string,
     *     reconciled: bool, reconciliationDifference: string, uncodedLines: Collection
     * }
     */
    public function generate(PeriodFilter $filter): array
    {
        $target = $filter->targetPeriod();
        $from = $filter->from()->toDateString();
        $to = $filter->to()->toDateString();
        $toExclusive = LedgerTotals::dayAfter($filter->to());
        $cashIds = Account::where('is_cash', true)->pluck('id')->all();

        $byCode = LedgerTotals::approvedLines($target)
            ->whereNotNull('journal_lines.cash_flow_code_id')
            ->where('journals.transaction_date', '>=', $from)->where('journals.transaction_date', '<', $toExclusive)
            ->groupBy('journal_lines.cash_flow_code_id')
            ->selectRaw('journal_lines.cash_flow_code_id as code_id, COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->code_id => bcsub(LedgerTotals::money($r->debit), LedgerTotals::money($r->credit), 2)]);

        $codes = CashFlowCode::ordered()->get();
        $sections = [];
        foreach (self::ACTIVITIES as $activity => $label) {
            $rows = $codes->where('activity', $activity)
                ->filter(fn (CashFlowCode $c) => $c->is_active || $byCode->has($c->id))
                ->map(fn (CashFlowCode $c) => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'amount' => $byCode[$c->id] ?? '0.00'])
                ->values()->all();
            $sections[$activity] = ['label' => $label, 'rows' => $rows, 'total' => LedgerTotals::sum(array_column($rows, 'amount'))];
        }

        $internalRows = $codes->where('activity', 'internal')
            ->filter(fn (CashFlowCode $c) => $byCode->has($c->id))
            ->map(fn (CashFlowCode $c) => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'amount' => $byCode[$c->id]])
            ->values()->all();
        $internal = ['rows' => $internalRows, 'total' => LedgerTotals::sum(array_column($internalRows, 'amount'))];

        $netChange = LedgerTotals::sum([...array_column($sections, 'total'), $internal['total']]);

        // Saldo awal: semua baris kas sebelum periode + jurnal saldo awal yang jatuh di dalam periode.
        $openingCash = $this->cashSum($target, $cashIds, fn ($q) => $q->where(fn ($w) => $w
            ->where('journals.transaction_date', '<', $from)
            ->orWhere(fn ($o) => $o->where('journals.type', 'opening')->where('journals.transaction_date', '<', $toExclusive))));
        $closingCash = bcadd($openingCash, $netChange, 2);
        $ledgerCash = $this->cashSum($target, $cashIds, fn ($q) => $q->where('journals.transaction_date', '<', $toExclusive));
        $difference = bcsub($ledgerCash, $closingCash, 2);

        $uncodedLines = $cashIds === [] ? collect() : LedgerTotals::approvedLines($target)
            ->with(['account:id,code,name', 'journal:id,journal_no,transaction_date,description'])
            ->whereIn('journal_lines.account_id', $cashIds)
            ->whereNull('journal_lines.cash_flow_code_id')
            ->where('journals.type', '!=', 'opening')
            ->where('journals.transaction_date', '>=', $from)->where('journals.transaction_date', '<', $toExclusive)
            ->orderBy('journals.transaction_date')
            ->select('journal_lines.*')
            ->limit(200)
            ->get();

        return [
            'filter' => $filter,
            'sections' => $sections,
            'internal' => $internal,
            'netChange' => $netChange,
            'openingCash' => $openingCash,
            'closingCash' => $closingCash,
            'ledgerCash' => $ledgerCash,
            'reconciled' => bccomp($difference, '0', 2) === 0,
            'reconciliationDifference' => $difference,
            'uncodedLines' => $uncodedLines,
        ];
    }

    /** @param  list<int>  $cashIds */
    private function cashSum(?Period $target, array $cashIds, callable $constraint): string
    {
        if ($cashIds === []) {
            return '0.00';
        }

        $query = LedgerTotals::approvedLines($target)->whereIn('journal_lines.account_id', $cashIds);
        $constraint($query);
        $row = $query->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as debit, COALESCE(SUM(journal_lines.credit), 0) as credit')->first();

        return bcsub(LedgerTotals::money($row?->debit), LedgerTotals::money($row?->credit), 2);
    }
}
