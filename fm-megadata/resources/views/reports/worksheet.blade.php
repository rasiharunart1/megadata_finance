@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Kertas Kerja'">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-brand-950">Kertas Kerja (Worksheet)</h1>
            <p class="text-sm text-slate-500 mt-1">
                Neraca saldo -> adjustment -> saldo disesuaikan -> Laba Rugi & Neraca.
                Kolom adjustment hanya jurnal tipe <strong>Adjustment</strong> berstatus approved pada periode {{ $months[$month] }} {{ $year }}.
            </p>
        </div>

        <div class="card">
            <form method="GET" action="{{ route('reports.worksheet') }}" class="sheet-toolbar">
                <div>
                    <label class="label" for="year">Tahun</label>
                    <input id="year" name="year" type="number" value="{{ $year }}" class="input w-24">
                </div>
                <div>
                    <label class="label" for="month">Bulan</label>
                    <select id="month" name="month" class="input w-36">
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected($month == $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary">Tampilkan</button>
                    <a href="{{ route('exports.worksheet', ['year' => $year, 'month' => $month]) }}" class="btn-secondary">Export Excel</a>
                </div>
            </form>
            @if ($period)
                <p class="text-[11px] text-[#5A6A80] px-3 py-1.5">Status periode: <span class="badge-{{ $period->status }}">{{ strtoupper($period->status) }}</span></p>
            @else
                <p class="text-[11px] text-amber-700 px-3 py-1.5">Periode {{ $months[$month] }} {{ $year }} belum dibuat.</p>
            @endif

            <div class="sheet-scroll">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th rowspan="2" class="sticky-col text-left">Akun</th>
                        <th colspan="2" class="text-center border-l">Neraca Saldo</th>
                        <th colspan="2" class="text-center border-l">Adjustment</th>
                        <th colspan="2" class="text-center border-l">Saldo Disesuaikan</th>
                        <th colspan="2" class="text-center border-l">Laba Rugi</th>
                        <th colspan="2" class="text-center border-l">Neraca</th>
                    </tr>
                    <tr>
                        <th class="num border-l">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num border-l">Debit</th>
                        <th class="num">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="sticky-col whitespace-nowrap"><span class="font-mono text-[11px] text-slate-500">{{ $row->code }}</span> {{ $row->name }}</td>
                            <td class="num font-mono border-l">{{ $row->tb_debit > 0 ? number_format($row->tb_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->tb_credit > 0 ? number_format($row->tb_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l text-emerald-700">{{ $row->adj_debit > 0 ? number_format($row->adj_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono text-emerald-700">{{ $row->adj_credit > 0 ? number_format($row->adj_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l">{{ $row->adj_final_debit > 0 ? number_format($row->adj_final_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->adj_final_credit > 0 ? number_format($row->adj_final_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l">{{ $row->lr_debit > 0 ? number_format($row->lr_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->lr_credit > 0 ? number_format($row->lr_credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono border-l">{{ $row->adj_final_debit > 0 && ! $row->is_nominal ? number_format($row->adj_final_debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->adj_final_credit > 0 && ! $row->is_nominal ? number_format($row->adj_final_credit, 2, ',', '.') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-slate-400 py-8">Belum ada data jurnal.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td class="sticky-col">TOTAL</td>
                        <td class="num font-mono border-l">{{ number_format($totals->tb_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono">{{ number_format($totals->tb_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono border-l">{{ number_format($totals->adj_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono">{{ number_format($totals->adj_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono border-l">{{ number_format($totals->adj_final_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono">{{ number_format($totals->adj_final_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono border-l">{{ number_format($totals->lr_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono">{{ number_format($totals->lr_credit, 2, ',', '.') }}</td>
                        <td class="num font-mono border-l">{{ number_format($totals->adj_final_debit, 2, ',', '.') }}</td>
                        <td class="num font-mono">{{ number_format($totals->adj_final_credit, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td class="sticky-col" colspan="7" style="text-align:right">LABA / (RUGI) BERSIH</td>
                        <td class="num font-mono border-l">{{ $netProfit < 0 ? number_format(abs($netProfit), 2, ',', '.') : '' }}</td>
                        <td class="num font-mono">{{ $netProfit > 0 ? number_format($netProfit, 2, ',', '.') : '' }}</td>
                        <td class="num font-mono border-l">{{ $netProfit < 0 ? number_format(abs($netProfit), 2, ',', '.') : '' }}</td>
                        <td class="num font-mono">{{ $netProfit > 0 ? number_format($netProfit, 2, ',', '.') : '' }}</td>
                    </tr>
                </tfoot>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $rows->count() }} akun</span>
                <span>Net: {{ $netProfit < 0 ? '(Rugi)' : 'Laba' }} Rp {{ number_format(abs($netProfit), 2, ',', '.') }}</span>
            </div>
        </div>
    </div>
</x-app-layout>
