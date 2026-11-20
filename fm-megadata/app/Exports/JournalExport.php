<?php

namespace App\Exports;

use App\Exports\Concerns\GridStyles;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;

class JournalExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use GridStyles;

    public function __construct(
        private readonly ?string $status = null,
        private readonly ?string $search = null,
        private readonly ?string $type = null,
    ) {}

    public function query(): Builder|Relation|\Illuminate\Database\Query\Builder
    {
        $query = Journal::with(['period', 'creator', 'approver']);

        if ($this->status) {
            $query->where('status', $this->status);
        }

        if ($this->type) {
            $query->where('type', $this->type);
        }

        $search = mb_strtolower(trim((string) $this->search));
        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->whereRaw('LOWER(journal_no) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(description) LIKE ?', ["%{$search}%"]));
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
            $row->period->year.'-'.str_pad((string) $row->period->month, 2, '0', STR_PAD_LEFT),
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
