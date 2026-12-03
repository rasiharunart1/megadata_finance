<?php

namespace App\Exports;

use App\Exports\Concerns\GridStyles;
use App\Services\Reports\TrialBalanceReport;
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
        return app(TrialBalanceReport::class)->generate($this->year, $this->month)['rows'];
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
