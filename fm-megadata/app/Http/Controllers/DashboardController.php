<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (auth()->user()->isSuperAdmin() && auth()->user()->tenant_id === null && ! session('tenant_context_id')) {
            return redirect()->route('platform.dashboard');
        }

        return view('dashboard', [
            'user' => auth()->user(),
            'chartData' => $this->buildDashboardData(),
        ]);
    }

    /**
     * Endpoint JSON untuk polling dashboard realtime (Chart.js).
     */
    public function data(): JsonResponse
    {
        return response()->json($this->buildDashboardData());
    }

    /**
     * Seluruh data dashboard (KPI, tren bulanan, status jurnal, top beban,
     * jurnal terbaru) — dipakai render awal (embed) dan polling /dashboard/data.
     */
    private function buildDashboardData(): array
    {
        $currentPeriod = Period::where('year', now()->year)
            ->where('month', now()->month)
            ->first()
            ?? Period::whereIn('status', ['open', 'adjustment'])
                ->orderByDesc('year')->orderByDesc('month')->first();

        // ===== KPI periode berjalan (jurnal approved) =====
        $revenueThisMonth = 0.0;
        $expenseThisMonth = 0.0;
        $pendingApprovals = 0;

        if ($currentPeriod) {
            $revenueThisMonth = (float) JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                ->where('journals.period_id', $currentPeriod->id)
                ->where('journals.status', 'approved')
                ->whereIn('accounts.category', ['pendapatan', 'pendapatan_lain'])
                ->sum('journal_lines.credit');

            $expenseThisMonth = (float) JournalLine::query()
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
                ->where('journals.period_id', $currentPeriod->id)
                ->where('journals.status', 'approved')
                ->whereIn('accounts.category', ['biaya_produksi', 'biaya_operasional', 'beban_lain', 'beban_bhp_uso'])
                ->sum('journal_lines.debit');

            $pendingApprovals = Journal::where('period_id', $currentPeriod->id)
                ->where('status', 'draft')
                ->count();
        }

        $profitThisMonth = $revenueThisMonth - $expenseThisMonth;

        // ===== Tren bulanan: 12 periode terakhir yang ADA di database =====
        // (bukan window kalender 12 bulan terakhir — data historis 2023/2025
        // tidak boleh hilang hanya karena kalender sudah lewat)
        $trendPeriods = Period::select('id', 'year', 'month')
            ->whereHas('journals')
            ->orderByDesc('year')->orderByDesc('month')
            ->limit(12)
            ->get()
            ->sortBy([['year', 'asc'], ['month', 'asc']]);

        $trendRows = JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journals.period_id', $trendPeriods->pluck('id'))
            ->where('journals.status', 'approved')
            ->whereIn('accounts.category', ['pendapatan', 'pendapatan_lain', 'biaya_produksi', 'biaya_operasional', 'beban_lain', 'beban_bhp_uso'])
            ->selectRaw("
                journals.period_id,
                sum(case when accounts.category in ('pendapatan','pendapatan_lain') then journal_lines.credit else 0 end) as revenue,
                sum(case when accounts.category in ('biaya_produksi','biaya_operasional','beban_lain','beban_bhp_uso') then journal_lines.debit else 0 end) as expense
            ")
            ->groupBy('journals.period_id')
            ->get()
            ->keyBy('period_id');

        $monthsShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $monthly = $trendPeriods->map(fn ($p) => [
            'label' => ($monthsShort[(int) $p->month] ?? $p->month).' '.$p->year,
            'revenue' => (float) ($trendRows[$p->id]->revenue ?? 0),
            'expense' => (float) ($trendRows[$p->id]->expense ?? 0),
        ])->values()->all();

        // ===== Status jurnal: window tren (periode yang sama dengan chart tren) =====
        $statusRows = Journal::whereIn('period_id', $trendPeriods->pluck('id'))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $statusBreakdown = collect(['draft' => 0, 'approved' => 0, 'rejected' => 0, 'reversed' => 0])
            ->merge($statusRows->map(fn ($v) => (int) $v));

        // ===== Top 5 beban: periode berjalan; bila kosong fallback ke periode tren terakhir =====
        $expensePeriod = $currentPeriod;
        $topExpenses = collect();
        if ($expensePeriod) {
            $topExpenses = $this->topExpensesFor($expensePeriod->id);
        }
        if ($topExpenses->isEmpty() && $trendPeriods->isNotEmpty()) {
            $expensePeriod = $trendPeriods->last();
            $topExpenses = $this->topExpensesFor($expensePeriod->id);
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
            'kpi' => [
                'revenue' => $revenueThisMonth,
                'expense' => $expenseThisMonth,
                'profit' => $profitThisMonth,
                'pending' => $pendingApprovals,
            ],
            'monthly' => $monthly,
            'statusBreakdown' => $statusBreakdown->all(),
            'topExpenses' => $topExpenses->all(),
            'recent' => $recentJournals->all(),
            'pending' => $myPending->all(),
            'updatedAt' => now()->format('H:i:s'),
        ];
    }

    /**
     * Top 5 akun beban (debit) untuk satu periode — jurnal approved saja.
     */
    private function topExpensesFor(int $periodId): \Illuminate\Support\Collection
    {
        return JournalLine::query()
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.period_id', $periodId)
            ->where('journals.status', 'approved')
            ->whereIn('accounts.category', ['biaya_produksi', 'biaya_operasional', 'beban_lain', 'beban_bhp_uso'])
            ->selectRaw('accounts.code, accounts.name, sum(journal_lines.debit) as total')
            ->groupBy('accounts.code', 'accounts.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'code' => $r->code,
                'name' => $r->name,
                'total' => (float) $r->total,
            ]);
    }
}
