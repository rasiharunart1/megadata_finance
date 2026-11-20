<x-app-layout :title="'Jurnal Baru'">
    <div class="space-y-6 max-w-6xl">
        <div>
            <h1 class="page-title">Jurnal Baru</h1>
            <p class="text-sm text-muted-foreground mt-1">Input transaksi double entry. Jurnal tersimpan sebagai draft menunggu approval.</p>
            @isset($copyFrom)
                <div class="card mt-3 p-3 border-l-4 border-brand-600 text-sm">
                    Jurnal koreksi untuk <a href="{{ route('journals.show', $copyFrom) }}" class="font-mono text-primary hover:underline">{{ $copyFrom->journal_no }}</a>.
                    Baris di bawah adalah salinan jurnal tersebut. Perbaiki akun atau nominalnya, lalu simpan.
                </div>
            @endisset
        </div>
        @include('journals.form')
    </div>
</x-app-layout>
