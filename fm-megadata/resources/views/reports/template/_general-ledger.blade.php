{{-- Buku Besar per akun (template sheet "Buku Besar"). Saldo berjalan mengikuti saldo normal akun. --}}
@if (! $report)
    <p class="text-sm text-muted-foreground">Belum ada akun.</p>
@else
    @php($r = $report)
    <table class="table-fin" style="margin-bottom: 8px">
        <tr><td style="width: 18%">Nama Akun</td><td class="font-semibold">{{ $r['account']->name }}</td></tr>
        <tr><td>Kode Akun</td><td class="font-mono">{{ $r['account']->code }}</td></tr>
        <tr><td>Saldo Normal</td><td>{{ $r['account']->normal_balance === 'D' ? 'Debit' : 'Kredit' }}</td></tr>
        <tr><td>Saldo Awal</td><td class="font-mono" data-testid="ledger-opening">{{ $money($r['opening']) }}</td></tr>
    </table>
    <table class="table-fin" data-testid="general-ledger">
        <thead>
            <tr>
                <th class="text-left">Tanggal</th><th class="text-left">Bulan</th><th class="text-left">Keterangan</th>
                <th class="text-left">No. Voucher</th><th class="text-left">Nama Akun</th><th class="text-left">Kode AK</th>
                <th class="text-right num">Debet</th><th class="text-right num">Kredit</th><th class="text-right num">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($r['rows'] as $row)
                <tr>
                    <td class="whitespace-nowrap">{{ \App\Support\IndoDate::format($row['date']) }}</td>
                    <td>{{ $row['month'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="font-mono text-xs">@if (empty($links)){{ $row['voucher'] }}@else<a href="{{ route('journals.show', $row['journal_id']) }}" class="text-primary hover:underline">{{ $row['voucher'] }}</a>@endif</td>
                    <td>{{ $row['account_name'] }}</td>
                    <td class="font-mono text-xs">{{ $row['cash_flow_code'] }}</td>
                    <td class="text-right num font-mono">{{ bccomp($row['debit'], '0', 2) ? $money($row['debit']) : '' }}</td>
                    <td class="text-right num font-mono">{{ bccomp($row['credit'], '0', 2) ? $money($row['credit']) : '' }}</td>
                    <td class="text-right num font-mono">{{ $money($row['balance']) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-muted-foreground">Tidak ada transaksi pada rentang ini.</td></tr>
            @endforelse
            <tr class="grand font-semibold">
                <td colspan="6">Total &amp; Saldo Akhir</td>
                <td class="text-right num font-mono">{{ $money($r['totalDebit']) }}</td>
                <td class="text-right num font-mono">{{ $money($r['totalCredit']) }}</td>
                <td class="text-right num font-mono" data-testid="ledger-closing">{{ $money($r['closing']) }}</td>
            </tr>
        </tbody>
    </table>
@endif
