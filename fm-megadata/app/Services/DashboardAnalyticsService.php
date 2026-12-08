<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\Period;
use App\Services\Reports\BalanceSheetReport;
use App\Services\Reports\PeriodFilter;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Collection;

/**
 * Angka analitik dashboard: KPI dengan perbandingan bulan lalu, tren 12 periode (laba rugi & kas),
 * komposisi pendapatan/beban, rasio keuangan, aktivitas pembukuan, dan kalimat insight.
 *
 * Semua angka diambil dari service laporan resmi (Laba Rugi, Arus Kas, Neraca) agar dashboard
 * selalu sama dengan laporan. Uang dihitung dengan BCMath (string); float hanya di tepi keluaran
 * untuk chart (tampilan saja, aturan emas #8).
 */
class DashboardAnalyticsService
{
    public const TREND_LENGTH = 12;

    private const MONTHS_SHORT = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

    private const MONTHS = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

    public function __construct(
        private IncomeStatementService $incomeStatement,
        private CashFlowService $cashFlow,
        private BalanceSheetReport $balanceSheet,
        private PlanLimitService $planLimits,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Period $current): array
    {
        $previous = $this->previousPeriod($current);
        $trend = $this->trendSeries($current);
        $now = end($trend) ?: $this->emptyPoint($current);
        $before = $previous ? ($this->findPoint($trend, $previous) ?? $this->pointFor($previous)) : null;

        $ytd = $this->ytd($current);
        $balance = $this->balanceSheet->generate(PeriodFilter::monthly((int) $current->year, (int) $current->month));
        $cashMonth = $this->cashFlow->forMonth((int) $current->year, (int) $current->month);
        $expenses = $this->composition($this->incomeStatement->breakdownByAccount($current->id, 'expense'));
        $incomes = $this->composition($this->incomeStatement->breakdownByAccount($current->id, 'income'));
        $runway = $this->runwayMonths($trend, $now['cashClosing']);

        $ratios = $this->ratios($now, $balance, $runway);

        return [
            'previousLabel' => $previous ? $this->longLabel($previous) : null,
            'tiles' => [
                'revenue' => $this->tile($now['revenue'], $before['revenue'] ?? null, array_column($trend, 'revenue')),
                'expense' => $this->tile($now['expense'], $before['expense'] ?? null, array_column($trend, 'expense')),
                'profit' => $this->tile($now['profit'], $before['profit'] ?? null, array_column($trend, 'profit')) + [
                    'margin' => $this->percent($now['profit'], $now['revenue']),
                ],
                'cash' => $this->tile($now['cashClosing'], Money::normalize($cashMonth['opening']), array_column($trend, 'cashClosing')) + [
                    'net' => Money::toFloat($now['cashNet']),
                ],
            ],
            'ytd' => [
                'revenue' => Money::toFloat($ytd['revenue']),
                'expense' => Money::toFloat($ytd['expense']),
                'profit' => Money::toFloat($ytd['profit']),
                'margin' => $this->percent($ytd['profit'], $ytd['revenue']),
            ],
            'trend' => array_map(fn (array $p) => [
                'label' => $p['label'],
                'revenue' => Money::toFloat($p['revenue']),
                'expense' => Money::toFloat($p['expense']),
                'profit' => Money::toFloat($p['profit']),
                'margin' => $this->percent($p['profit'], $p['revenue']),
                'cashClosing' => Money::toFloat($p['cashClosing']),
                'cashIn' => Money::toFloat($p['cashIn']),
                'cashOut' => Money::toFloat($p['cashOut']),
                'cashNet' => Money::toFloat($p['cashNet']),
            ], $trend),
            'cashActivities' => array_values(array_map(fn (array $a) => [
                'label' => $a['label'],
                'net' => (float) $a['net'],
            ], $cashMonth['activities'])),
            'expenseMix' => $expenses,
            'incomeMix' => $incomes,
            'ratios' => $ratios,
            'structure' => $this->structure($balance),
            'bookkeeping' => $this->bookkeeping($current),
            'insights' => $this->insights($now, $before, $previous, $expenses, $runway, $ytd),
        ];
    }

    /**
     * Titik tren untuk periode yang punya jurnal s.d. periode terpilih (maks. 12), periode terpilih selalu ikut.
     *
     * @return list<array<string, mixed>>
     */
    private function trendSeries(Period $current): array
    {
        $periods = Period::query()
            ->whereHas('journals')
            ->where(fn ($q) => $q->where('year', '<', $current->year)
                ->orWhere(fn ($w) => $w->where('year', $current->year)->where('month', '<=', $current->month)))
            ->orderByDesc('year')->orderByDesc('month')
            ->limit(self::TREND_LENGTH)
            ->get()
            ->reverse()
            ->values();

        if (! $periods->contains('id', $current->id)) {
            $periods->push($current);
            $periods = $periods->slice(-self::TREND_LENGTH)->values();
        }

        $totals = $this->incomeStatement->totalsByPeriod($periods->pluck('id')->all());

        return $periods->map(fn (Period $p) => $this->pointFor($p, $totals[$p->id] ?? null))->all();
    }

    /**
     * @param  array{revenue: float, expense: float}|null  $totals
     * @return array<string, mixed>
     */
    private function pointFor(Period $period, ?array $totals = null): array
    {
        $totals ??= $this->incomeStatement->totalsByPeriod([$period->id])[$period->id] ?? null;
        $revenue = Money::normalize($totals['revenue'] ?? 0);
        $expense = Money::normalize($totals['expense'] ?? 0);
        $cash = $this->cashFlow->forMonth((int) $period->year, (int) $period->month);

        return [
            'periodId' => $period->id,
            'label' => (self::MONTHS_SHORT[(int) $period->month] ?? $period->month).' '.$period->year,
            'revenue' => $revenue,
            'expense' => $expense,
            'profit' => Money::sub($revenue, $expense),
            'cashClosing' => Money::normalize($cash['closing']),
            'cashIn' => Money::normalize($cash['receipts']),
            'cashOut' => Money::normalize($cash['payments']),
            'cashNet' => Money::normalize($cash['net']),
        ];
    }

    /** @return array<string, mixed> */
    private function emptyPoint(Period $period): array
    {
        return $this->pointFor($period, ['revenue' => 0, 'expense' => 0]);
    }

    /**
     * @param  list<array<string, mixed>>  $trend
     * @return array<string, mixed>|null
     */
    private function findPoint(array $trend, Period $period): ?array
    {
        foreach ($trend as $point) {
            if ($point['periodId'] === $period->id) {
                return $point;
            }
        }

        return null;
    }

    private function previousPeriod(Period $current): ?Period
    {
        $year = (int) $current->year;
        $month = (int) $current->month - 1;
        if ($month === 0) {
            $year--;
            $month = 12;
        }

        return Period::where('year', $year)->where('month', $month)->first();
    }

    /** @return array{revenue: string, expense: string, profit: string} */
    private function ytd(Period $current): array
    {
        $ids = Period::where('year', $current->year)->where('month', '<=', $current->month)->pluck('id')->all();
        $rows = $this->incomeStatement->totalsByPeriod($ids);
        $revenue = Money::add(...$rows->pluck('revenue')->all());
        $expense = Money::add(...$rows->pluck('expense')->all());

        return ['revenue' => $revenue, 'expense' => $expense, 'profit' => Money::sub($revenue, $expense)];
    }

    /**
     * Stat tile: nilai sekarang, nilai pembanding, perubahan %, dan sparkline.
     *
     * @param  list<string>  $spark
     * @return array{value: float, previous: float|null, deltaPct: float|null, spark: list<float>}
     */
    private function tile(string $value, ?string $previous, array $spark): array
    {
        $delta = null;
        if ($previous !== null && ! Money::isZero($previous)) {
            $delta = $this->percent(Money::sub($value, $previous), Money::abs($previous));
        }

        return [
            'value' => Money::toFloat($value),
            'previous' => $previous === null ? null : Money::toFloat($previous),
            'deltaPct' => $delta,
            'spark' => array_map(fn ($v) => Money::toFloat($v), $spark),
        ];
    }

    /**
     * Komposisi: 5 akun terbesar + "Lainnya", dengan pangsa % terhadap total.
     *
     * @param  Collection<int, array{code: string, name: string, total: string}>  $rows
     * @return array{total: float, items: list<array{code: string|null, name: string, total: float, share: float|null}>}
     */
    private function composition(Collection $rows, int $top = 5): array
    {
        $total = Money::add(...$rows->pluck('total')->all());
        $items = $rows->take($top)->map(fn (array $r) => [
            'code' => $r['code'],
            'name' => $r['name'],
            'total' => Money::toFloat($r['total']),
            'share' => $this->percent($r['total'], $total),
        ])->values()->all();

        if ($rows->count() > $top) {
            $rest = Money::add(...$rows->slice($top)->pluck('total')->all());
            $items[] = [
                'code' => null,
                'name' => 'Lainnya ('.($rows->count() - $top).' akun)',
                'total' => Money::toFloat($rest),
                'share' => $this->percent($rest, $total),
            ];
        }

        return ['total' => Money::toFloat($total), 'items' => $items];
    }

    /**
     * Berapa bulan saldo kas cukup menutup rata-rata kas keluar 3 bulan terakhir.
     *
     * @param  list<array<string, mixed>>  $trend
     */
    private function runwayMonths(array $trend, string $cashClosing): ?float
    {
        $recent = array_slice($trend, -3);
        if ($recent === []) {
            return null;
        }

        $averageOut = bcdiv(Money::add(...array_column($recent, 'cashOut')), (string) count($recent), 4);
        if (bccomp($averageOut, '0', 2) <= 0 || Money::cmp($cashClosing, '0') <= 0) {
            return null;
        }

        return round((float) bcdiv($cashClosing, $averageOut, 4), 1);
    }

    /**
     * Rasio kunci + status panduan umum (bukan standar baku; tiap usaha bisa berbeda).
     *
     * @param  array<string, mixed>  $now
     * @param  array<string, mixed>  $balance
     * @return list<array{key: string, label: string, value: float|null, display: string, status: string|null, fill: float, hint: string}>
     */
    private function ratios(array $now, array $balance, ?float $runway): array
    {
        $margin = $this->percent($now['profit'], $now['revenue']);
        $expenseRatio = $this->percent($now['expense'], $now['revenue']);
        $currentAssets = $balance['assetGroups']['aset_lancar']['total'] ?? '0.00';
        $currentRatio = $this->ratio($currentAssets, $balance['totalLiabilities']);
        $der = Money::cmp($balance['totalEquity'], '0') > 0 ? $this->ratio($balance['totalLiabilities'], $balance['totalEquity']) : null;

        return [
            [
                'key' => 'margin',
                'label' => 'Margin laba bersih',
                'value' => $margin,
                'display' => $margin === null ? '–' : $this->fmtPct($margin),
                'status' => $margin === null ? null : ($margin >= 10 ? 'good' : ($margin >= 0 ? 'warning' : 'critical')),
                'fill' => $margin === null ? 0 : max(0, min(1, $margin / 40)),
                'hint' => 'Laba ÷ pendapatan. Panduan umum: ≥ 10% sehat.',
            ],
            [
                'key' => 'expense_ratio',
                'label' => 'Rasio beban',
                'value' => $expenseRatio,
                'display' => $expenseRatio === null ? '–' : $this->fmtPct($expenseRatio),
                'status' => $expenseRatio === null ? null : ($expenseRatio <= 80 ? 'good' : ($expenseRatio <= 100 ? 'warning' : 'critical')),
                'fill' => $expenseRatio === null ? 0 : max(0, min(1, $expenseRatio / 120)),
                'hint' => 'Beban ÷ pendapatan. Di atas 100% berarti rugi.',
            ],
            [
                'key' => 'current_ratio',
                'label' => 'Rasio lancar',
                'value' => $currentRatio,
                'display' => $currentRatio === null ? '–' : number_format($currentRatio, 2, ',', '.').'×',
                'status' => $currentRatio === null ? null : ($currentRatio >= 1.5 ? 'good' : ($currentRatio >= 1 ? 'warning' : 'critical')),
                'fill' => $currentRatio === null ? 0 : max(0, min(1, $currentRatio / 3)),
                'hint' => 'Aset lancar ÷ hutang. ≥ 1,5× berarti hutang tertutup aset lancar.',
            ],
            [
                'key' => 'der',
                'label' => 'Hutang terhadap modal',
                'value' => $der,
                'display' => $der === null ? '–' : number_format($der, 2, ',', '.').'×',
                'status' => $der === null ? null : ($der <= 1 ? 'good' : ($der <= 2 ? 'warning' : 'critical')),
                'fill' => $der === null ? 0 : max(0, min(1, $der / 3)),
                'hint' => 'Hutang ÷ ekuitas (DER). ≤ 1× berarti modal sendiri lebih besar.',
            ],
            [
                'key' => 'runway',
                'label' => 'Ketahanan kas',
                'value' => $runway,
                'display' => $runway === null ? '–' : number_format($runway, 1, ',', '.').' bln',
                'status' => $runway === null ? null : ($runway >= 6 ? 'good' : ($runway >= 3 ? 'warning' : 'critical')),
                'fill' => $runway === null ? 0 : max(0, min(1, $runway / 12)),
                'hint' => 'Saldo kas ÷ rata-rata kas keluar 3 bulan. ≥ 6 bulan aman.',
            ],
        ];
    }

    /**
     * Struktur pendanaan aset: hutang vs ekuitas (posisi akhir bulan).
     *
     * @param  array<string, mixed>  $balance
     * @return array{assets: float, liabilities: float, equity: float, liabilitiesShare: float|null, equityShare: float|null, balanced: bool}
     */
    private function structure(array $balance): array
    {
        $liabilities = Money::max($balance['totalLiabilities'], '0');
        $equity = Money::max($balance['totalEquity'], '0');
        $base = Money::add($liabilities, $equity);

        return [
            'assets' => Money::toFloat($balance['totalAssets']),
            'liabilities' => Money::toFloat($balance['totalLiabilities']),
            'equity' => Money::toFloat($balance['totalEquity']),
            'liabilitiesShare' => $this->percent($liabilities, $base),
            'equityShare' => $this->percent($equity, $base),
            'balanced' => (bool) $balance['balanced'],
        ];
    }

    /**
     * @return array{total: int, approved: int, draft: int, rejected: int, quota: array{current: int, max: int|null}|null}
     */
    private function bookkeeping(Period $current): array
    {
        $counts = Journal::where('period_id', $current->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($v) => (int) $v);

        $tenant = TenantContext::tenant();
        $quota = $tenant ? $this->planLimits->journalUsage($tenant) : null;

        return [
            'total' => (int) $counts->sum(),
            'approved' => $counts['approved'] ?? 0,
            'draft' => $counts['draft'] ?? 0,
            'rejected' => $counts['rejected'] ?? 0,
            'quota' => $quota ? ['current' => (int) $quota['current'], 'max' => $quota['max']] : null,
        ];
    }

    /**
     * Kalimat ringkas untuk dibaca sekilas (maks. 4).
     *
     * @param  array<string, mixed>  $now
     * @param  array<string, mixed>|null  $before
     * @param  array{total: float, items: list<array<string, mixed>>}  $expenses
     * @param  array{revenue: string, expense: string, profit: string}  $ytd
     * @return list<array{tone: string, text: string}>
     */
    private function insights(array $now, ?array $before, ?Period $previous, array $expenses, ?float $runway, array $ytd): array
    {
        $out = [];

        if ($before !== null && ! Money::isZero($before['revenue'])) {
            $delta = $this->percent(Money::sub($now['revenue'], $before['revenue']), Money::abs($before['revenue']));
            $up = $delta >= 0;
            $out[] = [
                'tone' => $up ? 'good' : 'warning',
                'text' => sprintf('Pendapatan %s %s dibanding %s (%s → %s).',
                    $up ? 'naik' : 'turun', $this->fmtPct(abs($delta)), $this->longLabel($previous),
                    Money::format(Money::round($before['revenue'], 0)), Money::format(Money::round($now['revenue'], 0))),
            ];
        } elseif (Money::cmp($now['revenue'], '0') > 0) {
            $out[] = ['tone' => 'neutral', 'text' => 'Pendapatan bulan ini '.Money::format(Money::round($now['revenue'], 0)).'; belum ada data bulan sebelumnya untuk dibandingkan.'];
        }

        $topExpense = $expenses['items'][0] ?? null;
        if ($topExpense !== null && $topExpense['code'] !== null && $topExpense['share'] !== null) {
            $out[] = [
                'tone' => $topExpense['share'] >= 50 ? 'warning' : 'neutral',
                'text' => sprintf('Beban terbesar: %s, %s dari total beban bulan ini.', $topExpense['name'], $this->fmtPct($topExpense['share'])),
            ];
        }

        $margin = $this->percent($now['profit'], $now['revenue']);
        $ytdMargin = $this->percent($ytd['profit'], $ytd['revenue']);
        if ($margin !== null) {
            $out[] = [
                'tone' => $margin >= 10 ? 'good' : ($margin >= 0 ? 'warning' : 'critical'),
                'text' => sprintf('Margin laba bersih %s%s.', $this->fmtPct($margin), $ytdMargin === null ? '' : '; sepanjang tahun ini '.$this->fmtPct($ytdMargin)),
            ];
        }

        if (Money::cmp($now['cashNet'], '0') < 0) {
            $out[] = [
                'tone' => 'warning',
                'text' => 'Arus kas bersih bulan ini negatif '.Money::format(Money::round(Money::abs($now['cashNet']), 0)).': kas keluar lebih besar dari kas masuk.'
                    .($runway !== null ? ' Saldo kas cukup ±'.number_format($runway, 1, ',', '.').' bulan.' : ''),
            ];
        } elseif ($runway !== null) {
            $out[] = [
                'tone' => $runway >= 6 ? 'good' : ($runway >= 3 ? 'warning' : 'critical'),
                'text' => 'Saldo kas cukup untuk ±'.number_format($runway, 1, ',', '.').' bulan pengeluaran rata-rata.',
            ];
        }

        return array_slice($out, 0, 4);
    }

    private function percent(string $part, string $whole): ?float
    {
        if (Money::cmp($whole, '0') === 0) {
            return null;
        }

        return round((float) bcdiv(bcmul(Money::normalize($part), '100', 4), Money::normalize($whole), 4), 1);
    }

    private function ratio(string $a, string $b): ?float
    {
        if (Money::cmp($b, '0') <= 0) {
            return null;
        }

        return round((float) bcdiv(Money::normalize($a), Money::normalize($b), 4), 2);
    }

    private function fmtPct(float $value): string
    {
        return number_format($value, 1, ',', '.').'%';
    }

    private function longLabel(Period $period): string
    {
        return (self::MONTHS[(int) $period->month] ?? $period->month).' '.$period->year;
    }
}
