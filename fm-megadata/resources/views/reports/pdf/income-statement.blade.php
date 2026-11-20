@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($approver = $data['signatories']['approvers']->first())
@php($maker = $data['signatories']['makers']->first())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laba Rugi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; margin-bottom: 24px; }
        .header h1 { font-size: 16px; margin: 0; color: #0f172a; }
        .header p { margin: 2px 0; font-size: 11px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 5px 8px; }
        .section { background: #f1f5f9; font-weight: bold; }
        .amount { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        .total-row { border-top: 1px solid #cbd5e1; font-weight: bold; }
        .grand-total { border-top: 2px solid #0f172a; background: #f1f5f9; font-weight: bold; font-size: 13px; }
        .negative { color: #dc2626; }
        .positive { color: #059669; }
        .sign { margin-top: 28px; width: 100%; }
        .sign td { text-align: center; vertical-align: top; padding-top: 4px; }
        .sign .name { font-weight: bold; margin-top: 42px; }
        .sign .pos { font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('brand.name') }}</h1>
        <p>LAPORAN LABA RUGI</p>
        <p>Untuk periode yang berakhir {{ $months[$data['month']] }} {{ $data['year'] }}</p>
    </div>

    <table>
        <tr class="section"><td colspan="2">PENDAPATAN USAHA</td></tr>
        @foreach ($data['details']['pendapatan'] as $line)
            <tr><td style="padding-left: 40px; font-size: 10px; color: #475569;">{{ $line['code'] }} {{ $line['name'] }}</td><td class="amount" style="font-size: 10px;">{{ number_format($line['amount'], 2, ',', '.') }}</td></tr>
        @endforeach
        <tr><td style="padding-left: 24px">Total Pendapatan</td><td class="amount">{{ number_format($data['revenue'], 2, ',', '.') }}</td></tr>
        <tr class="section"><td colspan="2">HARGA POKOK PENJUALAN</td></tr>
        @foreach ($data['details']['biaya_produksi'] as $line)
            <tr><td style="padding-left: 40px; font-size: 10px; color: #475569;">{{ $line['code'] }} {{ $line['name'] }}</td><td class="amount" style="font-size: 10px;">({{ number_format($line['amount'], 2, ',', '.') }})</td></tr>
        @endforeach
        <tr><td style="padding-left: 24px">Total Biaya Produksi</td><td class="amount">({{ number_format($data['cogs'], 2, ',', '.') }})</td></tr>
        <tr class="total-row"><td>LABA KOTOR</td><td class="amount">{{ number_format($data['grossProfit'], 2, ',', '.') }}</td></tr>
        <tr class="section"><td colspan="2">BEBAN OPERASIONAL</td></tr>
        @foreach ($data['details']['biaya_operasional'] as $line)
            <tr><td style="padding-left: 40px; font-size: 10px; color: #475569;">{{ $line['code'] }} {{ $line['name'] }}</td><td class="amount" style="font-size: 10px;">({{ number_format($line['amount'], 2, ',', '.') }})</td></tr>
        @endforeach
        <tr><td style="padding-left: 24px">Total Beban Operasional</td><td class="amount">({{ number_format($data['opex'], 2, ',', '.') }})</td></tr>
        <tr class="total-row"><td>LABA OPERASI</td><td class="amount">{{ number_format($data['operatingProfit'], 2, ',', '.') }}</td></tr>
        <tr class="section"><td colspan="2">PENDAPATAN & BEBAN LAIN</td></tr>
        <tr><td style="padding-left: 24px">Pendapatan Lain-lain</td><td class="amount">{{ number_format($data['otherIncome'], 2, ',', '.') }}</td></tr>
        @foreach ($data['details']['pendapatan_lain'] as $line)
            <tr><td style="padding-left: 40px; font-size: 10px; color: #475569;">{{ $line['code'] }} {{ $line['name'] }}</td><td class="amount" style="font-size: 10px;">{{ number_format($line['amount'], 2, ',', '.') }}</td></tr>
        @endforeach
        <tr><td style="padding-left: 24px">Beban Lain-lain</td><td class="amount">({{ number_format($data['otherExpense'], 2, ',', '.') }})</td></tr>
        @foreach ($data['details']['beban_lain'] as $line)
            <tr><td style="padding-left: 40px; font-size: 10px; color: #475569;">{{ $line['code'] }} {{ $line['name'] }}</td><td class="amount" style="font-size: 10px;">({{ number_format($line['amount'], 2, ',', '.') }})</td></tr>
        @endforeach
        <tr class="grand-total">
            <td>LABA / RUGI BERSIH (YTD {{ $data['year'] }})</td>
            <td class="amount {{ $data['netProfit'] >= 0 ? 'positive' : 'negative' }}">{{ number_format($data['netProfit'], 2, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="padding-left: 24px; color: #64748b;">Laba Bersih Kumulatif (awal buku s.d. {{ $months[$data['month']] }} {{ $data['year'] }}) &dagger;</td>
            <td class="amount" style="color: #64748b;">{{ number_format($data['netProfitCumulative'], 2, ',', '.') }}</td>
        </tr>
    </table>

    @if (abs($data['profitReconciliation']) > 0.005)
        <p style="font-size: 9px; color: #94a3b8; margin: 4px 0 0;">
            &dagger; Selisih {{ number_format(abs($data['profitReconciliation']), 2, ',', '.') }} antara kedua definisi berasal dari jurnal periode buku sebelum tahun berjalan (belum termasuk YTD). Angka kumulatif dipakai di Neraca sebagai laba ditahan.
        </p>
    @endif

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
        <tr><td colspan="2" style="text-align: center; color: #94a3b8; font-size: 9px; padding-top: 8px;">Banyumas, {{ now()->translatedFormat('d F Y') }}</td></tr>
    </table>

    <p style="margin-top: 32px; font-size: 10px; color: #94a3b8;">
        Dicetak: {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved &middot; {{ config('brand.name') }}
    </p>
</body>
</html>
