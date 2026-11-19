{{-- Toast (gaya Sonner): pesan flash sesi tampil di kanan-bawah dan hilang otomatis.
     Dari JS: window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: '...' } })) --}}
@php
    $flashes = collect([
        ['success', session('status')],
        ['success', session('success')],
        ['error', session('error')],
    ])->filter(fn ($f) => filled($f[1]) && is_string($f[1]));
@endphp
<div class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-full max-w-sm flex-col gap-2 px-4 sm:px-0"
     role="region" aria-label="Notifikasi"
     x-data="{ items: [], push(e) { const id = Date.now() + Math.random(); this.items.push({ id, type: e.detail.type || 'success', message: e.detail.message }); setTimeout(() => this.items = this.items.filter(i => i.id !== id), 6000); } }"
     @toast.window="push($event)">
    @foreach ($flashes as [$type, $message])
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, {{ $type === 'error' ? 9000 : 6000 }})"
             x-show="show" x-transition.opacity.duration.200ms
             class="toast {{ $type === 'error' ? 'toast-error' : 'toast-success' }}"
             role="{{ $type === 'error' ? 'alert' : 'status' }}">
            <x-icon :name="$type === 'error' ? 'circle-alert' : 'circle-check'" class="mt-0.5 h-4 w-4 shrink-0 {{ $type === 'error' ? 'text-destructive' : 'text-success' }}" />
            <p class="flex-1 leading-snug">{{ $message }}</p>
            <button type="button" class="text-muted-foreground hover:text-foreground" @click="show = false" aria-label="Tutup"><x-icon name="x" /></button>
        </div>
    @endforeach
    <template x-for="item in items" :key="item.id">
        <div class="toast" :class="item.type === 'error' ? 'toast-error' : 'toast-success'" :role="item.type === 'error' ? 'alert' : 'status'">
            <p class="flex-1 leading-snug" x-text="item.message"></p>
            <button type="button" class="text-muted-foreground hover:text-foreground" @click="items = items.filter(i => i.id !== item.id)" aria-label="Tutup">&times;</button>
        </div>
    </template>
</div>
