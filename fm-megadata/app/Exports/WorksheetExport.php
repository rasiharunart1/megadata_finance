<?php

namespace App\Exports;

use App\Exports\Concerns\GridStyles;
use App\Http\Controllers\WorksheetController;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;

class WorksheetExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    use GridStyles;

    public function __construct(private readonly int $year, private readonly int $month) {}

    public function collection(): Collection
    {
        $controller = app(WorksheetController::class);
        $view = $controller->index(new Request(['year' => $this->year, 'month' => $this->month]));
        $data = $view->getData();

        return $data['rows'];
    }

    public function headings(): array
    {
        return [
            'Kode', 'Nama Akun',
            'Saldo Awal Debit', 'Saldo Awal Kredit',
            'Mutasi Debit', 'Mutasi Kredit',
            'Saldo Akhir Debit', 'Saldo Akhir Kredit',
            'Neraca Debit', 'Neraca Kredit',
            'Laba Rugi Debit', 'Laba Rugi Kredit',
        ];
    }

    public function map(mixed $row): array
    {
        return [
            $row->code,
            $row->name,
            $row->open_debit,
            $row->open_credit,
            $row->mut_debit,
            $row->mut_credit,
            $row->end_debit,
            $row->end_credit,
            $row->bs_debit,
            $row->bs_credit,
            $row->lr_debit,
            $row->lr_credit,
        ];
    }
}
