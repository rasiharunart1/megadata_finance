{{-- Indikator langkah pendaftaran. $current: 1 = isi data, 2 = verifikasi email, 3 = persetujuan. --}}
@php
    $steps = [1 => 'Isi data', 2 => 'Verifikasi', 3 => 'Persetujuan'];
@endphp
<ol class="flex items-center gap-2 text-xs" aria-label="Langkah pendaftaran">
    @foreach ($steps as $number => $label)
        @php
            $done = $number < $current;
            $active = $number === $current;
        @endphp
        <li class="flex min-w-0 flex-1 items-center gap-2" @if ($active) aria-current="step" @endif>
            <span @class([
                'grid h-6 w-6 shrink-0 place-items-center rounded-full text-[11px] font-semibold tabular-nums',
                'bg-primary text-primary-foreground' => $active,
                'bg-success/15 text-success' => $done,
                'bg-muted text-muted-foreground' => ! $active && ! $done,
            ])>
                @if ($done)
                    <x-icon name="circle-check" class="h-3.5 w-3.5" />
                    <span class="sr-only">Selesai:</span>
                @else
                    {{ $number }}
                @endif
            </span>
            <span @class(['truncate', 'font-semibold text-foreground' => $active, 'text-muted-foreground' => ! $active])>{{ $label }}</span>
            @if (! $loop->last)
                <span class="hidden h-px flex-1 bg-border sm:block" aria-hidden="true"></span>
            @endif
        </li>
    @endforeach
</ol>
