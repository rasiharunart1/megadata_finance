<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan arus kas metode langsung dari jurnal approved.
 *
 * Setiap jurnal yang menyentuh akun kas/bank dipecah per baris lawan (akun non-kas):
 * kontribusi baris lawan = kredit - debit (positif = kas masuk). Jumlah kontribusi
 * sama persis dengan mutasi kas jurnal karena jurnal selalu balance. Baris lawan
 * dikelompokkan ke aktivitas Operasi (pendapatan, biaya, aset lancar, hutang),
 * Investasi (aset tidak lancar), atau Pendanaan (ekuitas). Kolom accounts.cash_flow_activity
 * (bila diisi) menimpa pemetaan kategori, mis. pinjaman jangka panjang -> Pendanaan.
 * Jurnal saldo awal (type=opening) dihitung sebagai saldo kas awal, bukan arus.
 */
class CashFlowService
{
    public const ACTIVITY_LABEL = [
        'operasi' => 'Aktivitas Operasi',
        'investasi' => 'Aktivitas Investasi',
        'pendanaan' => 'Aktivitas Pendanaan',
    ];

    public static function activityFor(string $category, ?string $override = null): string
    {
        if ($override !== null && isset(self::ACTIVITY_LABEL[$override])) {
            return $override;
        }

        return match (true) {
            $category === 'aset_tidak_lancar' => 'investasi',
            $category === 'ekuitas' => 'pendanaan',
            default => 'operasi',
        };
    }

    /**
     * @return array{
     *     year:int, month:int, opening:float, closing:float, receipts:float, payments:float, net:float,
     *     activities: array<string, array{label:string, receipts:float, payments:float, net:float, lines: array<int, array<string, mixed>>}>,
     *     cash_accounts: Collection
     * }
     */
    public function forMonth(int $year, int $month): array
    {
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = Carbon::parse($from)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $year)->where('month', $month)->first();

        $cashAccounts = Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get();
        $cashIds = $cashAccounts->pluck('id')->all();

        $opening = $this->cashBalance($cashIds, $period, fn ($q) => $q
            ->where(fn ($w) => $w->where('journals.transaction_date', '<', $from)
                ->orWhere(fn ($o) => $o->where('journals.type', 'opening')->where('journals.transaction_date', '<', $to))));

        $activities = [];
        foreach (self::ACTIVITY_LABEL as $key => $label) {
            $activities[$key] = ['label' => $label, 'receipts' => 0.0, 'payments' => 0.0, 'net' => 0.0, 'lines' => []];
        }

        if ($cashIds !== []) {
            $cashJournalIds = JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->whereIn('journal_lines.account_id', $cashIds)
                ->where('journals.status', 'approved')
                ->where('journals.type', '!=', 'opening')
                ->where('journals.transaction_date', '>=', $from)
                ->where('journals.transaction_date', '<', $to)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))
                ->select('journals.id');

            $counterLines = JournalLine::query()
                ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                ->whereIn('journal_lines.journal_id', $cashJournalIds)
                ->whereNotIn('journal_lines.account_id', $cashIds)
                ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.category', 'accounts.cash_flow_activity')
                ->selectRaw('accounts.id, accounts.code, accounts.name, accounts.category, accounts.cash_flow_activity, SUM(journal_lines.credit - journal_lines.debit) as flow')
                ->orderBy('accounts.code')
                ->get();

            foreach ($counterLines as $line) {
                $flow = (float) $line->flow;
                if (abs($flow) < 0.005) {
                    continue;
                }

                $key = self::activityFor($line->category, $line->cash_flow_activity);
                $activities[$key]['lines'][] = [
                    'account_id' => $line->id,
                    'code' => $line->code,
                    'name' => $line->name,
                    'flow' => $flow,
                ];
                $activities[$key][$flow > 0 ? 'receipts' : 'payments'] += abs($flow);
                $activities[$key]['net'] += $flow;
            }
        }

        $receipts = array_sum(array_column($activities, 'receipts'));
        $payments = array_sum(array_column($activities, 'payments'));
        $net = $receipts - $payments;

        return [
            'year' => $year,
            'month' => $month,
            'opening' => $opening,
            'closing' => $opening + $net,
            'receipts' => $receipts,
            'payments' => $payments,
            'net' => $net,
            'activities' => $activities,
            'cash_accounts' => $cashAccounts,
        ];
    }

    /**
     * Proyeksi kas bulan-bulan berikutnya dengan rata-rata bergerak 3 bulan
     * (penerimaan dan pengeluaran dari 3 bulan terakhir termasuk bulan terpilih).
     *
     * @return array{history: array<int, array<string, mixed>>, forecast: array<int, array<string, mixed>>, average_receipts: float, average_payments: float, safety_threshold: float}
     */
    public function forecast(int $year, int $month, int $horizon = 3): array
    {
        $history = [];
        $cursor = Carbon::create($year, $month, 1)->subMonths(2);
        for ($i = 0; $i < 3; $i++) {
            $report = $this->forMonth($cursor->year, $cursor->month);
            $history[] = [
                'year' => $cursor->year,
                'month' => $cursor->month,
                'receipts' => $report['receipts'],
                'payments' => $report['payments'],
                'net' => $report['net'],
                'closing' => $report['closing'],
            ];
            $cursor->addMonth();
        }

        $averageReceipts = array_sum(array_column($history, 'receipts')) / 3;
        $averagePayments = array_sum(array_column($history, 'payments')) / 3;

        $balance = end($history)['closing'];
        $forecast = [];
        $cursor = Carbon::create($year, $month, 1);
        for ($i = 0; $i < $horizon; $i++) {
            $cursor->addMonth();
            $opening = $balance;
            $balance += $averageReceipts - $averagePayments;
            $forecast[] = [
                'year' => $cursor->year,
                'month' => $cursor->month,
                'opening' => $opening,
                'receipts' => $averageReceipts,
                'payments' => $averagePayments,
                'net' => $averageReceipts - $averagePayments,
                'closing' => $balance,
            ];
        }

        return [
            'history' => $history,
            'forecast' => $forecast,
            'average_receipts' => $averageReceipts,
            'average_payments' => $averagePayments,
            // Ambang aman: kas minimal setara 2 bulan pengeluaran rata-rata
            'safety_threshold' => $averagePayments * 2,
        ];
    }

    /**
     * @param  array<int, int>  $cashIds
     */
    private function cashBalance(array $cashIds, ?Period $period, callable $constraint): float
    {
        if ($cashIds === []) {
            return 0.0;
        }

        $query = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->whereIn('journal_lines.account_id', $cashIds)
            ->where('journals.status', 'approved');
        Journal::applyBookBoundary($query, $period);
        $constraint($query);

        return (float) ($query->selectRaw('COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) as balance')->value('balance') ?? 0);
    }
}
