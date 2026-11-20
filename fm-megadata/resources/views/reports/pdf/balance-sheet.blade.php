@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($money = fn ($v) => number_format(abs($v), 2, ',', '.'))
{{-- Nilai bersih diletakkan di kolom sisi normalnya; nilai berlawanan (mis. akumulasi penyusutan) pindah ke kolom seberang. --}}
@php($side = fn (float $v, string $natural) => ($v >= 0) === ($natural === 'D') ? 'D' : 'K')
@php($totalPasiva = $data['totalLiabilities'] + $data['totalEquity'])
@php($assetGroups = [
    'ASET LANCAR' => $data['assets']->where('category', 'aset_lancar'),
    'ASET TIDAK LANCAR' => $data['assets']->where('category', 'aset_tidak_lancar'),
])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Neraca &mdash; {{ $data['companyName'] }}</title>
    <style>
@include('reports.pdf._styles')
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $data['companyName'] }}</h1>
        <p><strong>LAPORAN POSISI KEUANGAN (NERACA)</strong></p>
        <p>Posisi per {{ \Carbon\Carbon::create($data['year'], $data['month'], 1)->endOfMonth()->format('d') }} {{ $months[$data['month']] }} {{ $data['year'] }}</p>
    </div>

    <table>
        <thead>
            <tr><th rowspan="2" class="center middle">Nama Akun</th><th colspan="2" class="center">Nominal</th></tr>
            <tr><th class="amount center">Debit</th><th class="amount center">Kredit</th></tr>
        </thead>
        <tbody>
            <tr class="section"><td colspan="3">AKTIVA</td></tr>
            @foreach ($assetGroups as $title => $rows)
                <tr class="section"><td colspan="3" class="indent1">{{ $title }}</td></tr>
                @forelse ($rows as $row)
                    <tr>
                        <td class="indent2"><span class="code">{{ $row->code }}</span> {{ $row->name }}</td>
                        <td class="amount">{{ $side($row->balance, 'D') === 'D' ? $money($row->balance) : '' }}</td>
                        <td class="amount">{{ $side($row->balance, 'D') === 'K' ? $money($row->balance) : '' }}</td>
                    </tr>
                @empty
                    <tr><td class="indent2 muted">Tidak ada saldo</td><td class="amount"></td><td class="amount"></td></tr>
                @endforelse
                @php($sum = (float) $rows->sum('balance'))
                <tr class="total-row">
                    <td class="indent1">Total {{ ucwords(strtolower($title)) }}</td>
                    <td class="amount">{{ $side($sum, 'D') === 'D' ? $money($sum) : '' }}</td>
                    <td class="amount">{{ $side($sum, 'D') === 'K' ? $money($sum) : '' }}</td>
                </tr>
            @endforeach
            <tr class="grand-total">
                <td>TOTAL AKTIVA</td>
                <td class="amount">{{ $side($data['totalAssets'], 'D') === 'D' ? $money($data['totalAssets']) : '' }}</td>
                <td class="amount">{{ $side($data['totalAssets'], 'D') === 'K' ? $money($data['totalAssets']) : '' }}</td>
            </tr>

            <tr class="section"><td colspan="3">PASIVA</td></tr>
            <tr class="section"><td colspan="3" class="indent1">HUTANG</td></tr>
            @forelse ($data['liabilities'] as $row)
                <tr>
                    <td class="indent2"><span class="code">{{ $row->code }}</span> {{ $row->name }}</td>
                    <td class="amount">{{ $side($row->balance, 'K') === 'D' ? $money($row->balance) : '' }}</td>
                    <td class="amount">{{ $side($row->balance, 'K') === 'K' ? $money($row->balance) : '' }}</td>
                </tr>
            @empty
                <tr><td class="indent2 muted">Tidak ada saldo</td><td class="amount"></td><td class="amount"></td></tr>
            @endforelse
            <tr class="total-row">
                <td class="indent1">Total Hutang</td>
                <td class="amount">{{ $side($data['totalLiabilities'], 'K') === 'D' ? $money($data['totalLiabilities']) : '' }}</td>
                <td class="amount">{{ $side($data['totalLiabilities'], 'K') === 'K' ? $money($data['totalLiabilities']) : '' }}</td>
            </tr>

            <tr class="section"><td colspan="3" class="indent1">EKUITAS</td></tr>
            @foreach ($data['equityAccounts'] as $row)
                <tr>
                    <td class="indent2"><span class="code">{{ $row->code }}</span> {{ $row->name }}</td>
                    <td class="amount">{{ $side($row->balance, 'K') === 'D' ? $money($row->balance) : '' }}</td>
                    <td class="amount">{{ $side($row->balance, 'K') === 'K' ? $money($row->balance) : '' }}</td>
                </tr>
            @endforeach
            <tr>
                <td class="indent2">Laba / Rugi Tahun Berjalan</td>
                <td class="amount">{{ $side($data['retainedEarnings'], 'K') === 'D' ? $money($data['retainedEarnings']) : '' }}</td>
                <td class="amount">{{ $side($data['retainedEarnings'], 'K') === 'K' ? $money($data['retainedEarnings']) : '' }}</td>
            </tr>
            <tr class="total-row">
                <td class="indent1">Total Ekuitas</td>
                <td class="amount">{{ $side($data['totalEquity'], 'K') === 'D' ? $money($data['totalEquity']) : '' }}</td>
                <td class="amount">{{ $side($data['totalEquity'], 'K') === 'K' ? $money($data['totalEquity']) : '' }}</td>
            </tr>
            <tr class="grand-total">
                <td>TOTAL PASIVA</td>
                <td class="amount">{{ $side($totalPasiva, 'K') === 'D' ? $money($totalPasiva) : '' }}</td>
                <td class="amount">{{ $side($totalPasiva, 'K') === 'K' ? $money($totalPasiva) : '' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="resume">
        <thead><tr><th colspan="2" class="center">RESUME AKHIR</th></tr></thead>
        <tbody>
            <tr><td>TOTAL AKTIVA</td><td class="amount">{{ number_format($data['totalAssets'], 2, ',', '.') }}</td></tr>
            <tr><td>TOTAL PASIVA</td><td class="amount">{{ number_format($totalPasiva, 2, ',', '.') }}</td></tr>
            <tr class="grand-total"><td>SELISIH</td><td class="amount {{ abs($data['totalAssets'] - $totalPasiva) < 0.005 ? 'positive' : 'negative' }}">{{ number_format($data['totalAssets'] - $totalPasiva, 2, ',', '.') }}</td></tr>
        </tbody>
    </table>

@include('reports.pdf._signature')
</body>
</html>
