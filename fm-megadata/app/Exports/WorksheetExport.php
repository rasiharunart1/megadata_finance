<?php

namespace App\Exports;

use App\Http\Controllers\WorksheetController;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class WorksheetExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly int $year, private readonly int $month)
    {
    }

    public function collection(): \Illuminate\Support\Collection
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
            'NS Debit', 'NS Kredit',
            'Adj Debit', 'Adj Kredit',
            'Saldo Adj Debit', 'Saldo Adj Kredit',
            'LR Debit', 'LR Kredit',
            'Neraca Debit', 'Neraca Kredit',
        ];
    }

    public function map(mixed $row): array
    {
        return [
            $row->code,
            $row->name,
            $row->tb_debit,
            $row->tb_credit,
            $row->adj_debit,
            $row->adj_credit,
            $row->adj_final_debit,
            $row->adj_final_credit,
            $row->lr_debit,
            $row->lr_credit,
            $row->adj_final_debit,
            $row->adj_final_credit,
        ];
    }
}
