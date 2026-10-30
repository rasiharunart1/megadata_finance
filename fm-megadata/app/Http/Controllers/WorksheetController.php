<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kertas Kerja (Worksheet): neraca saldo -> adjustment -> neraca saldo disesuaikan -> LR & Neraca.
 * Kolom adjustment diambil dari jurnal type=adjustment yang approved pada periode tsb.
 */
class WorksheetController extends Controller
{
    public function index(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = (int) $request->input('month', $default->month);

        $period = Period::where('year', $year)->where('month', $month)->first();

        $until = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');

        // Saldo kumulatif s.d. akhir periode (neraca saldo) + mutasi adjustment periode ini.
        // Neraca saldo MENGECUALIKAN jurnal adjustment/depreciation periode berjalan agar
        // kolom adjustment tidak terhitung dobel di saldo disesuaikan (final = TB + adj).
        $accounts = Account::where('is_active', true)
            ->withSum(['journalLines as total_debit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->whereNot(fn ($q) => $q
                    ->whereIn('journals.type', ['adjustment', 'depreciation'])
                    ->where('journals.transaction_date', '>=', $until)
                    ->where('journals.transaction_date', '<', $nextMonth))
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'debit')
            ->withSum(['journalLines as total_credit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->whereNot(fn ($q) => $q
                    ->whereIn('journals.type', ['adjustment', 'depreciation'])
                    ->where('journals.transaction_date', '>=', $until)
                    ->where('journals.transaction_date', '<', $nextMonth))
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'credit')
            ->withSum(['journalLines as adj_debit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->whereIn('journals.type', ['adjustment', 'depreciation'])
                ->where('journals.transaction_date', '>=', $until)
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'debit')
            ->withSum(['journalLines as adj_credit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->whereIn('journals.type', ['adjustment', 'depreciation'])
                ->where('journals.transaction_date', '>=', $until)
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'credit')
            ->orderBy('code')
            ->get();

        $rows = $accounts->map(function ($a) {
            $debit = (float) $a->total_debit;
            $credit = (float) $a->total_credit;
            $adjDebit = (float) $a->adj_debit;
            $adjCredit = (float) $a->adj_credit;

            $net = $debit - $credit;            // neraca saldo (kumulatif)
            $adjNet = $adjDebit - $adjCredit;   // mutasi adjustment periode ini
            $finalNet = $net + $adjNet;         // saldo disesuaikan

            $isNominal = in_array($a->category, ['pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain', 'beban_bhp_uso']);

            return (object) [
                'code' => $a->code,
                'name' => $a->name,
                'category' => $a->category,
                'is_nominal' => $isNominal,
                'tb_debit' => $net > 0.005 ? $net : 0,
                'tb_credit' => $net < -0.005 ? abs($net) : 0,
                'adj_debit' => $adjNet > 0.005 ? $adjNet : 0,
                'adj_credit' => $adjNet < -0.005 ? abs($adjNet) : 0,
                'adj_final_debit' => $isNominal ? 0 : ($finalNet > 0.005 ? $finalNet : 0),
                'adj_final_credit' => $isNominal ? 0 : ($finalNet < -0.005 ? abs($finalNet) : 0),
                'lr_debit' => $isNominal ? ($finalNet > 0.005 ? $finalNet : 0) : 0,
                'lr_credit' => $isNominal ? ($finalNet < -0.005 ? abs($finalNet) : 0) : 0,
            ];
        })->filter(fn ($r) => abs($r->tb_debit) + abs($r->tb_credit) + abs($r->adj_debit) + abs($r->adj_credit) > 0.005)->values();

        $totals = (object) [
            'tb_debit' => $rows->sum('tb_debit'),
            'tb_credit' => $rows->sum('tb_credit'),
            'adj_debit' => $rows->sum('adj_debit'),
            'adj_credit' => $rows->sum('adj_credit'),
            'adj_final_debit' => $rows->sum('adj_final_debit'),
            'adj_final_credit' => $rows->sum('adj_final_credit'),
            'lr_debit' => $rows->sum('lr_debit'),
            'lr_credit' => $rows->sum('lr_credit'),
        ];

        $netProfit = $totals->lr_credit - $totals->lr_debit;

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.worksheet', compact('year', 'month', 'period', 'rows', 'totals', 'netProfit', 'periods'));
    }
}
