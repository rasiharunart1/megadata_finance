@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($money = fn ($v) => number_format(abs($v), 2, ',', '.'))
@php($totalExpense = $data['cogs'] + $data['opex'] + $data['otherExpense'])
@php($groups = [
    ['PENDAPATAN USAHA', 'pendapatan', 'K', $data['revenue'], 'Total Pendapatan Usaha'],
    ['HARGA POKOK PENJUALAN', 'biaya_produksi', 'D', $data['cogs'], 'Total Harga Pokok Penjualan'],
    ['BEBAN OPERASIONAL', 'biaya_operasional', 'D', $data['opex'], 'Total Beban Operasional'],
    ['PENDAPATAN LAIN-LAIN', 'pendapatan_lain', 'K', $data['otherIncome'], 'Total Pendapatan Lain-lain'],
    ['BEBAN LAIN-LAIN', 'beban_lain', 'D', $data['otherExpense'], 'Total Beban Lain-lain'],
])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laba Rugi &mdash; {{ $data['companyName'] }}</title>
    <style>
@include('reports.pdf._styles')
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $data['companyName'] }}</h1>
        <p><strong>LAPORAN LABA RUGI</strong></p>
        <p>Untuk periode 1 Januari {{ $data['year'] }} s/d {{ \Carbon\Carbon::create($data['year'], $data['month'], 1)->endOfMonth()->format('d') }} {{ $months[$data['month']] }} {{ $data['year'] }}</p>
    </div>

    <table>
        <thead>
            <tr><th rowspan="2" class="center middle">Nama Akun</th><th colspan="2" class="center">Nominal</th></tr>
            <tr><th class="amount center">Debit</th><th class="amount center">Kredit</th></tr>
        </thead>
        <tbody>
            @foreach ($groups as [$title, $category, $side, $total, $totalLabel])
                <tr class="section"><td colspan="3">{{ $title }}</td></tr>
                @forelse ($data['details'][$category] as $line)
                    <tr>
                        <td class="indent1"><span class="code">{{ $line['code'] }}</span> {{ $line['name'] }}</td>
                        <td class="amount">{{ $side === 'D' ? $money($line['amount']) : '' }}</td>
                        <td class="amount">{{ $side === 'K' ? $money($line['amount']) : '' }}</td>
                    </tr>
                @empty
                    <tr><td class="indent1 muted">Tidak ada transaksi</td><td class="amount"></td><td class="amount"></td></tr>
                @endforelse
                <tr class="total-row">
                    <td class="indent1">{{ $totalLabel }}</td>
                    <td class="amount">{{ $side === 'D' ? $money($total) : '' }}</td>
                    <td class="amount">{{ $side === 'K' ? $money($total) : '' }}</td>
                </tr>
            @endforeach
            <tr class="grand-total"><td>TOTAL BEBAN</td><td class="amount">{{ $money($totalExpense) }}</td><td class="amount"></td></tr>
        </tbody>
    </table>

    <table class="resume">
        <thead><tr><th colspan="2" class="center">RESUME AKHIR</th></tr></thead>
        <tbody>
            <tr><td>TOTAL PENDAPATAN</td><td class="amount">{{ number_format($data['revenue'] + $data['otherIncome'], 2, ',', '.') }}</td></tr>
            <tr><td>TOTAL BEBAN</td><td class="amount">{{ number_format($totalExpense, 2, ',', '.') }}</td></tr>
            <tr class="grand-total"><td>{{ $data['netProfit'] >= 0 ? 'LABA' : 'RUGI' }} BERJALAN</td><td class="amount {{ $data['netProfit'] >= 0 ? 'positive' : 'negative' }}">{{ number_format($data['netProfit'], 2, ',', '.') }}</td></tr>
        </tbody>
    </table>

    @if (abs($data['profitReconciliation']) > 0.005)
        <p style="font-size: 9px; color: #94a3b8; margin: 4px 0 0;">
            Catatan: laba bersih kumulatif sejak awal buku adalah {{ number_format($data['netProfitCumulative'], 2, ',', '.') }}. Selisih {{ number_format(abs($data['profitReconciliation']), 2, ',', '.') }} terhadap laba berjalan berasal dari jurnal periode buku sebelum tahun berjalan. Angka kumulatif dipakai di Neraca sebagai laba ditahan.
        </p>
    @endif

@include('reports.pdf._signature')
</body>
</html>
