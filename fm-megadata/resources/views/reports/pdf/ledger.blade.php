@php($months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'])
@php($fmtDate = fn ($d) => \Carbon\Carbon::parse($d)->format('d').' '.$months[(int) \Carbon\Carbon::parse($d)->format('n')].' '.\Carbon\Carbon::parse($d)->format('Y'))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rincian Buku Besar &mdash; {{ $data['companyName'] }}</title>
    <style>
@include('reports.pdf._styles')
        .account-title { font-weight: bold; font-size: 11px; margin: 10px 0 3px; page-break-after: avoid; }
        .desc { word-wrap: break-word; }
        table { page-break-inside: auto; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $data['companyName'] }}</h1>
        <p><strong>RINCIAN BUKU BESAR</strong></p>
        <p>Dari {{ $fmtDate($data['from']) }} s/d {{ $fmtDate($data['to']) }}</p>
    </div>

    @forelse ($data['sections'] as $section)
        <div class="account-title">{{ $section->account->code }} - {{ $section->account->name }}</div>
        <table>
            <thead>
                <tr>
                    <th class="fit">Tanggal</th>
                    <th class="fit">Tipe Transaksi</th>
                    <th>Keterangan</th>
                    <th class="amount">Debit</th>
                    <th class="amount">Kredit</th>
                    <th class="amount">Saldo Akhir</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section">
                    <td class="fit">{{ $fmtDate(\Carbon\Carbon::parse($data['from'])->subDay()) }}</td>
                    <td></td>
                    <td>Saldo awal</td>
                    <td class="amount"></td>
                    <td class="amount"></td>
                    <td class="amount">{{ number_format($section->opening, 2, ',', '.') }}</td>
                </tr>
                @foreach ($section->rows as $row)
                    <tr>
                        <td class="fit">{{ $fmtDate($row->date) }}</td>
                        <td class="fit">{{ $row->type_label }}</td>
                        <td class="desc">{{ $row->description }}</td>
                        <td class="amount">{{ $row->debit > 0 ? number_format($row->debit, 2, ',', '.') : '' }}</td>
                        <td class="amount">{{ $row->credit > 0 ? number_format($row->credit, 2, ',', '.') : '' }}</td>
                        <td class="amount">{{ number_format($row->balance, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                @if ($section->rows->isNotEmpty())
                    <tr class="total-row">
                        <td colspan="3" style="text-align: right">Total Mutasi</td>
                        <td class="amount">{{ number_format($section->total_debit, 2, ',', '.') }}</td>
                        <td class="amount">{{ number_format($section->total_credit, 2, ',', '.') }}</td>
                        <td class="amount">{{ number_format($section->closing, 2, ',', '.') }}</td>
                </tr>
                @endif
            </tbody>
        </table>
    @empty
        <p style="color: #64748b;">Tidak ada mutasi atau saldo pada rentang tanggal ini.</p>
    @endforelse

    <p style="margin-top: 12px; font-size: 9px; color: #94a3b8;">
        Dicetak: {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved &middot; {{ $data['companyName'] }}
    </p>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('DejaVu Sans');
            $pdf->page_text($pdf->get_width() - 90, $pdf->get_height() - 28, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $font, 8, [0.4, 0.45, 0.55]);
        }
    </script>
</body>
</html>
