@props(['id', 'title', 'icon', 'roles' => null])

<section id="{{ $id }}" class="card overflow-hidden scroll-mt-24">
    <div class="px-5 pt-5 pb-4 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                </span>
                <h2 class="text-lg font-bold text-brand-950">{{ $title }}</h2>
            </div>
            @if ($roles !== null && count($roles))
                <div class="flex items-center gap-1.5 shrink-0 flex-wrap justify-end">
                    @foreach ($roles as $r)
                        @php
                            $map = [
                                                            'super_admin' => 'bg-purple-100 text-purple-700 ring-purple-200',
                                                            'admin' => 'bg-sky-100 text-sky-700 ring-sky-200',
                                                            'operator' => 'bg-amber-100 text-amber-700 ring-amber-200',
                                                        ];
                                                        $labels = [
                                                            'super_admin' => 'Super Admin SaaS',
                                                            'admin' => 'Admin',
                                                            'operator' => 'Operator',
                                                        ];
                            $cls = $map[$r] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
                            $label = $labels[$r] ?? $r;
                        @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold ring-1 uppercase tracking-wide {{ $cls }}">{{ $label }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    <div class="px-5 py-5">
        {{ $slot }}
    </div>
</section>