<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/**
 * Export Excel laporan format template. Memakai partial Blade yang sama dengan tampilan web dan PDF
 * sehingga angkanya identik; nominal ditulis sebagai angka (bukan teks "Rp").
 */
class TemplateReportExport implements FromView, ShouldAutoSize
{
    /** @param  array<string, mixed>  $data */
    public function __construct(private readonly array $data) {}

    public function view(): View
    {
        return view('reports.template.excel', $this->data);
    }
}
