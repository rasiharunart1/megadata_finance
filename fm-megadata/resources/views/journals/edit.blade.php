<x-app-layout :title="'Edit Jurnal'">
    <div class="space-y-6 max-w-6xl">
        <div>
            <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Edit Jurnal <span class="font-mono text-xl">{{ $journal->journal_no }}</span></h1>
            <p class="text-sm text-slate-500 mt-1">Jurnal draft bisa diedit. Setelah approved, gunakan reversal untuk koreksi.</p>
        </div>
        @include('journals.form')
    </div>
</x-app-layout>
