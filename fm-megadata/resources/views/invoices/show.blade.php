<x-app-layout :title="'Invoice '.$invoice->invoice_no">
    @php($money = fn ($v) => \App\Support\Money::format($v))
    @php($label = $invoice->statusLabel())
    <div class="space-y-6 max-w-5xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="page-title font-mono">{{ $invoice->invoice_no }}</h1>
                    <span class="{{ match ($label) { 'Disetujui' => 'badge-approved', 'Draft' => 'badge-draft', default => 'badge-rejected' } }}">{{ $label }}</span>
                </div>
                <p class="text-sm text-muted-foreground mt-1">{{ \App\Support\IndoDate::format($invoice->invoice_date) }} &middot; Tagihan kepada <span class="font-medium text-foreground">{{ $invoice->customer_name }}</span></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('invoices.pdf', $invoice) }}" class="btn-secondary text-xs">Cetak PDF</a>
                @if ($invoice->journal)
                    <a href="{{ route('journals.show', $invoice->journal) }}" class="btn-secondary text-xs">Lihat Jurnal {{ $invoice->journal->journal_no }}</a>
                @endif
                @if (auth()->user()->isAdmin() && ! $invoice->isCancelled())
                    @if ($editBlockedReason === null)
                        <a href="{{ route('invoices.edit', $invoice) }}" class="btn-secondary text-xs">Edit</a>
                    @endif
                    <form method="POST" action="{{ route('invoices.cancel', $invoice) }}" onsubmit="return confirm('Batalkan invoice {{ $invoice->invoice_no }}? Jurnal draft dihapus; jurnal yang sudah disetujui dibalik.');">
                        @csrf
                        <button type="submit" class="btn-danger text-xs">Batalkan</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($invoice->journal?->status === 'draft')
            <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
                Jurnal invoice masih <strong>draft</strong>: belum masuk laporan sampai disetujui di halaman Jurnal.
            </div>
        @endif

        <div class="card p-5 sm:p-6 grid gap-4 sm:grid-cols-3 text-sm">
            <div><p class="text-xs text-muted-foreground">Nomor Pesanan</p><p class="font-mono">{{ $invoice->order_no ?? '-' }}</p></div>
            <div><p class="text-xs text-muted-foreground">Akun Piutang</p><p>{{ $invoice->receivableAccount?->code }} {{ $invoice->receivableAccount?->name }}</p></div>
            <div><p class="text-xs text-muted-foreground">Dibuat oleh</p><p>{{ $invoice->creator?->name ?? '-' }}</p></div>
            @if ($invoice->customer_address)
                <div class="sm:col-span-3"><p class="text-xs text-muted-foreground">Alamat</p><p class="whitespace-pre-line">{{ $invoice->customer_address }}</p></div>
            @endif
        </div>

        <div class="card p-0 overflow-hidden">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="w-10">No.</th>
                        <th>Deskripsi Produk / Jasa</th>
                        <th class="text-right">Jumlah (Qty)</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Total Harga</th>
                        <th>Akun Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td>{{ $item->line_order }}</td>
                            <td>{{ $item->description }}</td>
                            <td class="text-right font-mono">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</td>
                            <td class="text-right font-mono">{{ $money($item->unit_price) }}</td>
                            <td class="text-right font-mono">{{ $money($item->amount) }}</td>
                            <td class="text-xs">{{ $item->account?->code }} {{ $item->account?->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t-2 border-border">
                        <td colspan="4" class="text-right">Total Akhir</td>
                        <td class="text-right font-mono">{{ $money($invoice->total) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($invoice->payments->isNotEmpty())
            <div class="card p-5">
                <h2 class="font-semibold text-sm mb-2">Bukti Kas Masuk yang merujuk invoice ini</h2>
                <ul class="text-sm space-y-1">
                    @foreach ($invoice->payments as $payment)
                        <li><a href="{{ route('journals.show', $payment) }}" class="font-mono text-primary hover:underline">{{ $payment->journal_no }}</a> &middot; {{ \App\Support\IndoDate::format($payment->transaction_date) }} &middot; {{ $money($payment->total_debit) }} ({{ $payment->status }})</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($invoice->notes)
            <div class="card p-5 text-sm whitespace-pre-line">{{ $invoice->notes }}</div>
        @endif
    </div>
</x-app-layout>
