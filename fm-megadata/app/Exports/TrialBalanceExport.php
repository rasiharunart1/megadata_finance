<?php

namespace App\Exports;

use App\Models\Account;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TrialBalanceExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly int $year, private readonly int $month)
    {
    }

    public function collection(): \Illuminate\Support\Collection
    {
        $until = sprintf('%04d-%02d-01', $this->year, $this->month);
        $nextMonth = \Carbon\Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = \App\Models\Period::where('year', $this->year)->where('month', $this->month)->first();

        return Account::where('is_active', true)
            ->whereNotIn('category', ['pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain', 'beban_bhp_uso'])
            ->withSum(['journalLines as total_debit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'debit')
            ->withSum(['journalLines as total_credit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => \App\Models\Journal::applyBookBoundary($q, $period))],
                'credit')
            ->orderBy('code')
            ->get()
            ->map(function ($account) {
                $net = (float) $account->total_debit - (float) $account->total_credit;

                return (object) [
                    'code' => $account->code,
                    'name' => $account->name,
                    'debit' => $net > 0 ? abs($net) : 0,
                    'credit' => $net < 0 ? abs($net) : 0,
                ];
            })
            ->filter(fn ($r) => $r->debit > 0 || $r->credit > 0)
            ->values();
    }

    public function headings(): array
    {
        return ['Kode Akun', 'Nama Akun', 'Debit', 'Kredit'];
    }

    public function map(mixed $row): array
    {
        return [$row->code, $row->name, $row->debit, $row->credit];
    }
}
