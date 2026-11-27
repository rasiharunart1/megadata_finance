<x-app-layout title="Invoice Baru">
    <div class="space-y-6 max-w-6xl">
        <div>
            <h1 class="page-title">Invoice Baru</h1>
            <p class="text-sm text-muted-foreground mt-1">Nomor invoice dibuat otomatis (INV-TAHUN-BULAN-NNN). Menyimpan invoice sekaligus membuat jurnal INV berstatus draft yang perlu disetujui.</p>
        </div>
        @include('invoices._form')
    </div>
</x-app-layout>
