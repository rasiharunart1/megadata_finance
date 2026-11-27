{{-- Laba Rugi (template sheet "Laba Rugi Bulanan/Tahunan"). Akun kontra bernilai negatif dan tampil dalam kurung. --}}
@php($r = $report)
<table class="table-fin" data-testid="income-statement">
    <thead>
        <tr><th class="text-left">Kode</th><th class="text-left">Nama Akun</th><th class="text-right num">Saldo</th></tr>
    </thead>
    <tbody>
        @php($section = function (string $key) use ($r) { return $r['groups'][$key]; })
        @foreach (['pendapatan', 'biaya_produksi', 'biaya_operasional'] as $key)
            @php($group = $section($key))
            @continue(! $group['visible'])
            <tr class="group-head"><td colspan="3" class="font-semibold pt-4">{{ $group['label'] }}</td></tr>
            @foreach ($group['rows'] as $row)
                <tr>
                    <td class="font-mono text-xs">{{ $row['code'] }}</td>
                    <td class="indent">{{ $row['name'] }}@if ($row['contra'] && ! $excel) <span class="text-xs text-muted-foreground">(pengurang)</span>@endif @include('reports.template._row-notes')</td>
                    <td class="text-right num font-mono">{{ $money($row['amount']) }}</td>
                </tr>
            @endforeach
            <tr class="subtotal font-semibold"><td></td><td>Total {{ $group['label'] }}</td><td class="text-right num font-mono">{{ $money($group['total']) }}</td></tr>
        @endforeach
        <tr class="grand font-semibold"><td></td><td>Laba Operasional</td><td class="text-right num font-mono" data-testid="operating-profit">{{ $money($r['operatingProfit']) }}</td></tr>

        @foreach (['pendapatan_lain', 'beban_lain'] as $key)
            @php($group = $section($key))
            @continue(! $group['visible'])
            <tr class="group-head"><td colspan="3" class="font-semibold pt-4">{{ $group['label'] }}</td></tr>
            @foreach ($group['rows'] as $row)
                <tr>
                    <td class="font-mono text-xs">{{ $row['code'] }}</td>
                    <td class="indent">{{ $row['name'] }}</td>
                    <td class="text-right num font-mono">{{ $money($row['amount']) }}</td>
                </tr>
            @endforeach
            <tr class="subtotal font-semibold"><td></td><td>Total {{ $group['label'] }}</td><td class="text-right num font-mono">{{ $money($group['total']) }}</td></tr>
        @endforeach
        <tr class="grand font-semibold"><td></td><td>Laba/Rugi Bersih</td><td class="text-right num font-mono" data-testid="net-profit">{{ $money($r['netProfit']) }}</td></tr>
    </tbody>
</table>
