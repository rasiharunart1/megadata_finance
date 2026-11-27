@php($money = fn ($v) => \App\Support\Money::format($v))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_no }}</title>
    <style>
        @page { margin: 40px 44px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #000; }
        .head td { border: 0; vertical-align: top; padding: 0; }
        .company { font-size: 16px; font-weight: bold; }
        .doc-title { font-size: 24px; font-weight: bold; text-align: right; letter-spacing: 2px; }
        .meta td { border: 0; padding: 2px 0; }
        .meta .label { text-align: right; padding-right: 8px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        .items th, .items td { border: 1px solid #000; padding: 5px 6px; }
        .items th { background: #eee; text-align: left; }
        .num { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; }
        .muted { color: #444; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td style="width: 60%">
                <div class="company">{{ $tenant?->brandName() ?? '' }}</div>
                @if ($tenant?->address)<div class="muted">{{ $tenant->address }}</div>@endif
                @if ($tenant?->city)<div class="muted">{{ $tenant->city }}</div>@endif
            </td>
            <td><div class="doc-title">INVOICE</div></td>
        </tr>
    </table>

    <table class="head" style="margin-top: 28px">
        <tr>
            <td style="width: 55%">
                <div style="font-weight: bold">TAGIHAN KEPADA:</div>
                <div style="font-size: 12px">{{ $invoice->customer_name }}</div>
                @if ($invoice->customer_address)<div class="muted">{!! nl2br(e($invoice->customer_address)) !!}</div>@endif
            </td>
            <td>
                <table class="meta">
                    <tr><td class="label">Nomor Invoice:</td><td>{{ $invoice->invoice_no }}</td></tr>
                    @if ($invoice->order_no)<tr><td class="label">Nomor Pesanan:</td><td>{{ $invoice->order_no }}</td></tr>@endif
                    <tr><td class="label">Tanggal:</td><td>{{ \App\Support\IndoDate::format($invoice->invoice_date) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items" style="margin-top: 24px">
        <thead>
            <tr>
                <th style="width: 5%">No.</th>
                <th>Deskripsi Produk / Jasa</th>
                <th class="num" style="width: 12%">Jumlah (Qty)</th>
                <th class="num" style="width: 18%">Harga Satuan</th>
                <th class="num" style="width: 18%">Total Harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->line_order }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</td>
                    <td class="num">{{ $money($item->unit_price) }}</td>
                    <td class="num">{{ $money($item->amount) }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="4" class="num">Total Akhir:</td>
                <td class="num">{{ $money($invoice->total) }}</td>
            </tr>
        </tbody>
    </table>
    <p style="margin-top: 10px"><strong>Terbilang:</strong> {{ \App\Support\Terbilang::rupiah($invoice->total) }}</p>
    @if ($invoice->isCancelled())
        <p style="margin-top: 16px; font-size: 16px; font-weight: bold">DIBATALKAN</p>
    @endif
    @if ($invoice->notes)
        <p class="muted" style="margin-top: 16px">{!! nl2br(e($invoice->notes)) !!}</p>
    @endif
</body>
</html>
