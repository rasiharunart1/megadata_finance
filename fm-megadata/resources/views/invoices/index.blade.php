<x-app-layout title="Invoice">
    @php($money = fn ($v) => \App\Support\Money::format($v))
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h1 class="page-title">Invoice</h1>
                <p class="text-sm text-muted-foreground mt-0.5">Tagihan ke pelanggan. Setiap invoice otomatis membuat jurnal: Debit Piutang, Kredit akun per item.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('invoices.create') }}" class="btn-primary text-xs">+ Invoice Baru</a>
            @endif
        </div>

        <div class="card p-0 overflow-hidden">
            <form method="GET" action="{{ route('invoices.index') }}" class="sheet-toolbar flex gap-2 p-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor, pelanggan, nomor pesanan..." class="input !w-72">
                <button type="submit" class="btn-secondary">Cari</button>
            </form>
            <div class="sheet-scroll">
                <table class="table-fin table-stack">
                    <thead>
                        <tr>
                            <th class="text-left">Nomor Invoice</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Tagihan Kepada</th>
                            <th class="text-left">Nomor Pesanan</th>
                            <th class="text-right">Total</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr class="hover:bg-muted/70">
                                <td class="stack-title"><a href="{{ route('invoices.show', $invoice) }}" class="font-mono font-semibold text-primary hover:underline">{{ $invoice->invoice_no }}</a></td>
                                <td data-label="Tanggal">{{ \App\Support\IndoDate::format($invoice->invoice_date) }}</td>
                                <td data-label="Tagihan Kepada">{{ $invoice->customer_name }}</td>
                                <td data-label="Nomor Pesanan" class="font-mono text-xs">{{ $invoice->order_no ?? '-' }}</td>
                                <td data-label="Total" class="text-right font-mono">{{ $money($invoice->total) }}</td>
                                <td data-label="Status" class="text-center">
                                    @php($label = $invoice->statusLabel())
                                    <span class="{{ match ($label) { 'Disetujui' => 'badge-approved', 'Draft' => 'badge-draft', default => 'badge-rejected' } }}">{{ $label }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="stack-empty text-center text-muted-foreground py-10">Belum ada invoice.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        {{ $invoices->links() }}
    </div>
</x-app-layout>
