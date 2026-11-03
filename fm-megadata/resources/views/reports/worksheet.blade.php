@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Kertas Kerja'">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Kertas Kerja (Worksheet)</h1>
            <p class="text-sm text-slate-500 mt-1">
                Neraca Saldo &rarr; Adjustment &rarr; Saldo Disesuaikan &rarr; Laba Rugi &amp; Neraca.
                Kolom adjustment hanya jurnal tipe <strong>Adjustment</strong> berstatus approved pada periode {{ $months[$month] }} {{ $year }}.
            </p>
        </div>

        <div class="card overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-card-border">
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

                <div class="mt-3 pt-2 text-xs border-t border-card-border/60 flex items-center gap-2">
                    @if ($period)
                        <span class="text-slate-500">Status periode:</span>
                        <span class="badge-{{ $period->status }}">{{ strtoupper($period->status) }}</span>
                    @else
                        <span class="text-amber-700 dark:text-amber-400 font-medium">Periode {{ $months[$month] }} {{ $year }} belum dibuat.</span>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto sheet-scroll">
            <table class="table-fin min-w-[960px]">
                <thead>
                    <tr>
                        <th rowspan="2" class="sticky-col text-left font-heading">Akun</th>
                        <th colspan="2" class="text-center border-l border-card-border font-heading">Neraca Saldo</th>
                        <th colspan="2" class="text-center border-l border-card-border font-heading">Adjustment</th>
                        <th colspan="2" class="text-center border-l border-card-border font-heading">Saldo Disesuaikan</th>
                        <th colspan="2" class="text-center border-l border-card-border font-heading">Laba Rugi</th>
                        <th colspan="2" class="text-center border-l border-card-border font-heading">Neraca</th>
                    </tr>
                    <tr>
                        <th class="num border-l border-card-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-card-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-card-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-card-border">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l border-card-border">Debit</th>
                        <th class="num">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="sticky-col whitespace-nowrap"><span class="font-mono text-xs text-brand-700 mr-1.5 font-medium">{{ $row->code }}</span> {{ $row->name }}</td>
                            <td class="num font-mono border-l border-card-border">{{ $row->tb_debit > 0 ? number_format($row->tb_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->tb_credit > 0 ? number_format($row->tb_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-card-border text-emerald-600 font-medium">{{ $row->adj_debit > 0 ? number_format($row->adj_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono text-emerald-600 font-medium">{{ $row->adj_credit > 0 ? number_format($row->adj_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-card-border">{{ $row->adj_final_debit > 0 ? number_format($row->adj_final_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->adj_final_credit > 0 ? number_format($row->adj_final_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-card-border">{{ $row->lr_debit > 0 ? number_format($row->lr_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->lr_credit > 0 ? number_format($row->lr_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l border-card-border">{{ $row->adj_final_debit > 0 && ! $row->is_nominal ? number_format($row->adj_final_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->adj_final_credit > 0 && ! $row->is_nominal ? number_format($row->adj_final_credit, 2, ',', '.') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-slate-400 py-10">Belum ada data jurnal.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td class="sticky-col font-bold">TOTAL</td>
                        <td class="num font-mono font-bold border-l border-card-border">{{ number_format($totals->tb_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold">{{ number_format($totals->tb_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold border-l border-card-border">{{ number_format($totals->adj_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold">{{ number_format($totals->adj_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold border-l border-card-border">{{ number_format($totals->adj_final_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold">{{ number_format($totals->adj_final_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold border-l border-card-border">{{ number_format($totals->lr_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold">{{ number_format($totals->lr_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold border-l border-card-border">{{ number_format($totals->adj_final_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold">{{ number_format($totals->adj_final_credit, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row bg-surface-light/70 font-semibold">
                        <td class="sticky-col text-right font-heading font-bold" colspan="7">LABA / (RUGI) BERSIH</td>
                        <td class="num font-mono border-l border-card-border font-bold">{{ $netProfit < 0 ? number_format(abs($netProfit), 2, ',', '.') : '' }}</td>
                        <td class="num font-mono font-bold">{{ $netProfit > 0 ? number_format($netProfit, 2, ',', '.') : '' }}</td>
                        <td class="num font-mono border-l border-card-border font-bold">{{ $netProfit < 0 ? number_format(abs($netProfit), 2, ',', '.') : '' }}</td>
                        <td class="num font-mono font-bold">{{ $netProfit > 0 ? number_format($netProfit, 2, ',', '.') : '' }}</td>
                    </tr>
                </tfoot>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $rows->count() }} akun terdaftar</span>
                <span>Net: <strong class="font-mono text-brand-950">{{ $netProfit < 0 ? '(Rugi)' : 'Laba' }} Rp {{ number_format(abs($netProfit), 2, ',', '.') }}</strong></span>
            </div>
        </div>
    </div>
</x-app-layout>
