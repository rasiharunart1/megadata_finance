<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Period;
use App\Services\DashboardAnalyticsService;
use App\Services\IncomeStatementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private IncomeStatementService $incomeStatement,
        private DashboardAnalyticsService $analytics,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (auth()->user()->isSuperAdmin() && auth()->user()->tenant_id === null && ! session('tenant_context_id')) {
            return redirect()->route('platform.dashboard');
        }

        return view('dashboard', [
            'user' => auth()->user(),
            'chartData' => $this->buildDashboardData($request),
            'periods' => Period::orderByDesc('year')->orderByDesc('month')->limit(36)->get(['id', 'year', 'month']),
        ]);
    }

    /**
     * Endpoint JSON untuk polling dashboard realtime (Chart.js).
     */
    public function data(Request $request): JsonResponse
    {
        return response()->json($this->buildDashboardData($request));
    }

    /**
     * Seluruh data dashboard (KPI, tren bulanan, status jurnal, top beban,
     * jurnal terbaru) — dipakai render awal (embed) dan polling /dashboard/data.
     */
    private function buildDashboardData(Request $request): array
    {
        $currentPeriod = $this->selectedPeriod($request);

        // ===== KPI: bulan terpilih + YTD (1 Januari s.d. bulan terpilih), jurnal approved =====
        $monthTotals = ['revenue' => 0.0, 'expense' => 0.0];
        $ytdTotals = ['revenue' => 0.0, 'expense' => 0.0];

        if ($currentPeriod) {
            $monthTotals = $this->incomeStatement->totalsForPeriods([$currentPeriod->id]);
            $ytdTotals = $this->incomeStatement->totalsForPeriods(Period::where('year', $currentPeriod->year)
                ->where('month', '<=', $currentPeriod->month)
                ->pluck('id')
                ->all());
        }

        $revenueThisMonth = $monthTotals['revenue'];
        $expenseThisMonth = $monthTotals['expense'];
        $profitThisMonth = $revenueThisMonth - $expenseThisMonth;

        // Antrean approval mencakup semua periode: draft bulan lalu tetap harus terlihat.
        $pendingApprovals = Journal::where('status', 'draft')->count();

        // ===== Tren bulanan: 12 periode terakhir yang ADA di database =====
        // (bukan window kalender 12 bulan terakhir — data historis 2023/2025
        // tidak boleh hilang hanya karena kalender sudah lewat)
        $trendPeriods = Period::select('id', 'year', 'month')
            ->whereHas('journals')
            ->orderByDesc('year')->orderByDesc('month')
            ->limit(12)
            ->get()
            ->sortBy([['year', 'asc'], ['month', 'asc']]);

        $trendRows = $this->incomeStatement->totalsByPeriod($trendPeriods->pluck('id')->all());

        $monthsShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $monthly = $trendPeriods->map(fn ($p) => [
            'label' => ($monthsShort[(int) $p->month] ?? $p->month).' '.$p->year,
            'revenue' => $trendRows[$p->id]['revenue'] ?? 0.0,
            'expense' => $trendRows[$p->id]['expense'] ?? 0.0,
        ])->values()->all();

        // ===== Status jurnal: window tren (periode yang sama dengan chart tren) =====
        $statusRows = Journal::whereIn('period_id', $trendPeriods->pluck('id'))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        // FIN-017: status `reversed` tidak pernah dipakai; jurnal asli tetap approved dan dibatalkan oleh jurnal pembalik.
        $statusBreakdown = collect(['draft' => 0, 'approved' => 0, 'rejected' => 0])
            ->merge($statusRows->map(fn ($v) => (int) $v));

        // ===== Top 5 beban: periode berjalan; bila kosong fallback ke periode tren terakhir =====
        $expensePeriod = $currentPeriod;
        $topExpenses = collect();
        if ($expensePeriod) {
            $topExpenses = $this->incomeStatement->topExpenses($expensePeriod->id);
        }
        if ($topExpenses->isEmpty() && $trendPeriods->isNotEmpty()) {
            $expensePeriod = $trendPeriods->last();
            $topExpenses = $this->incomeStatement->topExpenses($expensePeriod->id);
        }

        // ===== Jurnal terbaru + antrian approval =====
        $recentJournals = Journal::with(['creator', 'period'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn ($j) => [
                'id' => $j->id,
                'journal_no' => $j->journal_no,
                'date' => $j->transaction_date->format('d/m/Y'),
                'description' => $j->description ?? '-',
                'total' => (float) $j->total_debit,
                'status' => $j->status,
                'creator' => $j->creator?->name ?? '-',
                'url' => route('journals.show', $j),
            ]);

        $myPending = Journal::with(['creator', 'period'])
            ->where('status', 'draft')
            ->orderBy('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($j) => [
                'id' => $j->id,
                'journal_no' => $j->journal_no,
                'description' => $j->description ?? '-',
                'total' => (float) $j->total_debit,
                'creator' => $j->creator?->name ?? '-',
                'url' => route('journals.show', $j),
            ]);

        $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

        $scopeLabel = $trendPeriods->isNotEmpty() ? count($trendPeriods).' periode terakhir' : '-';
        $expensePeriodLabel = $expensePeriod
            ? ($months[(int) $expensePeriod->month] ?? $expensePeriod->month).' '.$expensePeriod->year
            : '-';

        return [
            'periodLabel' => $currentPeriod ? $months[(int) $currentPeriod->month].' '.$currentPeriod->year : '-',
            'scopeLabel' => $scopeLabel,
            'expensePeriodLabel' => $expensePeriodLabel,
            'hasPeriod' => $currentPeriod !== null,
            'year' => $currentPeriod?->year,
            'month' => $currentPeriod?->month,
            'ytdLabel' => $currentPeriod ? 'Jan – '.$monthsShort[(int) $currentPeriod->month].' '.$currentPeriod->year : '-',
            'kpi' => [
                'revenue' => $revenueThisMonth,
                'expense' => $expenseThisMonth,
                'profit' => $profitThisMonth,
                'revenueYtd' => $ytdTotals['revenue'],
                'expenseYtd' => $ytdTotals['expense'],
                'profitYtd' => $ytdTotals['revenue'] - $ytdTotals['expense'],
                'pending' => $pendingApprovals,
            ],
            'monthly' => $monthly,
            'statusBreakdown' => $statusBreakdown->all(),
            'topExpenses' => $topExpenses->all(),
            'recent' => $recentJournals->all(),
            'pending' => $myPending->all(),
            'analytics' => $currentPeriod ? $this->analytics->build($currentPeriod) : null,
            'updatedAt' => now()->format('H:i:s'),
        ];
    }

    /**
     * Periode dashboard: pilihan pengguna (?year=&month=), atau periode terakhir yang punya jurnal
     * approved agar dashboard tidak kosong hanya karena bulan kalender baru dimulai.
     */
    private function selectedPeriod(Request $request): ?Period
    {
        if ($request->filled(['year', 'month'])) {
            return Period::where('year', (int) $request->input('year'))
                ->where('month', (int) $request->input('month'))
                ->first();
        }

        return Period::whereHas('journals', fn ($q) => $q->where('status', 'approved'))
            ->orderByDesc('year')->orderByDesc('month')->first()
            ?? Period::where('year', now()->year)->where('month', now()->month)->first()
            ?? Period::orderByDesc('year')->orderByDesc('month')->first();
    }
}
