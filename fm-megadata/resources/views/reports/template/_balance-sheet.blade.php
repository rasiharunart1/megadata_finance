{{-- Neraca (template sheet "Laporan Neraca") + status BALANCE / CEK ULANG. --}}
@php($r = $report)
<table class="table-fin" data-testid="balance-sheet">
    <thead>
        <tr>
            <th class="text-left">Kode</th><th class="text-left">Nama Akun</th><th class="text-right num">Saldo</th>
            <th class="text-right num">STATUS: <span class="{{ $r['balanced'] ? 'badge-approved status-ok' : 'badge-rejected status-bad' }}">{{ $r['balanced'] ? 'BALANCE' : 'CEK ULANG' }}</span></th>
        </tr>
    </thead>
    <tbody>
        @foreach ($r['assetGroups'] as $group)
            <tr class="group-head"><td colspan="4" class="font-semibold pt-4">{{ $group['label'] }}</td></tr>
            @foreach ($group['rows'] as $row)
                <tr>
                    <td class="font-mono text-xs">{{ $row['code'] }}</td>
                    <td class="indent">{{ $row['name'] }}@include('reports.template._row-notes')</td>
                    <td class="text-right num font-mono">{{ $money($row['amount']) }}</td><td></td>
                </tr>
            @endforeach
            <tr class="subtotal font-semibold"><td></td><td>Total {{ $group['label'] }}</td><td class="text-right num font-mono">{{ $money($group['total']) }}</td><td></td></tr>
        @endforeach
        <tr class="grand font-semibold"><td></td><td>Total Aktiva</td><td class="text-right num font-mono" data-testid="total-assets">{{ $money($r['totalAssets']) }}</td><td></td></tr>

        <tr class="group-head"><td colspan="4" class="font-semibold pt-4">{{ $r['liabilities']['label'] }}</td></tr>
        @foreach ($r['liabilities']['rows'] as $row)
            <tr>
                <td class="font-mono text-xs">{{ $row['code'] }}</td>
                <td class="indent">{{ $row['name'] }}@include('reports.template._row-notes')</td>
                <td class="text-right num font-mono">{{ $money($row['amount']) }}</td><td></td>
            </tr>
        @endforeach
        <tr class="subtotal font-semibold"><td></td><td>Total Hutang</td><td class="text-right num font-mono">{{ $money($r['totalLiabilities']) }}</td><td></td></tr>

        <tr class="group-head"><td colspan="4" class="font-semibold pt-4">{{ $r['equity']['label'] }}</td></tr>
        @foreach ($r['equity']['rows'] as $row)
            <tr>
                <td class="font-mono text-xs">{{ $row['code'] }}</td>
                <td class="indent">{{ $row['name'] }}@if (! empty($row['computed']) && ! $excel) <span class="text-xs text-muted-foreground">(dihitung sistem)</span>@endif @include('reports.template._row-notes')</td>
                <td class="text-right num font-mono">{{ $money($row['amount']) }}</td><td></td>
            </tr>
        @endforeach
        <tr class="subtotal font-semibold"><td></td><td>Total Ekuitas</td><td class="text-right num font-mono">{{ $money($r['totalEquity']) }}</td><td></td></tr>
        <tr class="grand font-semibold"><td></td><td>Total Hutang + Ekuitas</td><td class="text-right num font-mono" data-testid="total-liabilities-equity">{{ $money($r['totalLiabilitiesEquity']) }}</td><td></td></tr>
        @unless ($r['balanced'])
            <tr><td></td><td class="text-destructive">Selisih (Total Aktiva − Total Hutang + Ekuitas)</td><td class="text-right num font-mono text-destructive">{{ $money($r['difference']) }}</td><td></td></tr>
        @endunless
    </tbody>
</table>
@if (! $excel && $r['abnormalCount'] > 0)
    <p class="text-sm text-amber-700 mt-3">{{ $r['abnormalCount'] }} akun bersaldo tidak wajar (berlawanan dengan saldo normalnya). Periksa jurnalnya.</p>
@endif
@if (! $excel && ! $r['balanced'])
    <p class="text-sm text-destructive mt-3">Neraca tidak seimbang. Periksa halaman Saldo Awal dan jurnal yang belum seimbang.</p>
@endif
