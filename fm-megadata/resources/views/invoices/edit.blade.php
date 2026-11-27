<x-app-layout :title="'Edit '.$invoice->invoice_no">
    <div class="space-y-6 max-w-6xl">
        <div>
            <h1 class="page-title">Edit Invoice <span class="font-mono text-xl">{{ $invoice->invoice_no }}</span></h1>
            <p class="text-sm text-muted-foreground mt-1">Perubahan langsung menyinkronkan jurnal {{ $invoice->journal?->journal_no }}. Tanggal harus tetap di bulan yang sama.</p>
        </div>
        @include('invoices._form')
    </div>
</x-app-layout>
