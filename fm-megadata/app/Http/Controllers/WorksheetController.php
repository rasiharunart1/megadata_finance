<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Services\Reports\PriorYearCarryForward;
use App\Support\Money;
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

        // FIN-015: akun Laba Rugi mulai 1 Januari; sisa tahun lalu yang belum ditutup ke Laba Ditahan.
        $carryForward = PriorYearCarryForward::for($period, Carbon::parse($until));

        // FIN-007: dihitung tepat (BCMath); kolom baris tetap float untuk tampilan & export.
        $split = fn (string $net): array => [
            Money::cmp($net, '0') > 0 ? $net : '0.00',
            Money::cmp($net, '0') < 0 ? Money::abs($net) : '0.00',
        ];

        $exact = [];
        $rows = $accounts->map(function ($a) use ($split, &$exact, $carryForward) {
            $openNet = Money::add(Money::sub((string) ($a->open_debit ?? '0'), (string) ($a->open_credit ?? '0')), $carryForward->adjustment($a));
            $mutDebit = Money::normalize((string) ($a->mut_debit ?? '0'));
            $mutCredit = Money::normalize((string) ($a->mut_credit ?? '0'));
            $endNet = Money::sub(Money::add($openNet, $mutDebit), $mutCredit);

            $isNominal = in_array($a->category, Account::NOMINAL_CATEGORIES, true);

            [$openDebit, $openCredit] = $split($openNet);
            [$endDebit, $endCredit] = $split($endNet);

            $values = [
                'open_debit' => $openDebit,
                'open_credit' => $openCredit,
                'mut_debit' => $mutDebit,
                'mut_credit' => $mutCredit,
                'end_debit' => $endDebit,
                'end_credit' => $endCredit,
                'bs_debit' => $isNominal ? '0.00' : $endDebit,
                'bs_credit' => $isNominal ? '0.00' : $endCredit,
                'lr_debit' => $isNominal ? $endDebit : '0.00',
                'lr_credit' => $isNominal ? $endCredit : '0.00',
            ];
            $isEmpty = Money::isZero($openDebit) && Money::isZero($openCredit) && Money::isZero($mutDebit) && Money::isZero($mutCredit);
            if (! $isEmpty) {
                $exact[] = $values;
            }

            return (object) ([
                'id' => $a->id,
                'code' => $a->code,
                'name' => $a->name,
                'category' => $a->category,
                'is_nominal' => $isNominal,
                'is_empty' => $isEmpty,
            ] + array_map(fn (string $v) => Money::toFloat($v), $values));
        })->reject(fn ($r) => $r->is_empty)->values();

        // COA lama tanpa akun Laba Ditahan: baris virtual agar kertas kerja tetap seimbang (FIN-015).
        if ($carryForward->hasUnclosed() && $carryForward->retainedAccountId() === null) {
            [$debit, $credit] = $split($carryForward->retainedDelta());
            $values = ['open_debit' => $debit, 'open_credit' => $credit, 'mut_debit' => '0.00', 'mut_credit' => '0.00',
                'end_debit' => $debit, 'end_credit' => $credit, 'bs_debit' => $debit, 'bs_credit' => $credit,
                'lr_debit' => '0.00', 'lr_credit' => '0.00'];
            $exact[] = $values;
            $rows->push((object) ([
                'id' => null, 'code' => '', 'name' => 'Laba Ditahan (laba tahun lalu belum ditutup)',
                'category' => 'ekuitas', 'is_nominal' => false, 'is_empty' => false,
            ] + array_map(fn (string $v) => Money::toFloat($v), $values)));
        }

        $totals = (object) collect(['open_debit', 'open_credit', 'mut_debit', 'mut_credit', 'end_debit', 'end_credit', 'bs_debit', 'bs_credit', 'lr_debit', 'lr_credit'])
            ->mapWithKeys(fn (string $field) => [$field => Money::toFloat(Money::add(...array_column($exact, $field)))])
            ->all();

        $netProfit = $totals->lr_credit - $totals->lr_debit;

        $periods = Period::orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return view('reports.worksheet', compact('year', 'month', 'period', 'rows', 'totals', 'netProfit', 'periods', 'carryForward'));
    }
}
