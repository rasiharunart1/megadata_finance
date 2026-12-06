{{-- Dialog form generik (shadcn Dialog): header (judul + deskripsi + tutup) + slot konten.
     Buka via: <button x-data @click="$dispatch('open-modal', 'nama-modal')"> --}}
@props([
    'name',
    'title',
    'description' => null,
    'maxWidth' => '2xl',
    'show' => false,
])

<x-modal :name="$name" :maxWidth="$maxWidth" :show="$show">
    <div class="space-y-4 p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <div class="space-y-1">
                <h3 class="text-lg font-semibold leading-none tracking-tight">{{ $title }}</h3>
                @if ($description)
                    <p class="text-sm text-muted-foreground">{{ $description }}</p>
                @endif
            </div>
            <button type="button" x-data @click="$dispatch('close-modal', '{{ $name }}')" class="icon-btn -mr-2 -mt-1 h-8 w-8" aria-label="Tutup">
                <x-icon name="x" />
            </button>
        </div>
        {{ $slot }}
    </div>
</x-modal>
