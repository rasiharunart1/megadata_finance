@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $categoryLabels = [
        'aset_lancar' => 'Aset Lancar', 'aset_tidak_lancar' => 'Aset Tidak Lancar', 'hutang' => 'Hutang', 'ekuitas' => 'Ekuitas',
    ];
@endphp
<x-app-layout :title="'Neraca Saldo'">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Neraca Saldo</h1>
            <p class="text-sm text-slate-500 mt-0.5">Saldo kumulatif akun riil (aset, hutang, ekuitas) s.d. {{ $months[$month] }} {{ $year }}. Hanya jurnal approved.</p>
        </div>

        <div class="card overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-card-border">
                <form method="GET" action="{{ route('ledger.trial-balance') }}" class="flex flex-wrap items-end gap-3">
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
                        <button type="submit" class="btn-primary text-xs">Tampilkan</button>
                        <a href="{{ route('exports.trial-balance', ['year' => $year, 'month' => $month]) }}" class="btn-secondary text-xs">Export Excel</a>
                    </div>
                </form>
            </div>

            <div class="sheet-scroll overflow-x-auto">
            <table class="table-fin min-w-[640px]">
                <thead>
                    <tr>
                        <th class="rownum">#</th>
                        <th>Kode</th>
                        <th>Akun</th>
                        <th>Kategori</th>
                        <th class="num">Debit</th>
                        <th class="num">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="rownum">{{ $loop->iteration }}</td>
                            <td class="font-mono font-semibold text-brand-700 text-xs">{{ $row->code }}</td>
                            <td class="text-slate-900">{{ $row->name }}</td>
                            <td><span class="text-xs text-slate-500">{{ $categoryLabels[$row->category] ?? $row->category }}</span></td>
                            <td class="num font-mono">{{ $row->debit > 0 ? number_format($row->debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->credit > 0 ? number_format($row->credit, 2, ',', '.') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-slate-400 py-8">Belum ada saldo. Input jurnal dulu.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="4" class="text-right text-xs uppercase tracking-wider font-bold">TOTAL</td>
                        <td class="num font-mono font-bold">{{ number_format($totalDebit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-bold">{{ number_format($totalCredit, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span><strong class="font-mono">{{ $rows->count() }}</strong> akun</span>
                <span>&Sigma; Debit: <strong class="font-mono">{{ number_format($totalDebit, 2, ',', '.') }}</strong></span>
                <span>&Sigma; Kredit: <strong class="font-mono">{{ number_format($totalCredit, 2, ',', '.') }}</strong></span>
                @if (abs($totalDebit - $totalCredit) > 0.005)
                    <span class="text-rose-600 font-semibold flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        PERINGATAN: tidak balance!
                    </span>
                @else
                    <span class="text-emerald-700 font-semibold flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Balance
                    </span>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
