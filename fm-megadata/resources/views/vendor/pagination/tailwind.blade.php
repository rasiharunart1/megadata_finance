@if ($paginator->hasPages())
    {{-- Pagination (shadcn): ringkasan hasil + Sebelumnya / nomor halaman / Berikutnya --}}
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center justify-between gap-3 text-sm sm:flex-row">
        <p class="text-muted-foreground">
            @if ($paginator->firstItem())
                Menampilkan <span class="font-medium text-foreground">{{ $paginator->firstItem() }}</span>&ndash;<span class="font-medium text-foreground">{{ $paginator->lastItem() }}</span>
            @else
                {{ $paginator->count() }}
            @endif
            dari <span class="font-medium text-foreground">{{ $paginator->total() }}</span> data
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-outline btn-sm pointer-events-none opacity-50" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-outline btn-sm">Sebelumnya</a>
            @endif

            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-muted-foreground">&hellip;</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="btn-sm btn btn-icon border border-input bg-accent font-semibold" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="btn-ghost btn-sm btn-icon" aria-label="Ke halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-outline btn-sm">Berikutnya</a>
            @else
                <span class="btn-outline btn-sm pointer-events-none opacity-50" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
