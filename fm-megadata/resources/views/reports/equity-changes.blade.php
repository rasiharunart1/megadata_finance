@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $fmt = fn ($v) => number_format($v, 2, ',', '.');
@endphp
<x-app-layout :title="'Perubahan Modal'">
    <div class="space-y-6">
        <div>
            <h1 class="page-title">Laporan Perubahan Modal</h1>
            <p class="text-sm text-muted-foreground mt-1">Periode 1 Januari – {{ $months[$month] }} {{ $year }}. Hanya jurnal approved. Modal akhir sama dengan total ekuitas di Neraca.</p>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('reports.equity-changes') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="label" for="year">Tahun</label>
                    <input id="year" name="year" type="number" value="{{ $year }}" class="input w-28 font-mono">
                </div>
                <div>
                    <label class="label" for="month">Sampai Bulan</label>
                    <select id="month" name="month" class="input w-40">
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected($month == $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Tampilkan</button>
                    <a href="{{ route('exports.equity-changes', ['year' => $year, 'month' => $month]) }}" class="btn-secondary">Export PDF</a>
                </div>
            </form>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-fin min-w-[500px]">
                    <thead>
                        <tr><th>Uraian</th><th class="num">Jumlah (Rp)</th></tr>
                    </thead>
                    <tbody>
                        <tr class="bg-muted font-semibold"><td>Modal Awal (1 Januari {{ $year }})</td><td class="num font-mono">{{ $fmt($openingEquity) }}</td></tr>
                        <tr><td class="pl-6">Penambahan: Laba / (Rugi) Netto</td><td class="num font-mono {{ $netProfit < 0 ? 'text-destructive' : '' }}">{{ $fmt($netProfit) }}</td></tr>
                        @if (abs($otherAdditions) > 0.005)
                            <tr><td class="pl-6">Penambahan / (Pengurangan) Modal Lainnya</td><td class="num font-mono">{{ $fmt($otherAdditions) }}</td></tr>
                        @endif
                        <tr><td class="pl-6">Pengurangan: Prive</td><td class="num font-mono">({{ $fmt($drawings) }})</td></tr>
                        <tr class="total-row"><td>Total Penambahan</td><td class="num font-mono">{{ $fmt($totalAddition) }}</td></tr>
                        <tr class="total-row"><td>MODAL AKHIR ({{ $months[$month] }} {{ $year }})</td><td class="num font-mono">{{ $fmt($closingEquity) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <p class="text-xs text-muted-foreground">
            Prive diambil dari akun ekuitas yang namanya memuat “prive”, “penarikan”, atau “pengambilan”. Akun ekuitas lain yang berubah dihitung sebagai penambahan modal lainnya.
        </p>
    </div>
</x-app-layout>
