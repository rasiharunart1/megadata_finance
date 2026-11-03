{{-- Modal form generik: header (judul + close) + slot konten.
     Buka via: <button x-data @click="$dispatch('open-modal', 'nama-modal')"> --}}
@props([
    'name',
    'title',
    'maxWidth' => '2xl',
])

<x-modal :name="$name" :maxWidth="$maxWidth">
    <div class="p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-card-border">
            <h3 class="text-base sm:text-lg font-heading font-bold text-brand-950 tracking-tight">{{ $title }}</h3>
            <button type="button" x-data @click="$dispatch('close-modal', '{{ $name }}')" class="btn-secondary !p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        {{ $slot }}
    </div>
</x-modal>
