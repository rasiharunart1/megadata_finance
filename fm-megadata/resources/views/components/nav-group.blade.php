@props(['title', 'key', 'active' => false, 'default' => false])
@php
    $initial = ($active || $default) ? 'true' : 'false';
@endphp
{{-- Grup menu sidebar yang bisa dibuka/ditutup; status tersimpan per grup di localStorage.
     Grup yang berisi halaman aktif selalu terbuka. --}}
<div class="nav-group"
     x-data="{
        open: (() => {
            if ({{ $active ? 'true' : 'false' }}) { return true; }
            try {
                const saved = localStorage.getItem('nav:{{ $key }}');
                return saved === null ? {{ $initial }} : saved === '1';
            } catch (e) { return {{ $initial }}; }
        })()
     }"
     x-init="$watch('open', value => { try { localStorage.setItem('nav:{{ $key }}', value ? '1' : '0'); } catch (e) {} })">
    <button type="button" class="nav-group-btn" @click="open = !open" :aria-expanded="open.toString()" aria-controls="nav-{{ $key }}">
        <span>{{ $title }}</span>
        <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-150" :class="open ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    </button>
    <div id="nav-{{ $key }}" x-show="open" x-cloak x-transition.opacity.duration.150ms class="nav-group-items">
        {{ $slot }}
    </div>
</div>
