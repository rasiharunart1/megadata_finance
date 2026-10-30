@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $categoryLabels = [
        'aset' => 'Aset', 'hutang' => 'Hutang', 'ekuitas' => 'Ekuitas',
    ];
@endphp
<x-app-layout :title="'Neraca Saldo'">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-brand-950">Neraca Saldo</h1>
            <p class="text-sm text-slate-500 mt-1">Saldo kumulatif akun riil (aset, hutang, ekuitas) s.d. {{ $months[$month] }} {{ $year }}. Hanya jurnal approved.</p>
        </div>

        <div class="card">
            <form method="GET" action="{{ route('ledger.trial-balance') }}" class="sheet-toolbar">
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
                    <a href="{{ route('exports.trial-balance', ['year' => $year, 'month' => $month]) }}" class="btn-secondary">Export Excel</a>
                </div>
            </form>

            <div class="sheet-scroll">
            <table class="table-fin">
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
                        <tr>
                            <td class="rownum">{{ $loop->iteration }}</td>
                            <td class="font-mono text-brand-700">{{ $row->code }}</td>
                            <td>{{ $row->name }}</td>
                            <td><span class="text-slate-500">{{ $categoryLabels[$row->category] ?? $row->category }}</span></td>
                            <td class="num font-mono">{{ $row->debit > 0 ? number_format($row->debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->credit > 0 ? number_format($row->credit, 2, ',', '.') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-slate-400 py-8">Belum ada saldo. Input jurnal dulu.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="4" class="text-right">TOTAL</td>
                        <td class="num font-mono">{{ number_format($totalDebit, 2, ',', '.') }}</td>
                        <td class="num font-mono">{{ number_format($totalCredit, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $rows->count() }} akun</span>
                <span>&Sigma; Debit: {{ number_format($totalDebit, 2, ',', '.') }}</span>
                <span>&Sigma; Kredit: {{ number_format($totalCredit, 2, ',', '.') }}</span>
                @if (abs($totalDebit - $totalCredit) > 0.005)
                    <span class="text-rose-600 font-semibold">PERINGATAN: tidak balance!</span>
                @else
                    <span class="text-emerald-700 font-semibold">Balance</span>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
