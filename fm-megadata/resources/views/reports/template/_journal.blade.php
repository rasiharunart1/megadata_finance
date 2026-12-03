{{-- Jurnal Transaksi (template sheet "Jurnal Transaksi"): satu baris per baris jurnal + cek BALANCE global (K1). --}}
@php($r = $report)
<p class="text-sm mb-3" data-testid="journal-balance">
    Status:
    <span class="{{ $r['balanced'] ? 'badge-approved status-ok' : 'badge-rejected status-bad' }}">{{ $r['balanced'] ? 'BALANCE' : 'CEK ULANG' }}</span>
    <span class="ml-2">Total Debet {{ $money($r['totalDebit']) }} &middot; Total Kredit {{ $money($r['totalCredit']) }}</span>
    @unless ($r['balanced'])
        <span class="ml-2 text-destructive">Selisih {{ $money($r['difference']) }}</span>
    @endunless
</p>
<table class="table-fin" data-testid="journal-transactions">
    <thead>
        <tr>
            <th class="text-left">Tanggal</th>
            <th class="text-center">Bulan</th>
            <th class="text-left">Keterangan</th>
            <th class="text-left">No. Voucher</th>
            <th class="text-left">Tipe Akun</th>
            <th class="text-left">No. Akun</th>
            <th class="text-left">Nama Akun</th>
            <th class="text-right num">Debet</th>
            <th class="text-right num">Kredit</th>
            <th class="text-left">Kode Arus Kas</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($r['rows'] as $row)
            <tr>
                <td class="whitespace-nowrap">{{ $excel ? $row['date']->format('Y-m-d') : \App\Support\IndoDate::format($row['date']) }}</td>
                <td class="text-center">{{ $row['month'] }}</td>
                <td>{{ $row['description'] }}</td>
                <td class="font-mono text-xs whitespace-nowrap">@if (empty($links)){{ $row['voucher'] }}@else<a href="{{ route('journals.show', $row['journal_id']) }}" class="text-primary hover:underline">{{ $row['voucher'] }}</a>@endif</td>
                <td>{{ $row['account_type'] }}</td>
                <td class="font-mono text-xs">{{ $row['account_code'] }}</td>
                <td>{{ $row['account_name'] }}</td>
                <td class="text-right num font-mono">{{ bccomp($row['debit'], '0', 2) ? $money($row['debit']) : ($excel ? 0 : '') }}</td>
                <td class="text-right num font-mono">{{ bccomp($row['credit'], '0', 2) ? $money($row['credit']) : ($excel ? 0 : '') }}</td>
                <td class="font-mono text-xs">{{ $row['cash_flow_code'] }}@if (! $excel && $row['needs_code']) <span class="text-destructive">Isi Kode Arus Kas</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="10" class="text-muted-foreground">Tidak ada jurnal approved pada periode ini.</td></tr>
        @endforelse
        <tr class="grand font-semibold">
            <td colspan="7">Total</td>
            <td class="text-right num font-mono">{{ $money($r['totalDebit']) }}</td>
            <td class="text-right num font-mono">{{ $money($r['totalCredit']) }}</td>
            <td></td>
        </tr>
    </tbody>
</table>
