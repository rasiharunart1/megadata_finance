@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($fmt = fn ($v) => number_format($v, 2, ',', '.'))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Perubahan Modal &mdash; {{ $data['companyName'] }}</title>
    <style>
@include('reports.pdf._styles')
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $data['companyName'] }}</h1>
        <p><strong>LAPORAN PERUBAHAN MODAL</strong></p>
        <p>Untuk periode 1 Januari {{ $data['year'] }} s/d {{ \Carbon\Carbon::create($data['year'], $data['month'], 1)->endOfMonth()->format('d') }} {{ $months[$data['month']] }} {{ $data['year'] }}</p>
    </div>

    <table>
        <thead>
            <tr><th class="center">Uraian</th><th class="amount center">Jumlah</th></tr>
        </thead>
        <tbody>
            <tr class="section"><td>MODAL AWAL (1 Januari {{ $data['year'] }})</td><td class="amount">{{ $fmt($data['openingEquity']) }}</td></tr>
            <tr><td class="indent1">Penambahan: Laba / (Rugi) Netto</td><td class="amount {{ $data['netProfit'] < 0 ? 'negative' : '' }}">{{ $fmt($data['netProfit']) }}</td></tr>
            @if (abs($data['otherAdditions']) > 0.005)
                <tr><td class="indent1">Penambahan / (Pengurangan) Modal Lainnya</td><td class="amount">{{ $fmt($data['otherAdditions']) }}</td></tr>
            @endif
            <tr><td class="indent1">Pengurangan: Prive</td><td class="amount">({{ $fmt($data['drawings']) }})</td></tr>
            <tr class="total-row"><td>TOTAL PENAMBAHAN</td><td class="amount">{{ $fmt($data['totalAddition']) }}</td></tr>
            <tr class="grand-total"><td>MODAL AKHIR ({{ $months[$data['month']] }} {{ $data['year'] }})</td><td class="amount">{{ $fmt($data['closingEquity']) }}</td></tr>
        </tbody>
    </table>

@include('reports.pdf._signature')
</body>
</html>
