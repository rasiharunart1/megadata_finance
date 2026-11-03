@props(['caption' => null])

<div {{ $attributes->merge(['class' => 'my-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/40 overflow-hidden']) }}>
    @if ($caption)
        <p class="px-4 pt-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-[#8B99AC]">{{ $caption }}</p>
    @endif
    <div class="mermaid px-4 pb-4 text-[13px] leading-relaxed">{!! $slot !!}</div>
</div>