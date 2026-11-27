{{-- Perubahan Modal (template sheet "Laporan Perubahan Modal"). Prive (kontra) bernilai negatif, tampil dalam kurung. --}}
@php($r = $report)
<table class="table-fin" data-testid="equity-changes">
    <thead>
        <tr><th class="text-left">Kode</th><th class="text-left">Nama Akun</th><th class="text-right num">Saldo</th></tr>
    </thead>
    <tbody>
        <tr class="group-head"><td colspan="3" class="font-semibold">Modal</td></tr>
        @foreach ($r['rows'] as $row)
            <tr>
                <td class="font-mono text-xs">{{ $row['code'] }}</td>
                <td class="indent">{{ $row['name'] }}@if (! empty($row['computed']) && ! $excel) <span class="text-xs text-muted-foreground">(dihitung sistem)</span>@endif</td>
                <td class="text-right num font-mono">{{ $money($row['amount']) }}</td>
            </tr>
        @endforeach
        <tr class="grand font-semibold"><td></td><td>Modal Akhir</td><td class="text-right num font-mono" data-testid="closing-equity">{{ $money($r['closingEquity']) }}</td></tr>
    </tbody>
</table>
