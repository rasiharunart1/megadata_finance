{{-- Proyeksi kas 3 bulan (rata-rata bergerak; perkiraan, hanya tampilan web). Dipindah dari halaman Arus Kas lama. --}}
@php
    $months = \App\Support\IndoDate::MONTHS;
    $fmt = fn (float $n) => \App\Support\Money::format(sprintf('%.2f', $n));
    $safety = $projection['safety_threshold'];
@endphp
        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-border">
                <h2 class="font-semibold text-foreground">Proyeksi Kas 3 Bulan</h2>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Rata-rata bergerak 3 bulan terakhir: kas masuk {{ $fmt($projection['average_receipts']) }}, kas keluar {{ $fmt($projection['average_payments']) }} per bulan.
                    Ambang aman (2 bulan pengeluaran): {{ $fmt($safety) }}. Proyeksi hanya perkiraan dan tidak memuat piutang/utang yang belum dibayar.
                </p>
            </div>
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="text-left">Bulan</th>
                            <th class="num">Kas Awal</th>
                            <th class="num">Kas Masuk</th>
                            <th class="num">Kas Keluar</th>
                            <th class="num">Bersih</th>
                            <th class="num">Kas Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($projection['history'] as $row)
                            <tr>
                                <td>{{ $months[$row['month']] }} {{ $row['year'] }} <span class="text-xs text-muted-foreground">aktual</span></td>
                                <td class="num font-mono">{{ $fmt($row['closing'] - $row['net']) }}</td>
                                <td class="num font-mono">{{ $fmt($row['receipts']) }}</td>
                                <td class="num font-mono">{{ $fmt($row['payments']) }}</td>
                                <td class="num font-mono">{{ $fmt($row['net']) }}</td>
                                <td class="num font-mono">{{ $fmt($row['closing']) }}</td>
                            </tr>
                        @endforeach
                        @foreach ($projection['forecast'] as $row)
                            <tr class="bg-amber-50/40 dark:bg-transparent">
                                <td>{{ $months[$row['month']] }} {{ $row['year'] }} <span class="text-xs text-amber-600">proyeksi</span></td>
                                <td class="num font-mono">{{ $fmt($row['opening']) }}</td>
                                <td class="num font-mono">{{ $fmt($row['receipts']) }}</td>
                                <td class="num font-mono">{{ $fmt($row['payments']) }}</td>
                                <td class="num font-mono">{{ $fmt($row['net']) }}</td>
                                <td class="num font-mono font-semibold {{ $row['closing'] < $safety ? 'text-destructive' : '' }}">
                                    {{ $fmt($row['closing']) }}
                                    @if ($row['closing'] < $safety)
                                        <span class="text-xs">di bawah ambang</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
