@php($months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
@php($approver = $data['signatories']['approvers']->first())
@php($maker = $data['signatories']['makers']->first())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Neraca</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { font-size: 16px; margin: 0; color: #0f172a; }
        .header p { margin: 2px 0; font-size: 11px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        td, th { padding: 3px 6px; }
        th { text-align: left; font-size: 9px; color: #64748b; border-bottom: 1px solid #cbd5e1; }
        .section-title { font-weight: bold; background: #f1f5f9; }
        .amount { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        .total-row { border-top: 1px solid #cbd5e1; font-weight: bold; background: #f8fafc; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 9px; color: #475569; }
        .note { font-size: 8px; color: #94a3b8; }
        .two-col { display: table; width: 100%; }
        .col { display: table-cell; width: 48%; vertical-align: top; }
        .col:first-child { padding-right: 4%; }
        .sign { margin-top: 28px; width: 100%; }
        .sign td { text-align: center; vertical-align: top; padding-top: 4px; }
        .sign .name { font-weight: bold; margin-top: 42px; }
        .sign .pos { font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>FM MEGADATA</h1>
        <p>LAPORAN POSISI KEUANGAN (NERACA)</p>
        <p>Posisi per {{ $months[$data['month']] }} {{ $data['year'] }}@if($data['version'] === 'bumdes'){{ ' — VERSI BUMDes' }}@endif</p>
    </div>

    <div class="two-col">
        <div class="col">
            <table>
                <tr class="section-title"><td colspan="5">ASET</td></tr>
                <tr><th>Akun</th><th class="amount">Saldo {{ $data['year'] }}</th><th class="amount">Selisih {{ $data['year'] - 1 }}</th><th class="amount">Perubahan</th><th>Catatan</th></tr>
                @forelse ($data['assets'] as $asset)
                    <tr>
                        <td><span class="code">{{ $asset->code }}</span> {{ $asset->name }}</td>
                        <td class="amount">{{ number_format($asset->balance, 2, ',', '.') }}</td>
                        <td class="amount">{{ number_format($asset->prev_balance, 2, ',', '.') }}</td>
                        <td class="amount">{{ $asset->change >= 0 ? '+' : '' }}{{ number_format($asset->change, 2, ',', '.') }}</td>
                        <td class="note">{{ $asset->report_note ?? $asset->bumdes_note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color: #94a3b8">Belum ada data.</td></tr>
                @endforelse
                <tr class="total-row"><td>TOTAL ASET</td><td class="amount">{{ number_format($data['totalAssets'], 2, ',', '.') }}</td><td colspan="3"></td></tr>
            </table>
        </div>
        <div class="col">
            <table>
                <tr class="section-title"><td colspan="5">HUTANG</td></tr>
                <tr><th>Akun</th><th class="amount">Saldo {{ $data['year'] }}</th><th class="amount">Selisih {{ $data['year'] - 1 }}</th><th class="amount">Perubahan</th><th>Catatan</th></tr>
                @forelse ($data['liabilities'] as $liability)
                    <tr>
                        <td><span class="code">{{ $liability->code }}</span> {{ $liability->name }}</td>
                        <td class="amount">{{ number_format($liability->balance, 2, ',', '.') }}</td>
                        <td class="amount">{{ number_format($liability->prev_balance, 2, ',', '.') }}</td>
                        <td class="amount">{{ $liability->change >= 0 ? '+' : '' }}{{ number_format($liability->change, 2, ',', '.') }}</td>
                        <td class="note">{{ $liability->report_note ?? $liability->bumdes_note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color: #94a3b8">-</td></tr>
                @endforelse
                <tr class="total-row"><td>TOTAL HUTANG</td><td class="amount">{{ number_format($data['totalLiabilities'], 2, ',', '.') }}</td><td colspan="3"></td></tr>
            </table>
            <table>
                <tr class="section-title"><td colspan="5">EKUITAS</td></tr>
                @forelse ($data['equityAccounts'] as $equity)
                    <tr>
                        <td><span class="code">{{ $equity->code }}</span> {{ $equity->name }}</td>
                        <td class="amount">{{ number_format($equity->balance, 2, ',', '.') }}</td>
                        <td class="amount">{{ number_format($equity->prev_balance, 2, ',', '.') }}</td>
                        <td class="amount">{{ $equity->change >= 0 ? '+' : '' }}{{ number_format($equity->change, 2, ',', '.') }}</td>
                        <td class="note">{{ $equity->report_note ?? $equity->bumdes_note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color: #94a3b8">-</td></tr>
                @endforelse
                <tr><td>Laba / Rugi Tahun Berjalan</td><td class="amount">{{ number_format($data['retainedEarnings'], 2, ',', '.') }}</td><td colspan="3"></td></tr>
                <tr class="total-row"><td>TOTAL EKUITAS</td><td class="amount">{{ number_format($data['totalEquity'], 2, ',', '.') }}</td><td colspan="3"></td></tr>
            </table>
        </div>
    </div>

    @if ($data['version'] === 'bumdes' && $data['bumdesAdjustments']->isNotEmpty())
        <table>
            <tr class="section-title"><td colspan="4">PENYESUAIAN BUMDes</td></tr>
            <tr><th>Kode</th><th>Nama Akun</th><th class="amount">Nilai Penyesuaian</th><th>Catatan</th></tr>
            @foreach ($data['bumdesAdjustments'] as $adj)
                <tr>
                    <td class="code">{{ $adj->account?->code }}</td>
                    <td>{{ $adj->account?->name }}</td>
                    <td class="amount">{{ number_format((float) $adj->adjustment, 2, ',', '.') }}</td>
                    <td class="note">{{ $adj->note }}</td>
                </tr>
            @endforeach
        </table>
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

    <p style="margin-top: 16px; font-size: 9px; color: #94a3b8;">
        Dicetak: {{ now()->format('d/m/Y H:i') }} &middot; Sumber: jurnal berstatus approved &middot; FM Megadata Accounting System
    </p>
</body>
</html>
