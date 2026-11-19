<?php

namespace App\Exports;

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TrialBalanceExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly int $year, private readonly int $month) {}

    public function collection(): Collection
    {
        $until = sprintf('%04d-%02d-01', $this->year, $this->month);
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $this->year)->where('month', $this->month)->first();

        return Account::where('is_active', true)
            ->whereNotIn('category', Account::NOMINAL_CATEGORIES)
            ->withSum(['journalLines as total_debit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))],
                'debit')
            ->withSum(['journalLines as total_credit' => fn ($q) => $q
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'approved')
                ->where('journals.transaction_date', '<', $nextMonth)
                ->tap(fn ($q) => Journal::applyBookBoundary($q, $period))],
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
