<x-app-layout :title="'Jurnal Baru'">
    <div class="space-y-6 max-w-6xl">
        <div>
            <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Jurnal Baru</h1>
            <p class="text-sm text-slate-500 mt-1">Input transaksi double entry. Jurnal tersimpan sebagai draft menunggu approval.</p>
        </div>
        @include('journals.form')
    </div>
</x-app-layout>
