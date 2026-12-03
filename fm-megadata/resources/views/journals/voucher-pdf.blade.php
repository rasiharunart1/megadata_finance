@php
    $money = fn ($v) => \App\Support\Money::format($v, withSymbol: false);
    $voucher = $journal->voucherType();
    $titles = ['BKM' => 'BUKTI KAS MASUK', 'BKK' => 'BUKTI KAS KELUAR', 'AJP' => 'AYAT JURNAL PENYESUAIAN', 'INV' => 'JURNAL INVOICE', 'JU' => 'BUKTI JURNAL UMUM'];
    $isCash = in_array($voucher, ['BKM', 'BKK'], true);
    // BKM: rincian = baris kredit (sumber dana); BKK: baris debit (pengeluaran). Baris kas header tidak diulang.
    $detailSide = $voucher === 'BKM' ? 'credit' : 'debit';
    $details = $isCash
        ? $journal->lines->reject(fn ($l) => $l->id === $cashLine?->id)->values()
        : $journal->lines->values();
    $total = $isCash ? $details->sum(fn ($l) => (float) $l->{$detailSide}) : (float) $journal->total_debit;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $journal->journal_no }}</title>
    <style>
        @page { margin: 36px 44px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #000; }
        table { width: 100%; border-collapse: collapse; }
        .head td { border: 0; padding: 0; vertical-align: top; }
        .company { text-align: right; font-size: 14px; font-weight: bold; }
        .title { text-align: center; font-size: 16px; font-weight: bold; margin: 18px 0 14px; letter-spacing: 1px; }
        .meta td { border: 0; padding: 3px 0; }
        .meta .label { width: 22%; }
        .rows th, .rows td { border: 1px solid #000; padding: 5px 6px; }
        .rows th { background: #eee; text-align: left; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; }
        .sign td { border: 0; text-align: center; padding-top: 4px; }
        .muted { color: #444; font-size: 10px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td></td>
            <td class="company">
                {{ $tenant?->brandName() ?? '' }}
                @if ($tenant?->city)<div style="font-size: 11px; font-weight: normal">{{ $tenant->city }}</div>@endif
            </td>
        </tr>
    </table>

    <div class="title">{{ $titles[$voucher] ?? 'BUKTI JURNAL' }}</div>

    <table class="meta">
        <tr>
            <td class="label">Nomor Voucher :</td><td>{{ $journal->journal_no }}</td>
            <td class="label">Tanggal :</td><td>{{ \App\Support\IndoDate::format($journal->transaction_date) }}</td>
        </tr>
        @if ($isCash)
            <tr>
                <td class="label">{{ $voucher === 'BKK' ? 'Dibayarkan Kepada :' : 'Pembayaran dari :' }}</td><td>{{ $journal->counterparty ?? '-' }}</td>
                <td class="label">{{ $voucher === 'BKK' ? 'Dibayar dari :' : 'Diterima di :' }}</td><td>{{ $cashLine?->account->name ?? '-' }}@if ($cashLine?->cashFlowCode) ({{ $cashLine->cashFlowCode->code }})@endif</td>
            </tr>
            <tr>
                <td class="label">Nomor Invoice :</td><td>{{ $journal->invoice?->invoice_no ?? '-' }}</td>
                <td></td><td></td>
            </tr>
        @elseif ($voucher === 'AJP')
            <tr>
                <td class="label">Dibayarkan Kepada :</td><td>{{ $journal->counterparty ?? '-' }}</td>
                <td class="label">Nomor Invoice :</td><td>{{ $journal->invoice?->invoice_no ?? '-' }}</td>
            </tr>
        @elseif ($journal->counterparty)
            <tr><td class="label">Pihak :</td><td colspan="3">{{ $journal->counterparty }}</td></tr>
        @endif
        @if ($journal->description)
            <tr><td class="label">Keterangan :</td><td colspan="3">{{ $journal->description }}</td></tr>
        @endif
    </table>

    <table class="rows" style="margin-top: 14px">
        @if ($isCash)
            <thead><tr><th style="width: 6%">No.</th><th>Keterangan</th><th class="num" style="width: 26%">Jumlah (Rp)</th></tr></thead>
            <tbody>
                @foreach ($details as $i => $line)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $line->description ?: ($journal->description ?: $line->account->name) }} <span class="muted">({{ $line->account->code }} {{ $line->account->name }})</span></td>
                        <td class="num">{{ $money($line->{$detailSide}) }}</td>
                    </tr>
                @endforeach
                <tr class="total"><td colspan="2" class="num">Total</td><td class="num">{{ $money($total) }}</td></tr>
            </tbody>
        @else
            <thead><tr><th style="width: 6%">No.</th><th>Keterangan</th><th class="num" style="width: 20%">Debit (Rp)</th><th class="num" style="width: 20%">Kredit (Rp)</th></tr></thead>
            <tbody>
                @foreach ($details as $i => $line)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $line->description ?: $line->account->name }} <span class="muted">({{ $line->account->code }} {{ $line->account->name }}@if ($line->cashFlowCode) · {{ $line->cashFlowCode->code }}@endif)</span></td>
                        <td class="num">{{ (float) $line->debit > 0 ? $money($line->debit) : '' }}</td>
                        <td class="num">{{ (float) $line->credit > 0 ? $money($line->credit) : '' }}</td>
                    </tr>
                @endforeach
                <tr class="total"><td colspan="2" class="num">Total</td><td class="num">{{ $money($journal->total_debit) }}</td><td class="num">{{ $money($journal->total_credit) }}</td></tr>
            </tbody>
        @endif
    </table>

    <p style="margin-top: 10px"><strong>Terbilang :</strong> {{ \App\Support\Terbilang::rupiah($total) }}</p>
    @if ($journal->status !== 'approved')
        <p class="muted">Status jurnal: {{ $journal->status }} (belum masuk laporan).</p>
    @endif

    <table class="sign" style="margin-top: 36px">
        <tr><td style="width: 50%">Dibuat Oleh,</td><td>{{ $voucher === 'JU' ? 'Disetujui Oleh,' : 'Diterima Oleh,' }}</td></tr>
        <tr><td style="padding-top: 56px">( {{ $journal->creator?->name ?? '_________________' }} )</td><td style="padding-top: 56px">( {{ $voucher === 'AJP' || $voucher === 'JU' ? ($journal->approver?->name ?? '_________________') : '_________________' }} )</td></tr>
    </table>
</body>
</html>
