{{-- Arus Kas metode langsung via Kode Arus Kas (template sheet "Laporan Arus Kas Bulanan/Tahunan") + rekonsiliasi. --}}
@php($r = $report)
<table class="table-fin" data-testid="cash-flow">
    <thead>
        <tr><th class="text-left">Kode</th><th class="text-left">Keterangan</th><th class="text-right num">Saldo</th></tr>
    </thead>
    <tbody>
        @foreach ($r['sections'] as $section)
            <tr class="group-head"><td colspan="3" class="font-semibold pt-4">{{ $section['label'] }}</td></tr>
            @foreach ($section['rows'] as $row)
                <tr>
                    <td class="font-mono text-xs">{{ $row['code'] }}</td>
                    <td class="indent">{{ $row['name'] }}</td>
                    <td class="text-right num font-mono">{{ $money($row['amount']) }}</td>
                </tr>
            @endforeach
            <tr class="subtotal font-semibold"><td></td><td>Total {{ $section['label'] }}</td><td class="text-right num font-mono">{{ $money($section['total']) }}</td></tr>
        @endforeach
        @if ($r['internal']['rows'] !== [])
            <tr class="group-head"><td colspan="3" class="font-semibold pt-4">Mutasi Internal Kas/Bank</td></tr>
            @foreach ($r['internal']['rows'] as $row)
                <tr>
                    <td class="font-mono text-xs">{{ $row['code'] }}</td>
                    <td class="indent">{{ $row['name'] }}</td>
                    <td class="text-right num font-mono">{{ $money($row['amount']) }}</td>
                </tr>
            @endforeach
        @endif
        <tr class="grand font-semibold"><td></td><td>Total Kenaikan/Penurunan Arus Kas</td><td class="text-right num font-mono" data-testid="net-change">{{ $money($r['netChange']) }}</td></tr>
        <tr><td></td><td>Saldo Kas &amp; Bank Awal</td><td class="text-right num font-mono" data-testid="opening-cash">{{ $money($r['openingCash']) }}</td></tr>
        <tr class="grand font-semibold"><td></td><td>Saldo Kas &amp; Bank Akhir</td><td class="text-right num font-mono" data-testid="closing-cash">{{ $money($r['closingCash']) }}</td></tr>
        <tr>
            <td></td>
            <td>Rekonsiliasi: saldo Kas &amp; Bank di Neraca</td>
            <td class="text-right num font-mono">
                {{ $money($r['ledgerCash']) }}
                @unless ($excel)
                    <span class="{{ $r['reconciled'] ? 'badge-approved status-ok' : 'badge-rejected status-bad' }}">{{ $r['reconciled'] ? 'COCOK' : 'TIDAK COCOK' }}</span>
                @endunless
            </td>
        </tr>
    </tbody>
</table>

@if (! $r['reconciled'] || ($r['uncodedLines']->isNotEmpty() && ! $excel))
    <div class="mt-4 text-sm">
        <p class="font-semibold {{ $r['reconciled'] ? '' : 'text-destructive' }}">
            @unless ($r['reconciled'])Selisih {{ $money($r['reconciliationDifference']) }}. @endunless
            Baris Kas/Bank tanpa Kode Arus Kas pada periode ini:
        </p>
        <table class="table-fin mt-2">
            <thead><tr><th class="text-left">Tanggal</th><th class="text-left">No. Voucher</th><th class="text-left">Akun</th><th class="text-left">Keterangan</th><th class="text-right num">Debet</th><th class="text-right num">Kredit</th></tr></thead>
            <tbody>
                @forelse ($r['uncodedLines'] as $line)
                    <tr>
                        <td>{{ \App\Support\IndoDate::format($line->journal->transaction_date) }}</td>
                        <td class="font-mono text-xs">@if (empty($links)){{ $line->journal->journal_no }}@else<a href="{{ route('journals.show', $line->journal_id) }}" class="text-primary hover:underline">{{ $line->journal->journal_no }}</a>@endif</td>
                        <td>{{ $line->account->code }} {{ $line->account->name }}</td>
                        <td>{{ $line->description ?: $line->journal->description }}</td>
                        <td class="text-right num font-mono">{{ (float) $line->debit > 0 ? $money($line->debit) : '' }}</td>
                        <td class="text-right num font-mono">{{ (float) $line->credit > 0 ? $money($line->credit) : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Tidak ada. Selisih berasal dari kode arus kas di baris non-kas atau data periode archived.</td></tr>
                @endforelse
            </tbody>
        </table>
        @unless ($excel)
            <p class="text-xs text-muted-foreground mt-1">Isi kodenya lewat Edit Jurnal, atau jalankan <code>php artisan finance:backfill-cash-flow-codes</code> untuk data lama.</p>
        @endunless
    </div>
@endif
