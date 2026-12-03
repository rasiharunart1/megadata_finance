<?php

namespace App\Exports;

use App\Exports\Concerns\GridStyles;
use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;

class TrialBalanceExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    use GridStyles;

    public function __construct(private readonly int $year, private readonly int $month) {}

    public function collection(): Collection
    {
        $until = sprintf('%04d-%02d-01', $this->year, $this->month);
        $nextMonth = Carbon::parse($until)->addMonth()->format('Y-m-d');
        $period = Period::where('year', $this->year)->where('month', $this->month)->first();

        return Account::where('is_active', true)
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
                // FIN-007: selisih dihitung tepat; kolom Excel tetap angka.
                $net = Money::sub((string) ($account->total_debit ?? '0'), (string) ($account->total_credit ?? '0'));
                $side = Money::cmp($net, '0');

                return (object) [
                    'code' => $account->code,
                    'name' => $account->name,
                    'debit' => $side > 0 ? Money::toFloat($net) : 0,
                    'credit' => $side < 0 ? Money::toFloat(Money::abs($net)) : 0,
                ];
            })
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
