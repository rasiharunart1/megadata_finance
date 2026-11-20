@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($approver = $data['signatories']['approvers']->first())
@php($maker = $data['signatories']['makers']->first())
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
        <p>LAPORAN POSISI KEUANGAN (NERACA)</p>
        <p>Posisi per {{ $months[$data['month']] }} {{ $data['year'] }}</p>
    </div>

    @foreach ([
        ['ASET', $data['assets'], 'TOTAL ASET', $data['totalAssets'], 'Belum ada data.'],
        ['HUTANG', $data['liabilities'], 'TOTAL HUTANG', $data['totalLiabilities'], '-'],
    ] as [$title, $rows, $totalLabel, $total, $emptyText])
        <table>
            <tr class="section-title"><td colspan="5">{{ $title }}</td></tr>
            <tr><th>Akun</th><th class="amount">Saldo {{ $data['year'] }}</th><th class="amount">Selisih {{ $data['year'] - 1 }}</th><th class="amount">Perubahan</th><th class="fit">Catatan</th></tr>
            @forelse ($rows as $row)
                <tr>
                    <td><span class="code">{{ $row->code }}</span> {{ $row->name }}</td>
                    <td class="amount">{{ number_format($row->balance, 2, ',', '.') }}</td>
                    <td class="amount">{{ number_format($row->prev_balance, 2, ',', '.') }}</td>
                    <td class="amount">{{ $row->change >= 0 ? '+' : '' }}{{ number_format($row->change, 2, ',', '.') }}</td>
                    <td class="note">{{ $row->report_note }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="color: #94a3b8">{{ $emptyText }}</td></tr>
            @endforelse
            <tr class="total-row"><td>{{ $totalLabel }}</td><td class="amount">{{ number_format($total, 2, ',', '.') }}</td><td colspan="3"></td></tr>
        </table>
    @endforeach

    <table>
        <tr class="section-title"><td colspan="5">EKUITAS</td></tr>
        <tr><th>Akun</th><th class="amount">Saldo {{ $data['year'] }}</th><th class="amount">Selisih {{ $data['year'] - 1 }}</th><th class="amount">Perubahan</th><th class="fit">Catatan</th></tr>
        @forelse ($data['equityAccounts'] as $equity)
            <tr>
                <td><span class="code">{{ $equity->code }}</span> {{ $equity->name }}</td>
                <td class="amount">{{ number_format($equity->balance, 2, ',', '.') }}</td>
                <td class="amount">{{ number_format($equity->prev_balance, 2, ',', '.') }}</td>
                <td class="amount">{{ $equity->change >= 0 ? '+' : '' }}{{ number_format($equity->change, 2, ',', '.') }}</td>
                <td class="note">{{ $equity->report_note }}</td>
            </tr>
        @empty
            <tr><td colspan="5" style="color: #94a3b8">-</td></tr>
        @endforelse
        <tr><td>Laba / Rugi Tahun Berjalan</td><td class="amount">{{ number_format($data['retainedEarnings'], 2, ',', '.') }}</td><td colspan="3"></td></tr>
        <tr class="total-row"><td>TOTAL EKUITAS</td><td class="amount">{{ number_format($data['totalEquity'], 2, ',', '.') }}</td><td colspan="3"></td></tr>
    </table>

    <table class="sign">
        <tr>
            <td width="50%">
                Menyetujui,<br><br><br><br>
                <span class="name">{{ $approver?->name ?? '________________' }}</span><br>
                <span class="pos">{{ $approver?->position ?? '' }}</span>
            </td>
            <td width="50%">
                Dibuat oleh,<br><br><br><br>
                <span class="name">{{ $maker?->name ?? '________________' }}</span><br>
                <span class="pos">{{ $maker?->position ?? '' }}</span>
            </td>
        </tr>
        <tr><td colspan="2" style="text-align: center; color: #94a3b8; font-size: 9px; padding-top: 8px;">{{ $data['companyCity'] ? $data['companyCity'].', ' : '' }}{{ now()->translatedFormat('d F Y') }}</td></tr>
    </table>

    <p style="margin-top: 16px; font-size: 9px; color: #94a3b8;">
        Dicetak: {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved &middot; {{ $data['companyName'] }}
    </p>
</body>
</html>
