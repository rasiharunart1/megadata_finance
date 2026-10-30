<?php

namespace App\Exports;

use App\Models\Journal;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class JournalExport implements FromQuery, WithHeadings, WithMapping, WithTitle
{
    public function __construct(
        private readonly ?string $status = null,
        private readonly ?string $search = null,
    ) {
    }

    public function query(): \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Eloquent\Relations\Relation|\Illuminate\Database\Query\Builder
    {
        $query = Journal::with(['period', 'creator', 'approver']);

        if ($this->status) {
            $query->where('status', $this->status);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('journal_no', 'like', "%{$this->search}%")
                    ->orWhere('description', 'like', "%{$this->search}%");
            });
        }

        return $query->orderByDesc('transaction_date')->orderByDesc('id');
    }

    public function headings(): array
    {
        return [
            'No. Jurnal',
            'Tanggal',
            'Periode',
            'Tipe',
            'Deskripsi',
            'Total Debit',
            'Total Kredit',
            'Status',
            'Dibuat oleh',
            'Disetujui oleh',
        ];
    }

    public function map(mixed $row): array
    {
        return [
            $row->journal_no,
            $row->transaction_date->format('Y-m-d'),
            $row->period->year . '-' . str_pad((string) $row->period->month, 2, '0', STR_PAD_LEFT),
            $row->type,
            $row->description,
            (float) $row->total_debit,
            (float) $row->total_credit,
            $row->status,
            $row->creator?->name,
            $row->approver?->name,
        ];
    }

    public function title(): string
    {
        return 'Jurnal';
    }
}
