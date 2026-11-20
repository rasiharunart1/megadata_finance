<?php

namespace App\Exports;

use App\Exports\Concerns\GridStyles;
use App\Services\LedgerService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;

/**
 * Rincian buku besar semua akun dalam rentang tanggal, satu baris per mutasi.
 * Tiap akun diawali baris "Saldo Awal" sehingga kolom Saldo Akhir bisa ditelusuri.
 */
class LedgerExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    use GridStyles;

    public function __construct(
        private readonly CarbonInterface $from,
        private readonly CarbonInterface $to,
        private readonly string $search = '',
    ) {}

    public function collection(): Collection
    {
        $openingDate = $this->from->copy()->subDay()->format('d/m/Y');
        $rows = collect();

        foreach (app(LedgerService::class)->sections($this->from, $this->to, $this->search) as $section) {
            $code = $section->account->code;
            $name = $section->account->name;

            $rows->push([$code, $name, $openingDate, '', 'Saldo awal', null, null, $section->opening]);

            foreach ($section->rows as $row) {
                $rows->push([
                    $code,
                    $name,
                    $row->date ? Carbon::parse($row->date)->format('d/m/Y') : '',
                    $row->type_label,
                    $row->description ?: '',
                    $row->debit ?: null,
                    $row->credit ?: null,
                    $row->balance,
                ]);
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Kode Akun', 'Nama Akun', 'Tanggal', 'Tipe Transaksi', 'Keterangan', 'Debit', 'Kredit', 'Saldo Akhir'];
    }
}
