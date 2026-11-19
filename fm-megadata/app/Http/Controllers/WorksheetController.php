<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kertas Kerja (Worksheet): Saldo Awal -> Mutasi -> Saldo Akhir -> Neraca & Laba Rugi.
 * Saldo awal = saldo kumulatif sebelum periode; mutasi = seluruh jurnal approved
 * di dalam periode; saldo akhir = saldo awal + mutasi.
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
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');

        $approved = fn ($q) => $q
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'approved')
            ->tap(fn ($q) => Journal::applyBookBoundary($q, $period));

        // Saldo awal = semua jurnal sebelum periode + jurnal bertipe 'opening' (saldo awal dari input COA)
        // yang tanggalnya jatuh di periode ini. Mutasi = jurnal biasa di dalam periode (tanpa jurnal saldo awal).
        $openingScope = fn ($q) => $approved($q)->where(fn ($w) => $w
            ->where('journals.transaction_date', '<', $until)
            ->orWhere(fn ($o) => $o->where('journals.type', 'opening')->where('journals.transaction_date', '<', $nextMonth)));

        $movementScope = fn ($q) => $approved($q)
            ->where('journals.type', '!=', 'opening')
            ->where('journals.transaction_date', '>=', $until)
            ->where('journals.transaction_date', '<', $nextMonth);

        $accounts = Account::where('is_active', true)
            ->withSum(['journalLines as open_debit' => $openingScope], 'debit')
            ->withSum(['journalLines as open_credit' => $openingScope], 'credit')
            ->withSum(['journalLines as mut_debit' => $movementScope], 'debit')
            ->withSum(['journalLines as mut_credit' => $movementScope], 'credit')
            ->orderBy('code')
            ->get();

        $split = fn (float $net): array => [
            $net > 0.005 ? $net : 0,
            $net < -0.005 ? abs($net) : 0,
        ];

        $rows = $accounts->map(function ($a) use ($split) {
            $openNet = (float) $a->open_debit - (float) $a->open_credit;
            $mutDebit = (float) $a->mut_debit;
            $mutCredit = (float) $a->mut_credit;
            $endNet = $openNet + $mutDebit - $mutCredit;

            $isNominal = in_array($a->category, Account::NOMINAL_CATEGORIES, true);

            [$openDebit, $openCredit] = $split($openNet);
            [$endDebit, $endCredit] = $split($endNet);

            return (object) [
                'id' => $a->id,
                'code' => $a->code,
                'name' => $a->name,
                'category' => $a->category,
                'is_nominal' => $isNominal,
                'open_debit' => $openDebit,
                'open_credit' => $openCredit,
                'mut_debit' => $mutDebit,
                'mut_credit' => $mutCredit,
                'end_debit' => $endDebit,
                'end_credit' => $endCredit,
                'bs_debit' => $isNominal ? 0 : $endDebit,
                'bs_credit' => $isNominal ? 0 : $endCredit,
                'lr_debit' => $isNominal ? $endDebit : 0,
                'lr_credit' => $isNominal ? $endCredit : 0,
            ];
        })->filter(fn ($r) => abs($r->open_debit) + abs($r->open_credit) + abs($r->mut_debit) + abs($r->mut_credit) > 0.005)->values();

        $totals = (object) [
            'open_debit' => $rows->sum('open_debit'),
            'open_credit' => $rows->sum('open_credit'),
            'mut_debit' => $rows->sum('mut_debit'),
            'mut_credit' => $rows->sum('mut_credit'),
            'end_debit' => $rows->sum('end_debit'),
            'end_credit' => $rows->sum('end_credit'),
            'bs_debit' => $rows->sum('bs_debit'),
            'bs_credit' => $rows->sum('bs_credit'),
            'lr_debit' => $rows->sum('lr_debit'),
            'lr_credit' => $rows->sum('lr_credit'),
        ];

        $netProfit = $totals->lr_credit - $totals->lr_debit;

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.worksheet', compact('year', 'month', 'period', 'rows', 'totals', 'netProfit', 'periods'));
    }
}
