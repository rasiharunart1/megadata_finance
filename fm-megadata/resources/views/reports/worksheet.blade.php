@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Kertas Kerja'">
    <div class="space-y-6">
        <div>
            <h1 class="page-title">Kertas Kerja (Worksheet)</h1>
            <p class="text-sm text-muted-foreground mt-1">
                Saldo Awal &rarr; Mutasi &rarr; Saldo Akhir &rarr; Neraca &amp; Laba Rugi.
                Mutasi memuat seluruh jurnal approved pada periode {{ $months[$month] }} {{ $year }}; klik kode akun untuk melihat rincian transaksinya.
            </p>
        </div>

        <div class="card overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-border">
                <form method="GET" action="{{ route('reports.worksheet') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="label" for="year">Tahun</label>
                        <input id="year" name="year" type="number" value="{{ $year }}" class="input w-28 font-mono">
                    </div>
                    <div>
                        <label class="label" for="month">Bulan</label>
                        <select id="month" name="month" class="input w-40">
                            @foreach ($months as $num => $name)
                                <option value="{{ $num }}" @selected($month == $num)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Tampilkan</button>
                        <a href="{{ route('exports.worksheet', ['year' => $year, 'month' => $month]) }}" class="btn-secondary">Export Excel</a>
                    </div>
                </form>

                <div class="mt-3 pt-2 text-xs border-t border-border/60 flex items-center gap-2">
                    @if ($period)
                        <span class="text-muted-foreground">Status periode:</span>
                        <span class="badge-{{ $period->status }}">{{ strtoupper($period->status) }}</span>
                    @else
                        <span class="text-amber-700 dark:text-amber-400 font-medium">Periode {{ $months[$month] }} {{ $year }} belum dibuat.</span>
                    @endif
                </div>
            </div>

            <x-unclosed-year-warning :carry="$carryForward" />

            <div class="overflow-x-auto sheet-scroll">
            <table class="table-fin min-w-[1100px]">
                <thead>
                    <tr>
                        <th rowspan="2" class="sticky-col text-left">Akun</th>
                        <th colspan="2" class="text-center border-l border-border">Saldo Awal</th>
                        <th colspan="2" class="text-center border-l border-border">Mutasi</th>
                        <th colspan="2" class="text-center border-l border-border">Saldo Akhir</th>
                        <th colspan="2" class="text-center border-l border-border">Neraca</th>
                        <th colspan="2" class="text-center border-l border-border">Laba Rugi</th>
                    </tr>
                    <tr>
                        <th class="num border-l border-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-border">Debit</th>
                        <th class="num">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="sticky-col whitespace-nowrap">@if ($row->id)<a href="{{ route('ledger.account', $row->id) }}" class="font-mono text-xs text-primary mr-1.5 font-medium hover:underline">{{ $row->code }}</a> @endif{{ $row->name }}</td>
                            <td class="num font-mono border-l border-border">{{ $row->open_debit > 0 ? number_format($row->open_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->open_credit > 0 ? number_format($row->open_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-border text-success font-medium">{{ $row->mut_debit > 0 ? number_format($row->mut_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono text-success font-medium">{{ $row->mut_credit > 0 ? number_format($row->mut_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-border">{{ $row->end_debit > 0 ? number_format($row->end_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->end_credit > 0 ? number_format($row->end_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-border">{{ $row->bs_debit > 0 ? number_format($row->bs_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->bs_credit > 0 ? number_format($row->bs_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-border">{{ $row->lr_debit > 0 ? number_format($row->lr_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->lr_credit > 0 ? number_format($row->lr_credit, 2, ',', '.') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted-foreground py-10">Belum ada data jurnal.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td class="sticky-col font-semibold">TOTAL</td>
                        <td class="num font-mono font-semibold border-l border-border">{{ number_format($totals->open_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold">{{ number_format($totals->open_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold border-l border-border">{{ number_format($totals->mut_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold">{{ number_format($totals->mut_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold border-l border-border">{{ number_format($totals->end_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold">{{ number_format($totals->end_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold border-l border-border">{{ number_format($totals->bs_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold">{{ number_format($totals->bs_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold border-l border-border">{{ number_format($totals->lr_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold">{{ number_format($totals->lr_credit, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row bg-surface-light/70 font-semibold">
                        <td class="sticky-col text-right font-semibold" colspan="7">LABA / (RUGI) BERSIH</td>
                        <td class="num font-mono border-l border-border font-semibold">{{ $netProfit < 0 ? number_format(abs($netProfit), 2, ',', '.') : '' }}</td>
                        <td class="num font-mono font-semibold">{{ $netProfit > 0 ? number_format($netProfit, 2, ',', '.') : '' }}</td>
                        <td class="num font-mono border-l border-border font-semibold">{{ $netProfit < 0 ? number_format(abs($netProfit), 2, ',', '.') : '' }}</td>
                        <td class="num font-mono font-semibold">{{ $netProfit > 0 ? number_format($netProfit, 2, ',', '.') : '' }}</td>
                    </tr>
                </tfoot>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $rows->count() }} akun terdaftar</span>
                <span>Net: <strong class="font-mono text-foreground">{{ $netProfit < 0 ? '(Rugi)' : 'Laba' }} Rp {{ number_format(abs($netProfit), 2, ',', '.') }}</strong></span>
            </div>
        </div>
    </div>
</x-app-layout>
