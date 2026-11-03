@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Laporan'">
    <div class="space-y-6">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div>
                <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Laporan Keuangan</h1>
                <p class="text-sm text-slate-500 mt-1">Ringkasan posisi keuangan s.d. {{ $months[$month] }} {{ $year }}. Hanya jurnal approved.</p>
            </div>
        </div>

        {{-- Filter periode --}}
        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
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
                <div>
                    <button type="submit" class="btn-primary">Tampilkan</button>
                </div>
            </form>
        </div>

        {{-- Snapshot keuangan --}}
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="card p-4">
                <p class="text-xs text-slate-500 uppercase tracking-wider font-semibold font-heading">Pendapatan YTD</p>
                <p class="text-lg font-bold text-emerald-600 font-mono tabular-nums mt-1.5">Rp {{ number_format($revenue, 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs text-slate-500 uppercase tracking-wider font-semibold font-heading">Laba / (Rugi) YTD</p>
                <p class="text-lg font-bold {{ $netProfit >= 0 ? 'text-brand-700' : 'text-rose-600' }} font-mono tabular-nums mt-1.5">Rp {{ number_format($netProfit, 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs text-slate-500 uppercase tracking-wider font-semibold font-heading">Total Aset</p>
                <p class="text-lg font-bold text-brand-950 font-mono tabular-nums mt-1.5">Rp {{ number_format($totalAssets, 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs text-slate-500 uppercase tracking-wider font-semibold font-heading">Total Hutang</p>
                <p class="text-lg font-bold text-rose-600 font-mono tabular-nums mt-1.5">Rp {{ number_format($totalLiabilities, 0, ',', '.') }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs text-slate-500 uppercase tracking-wider font-semibold font-heading">Total Ekuitas</p>
                <p class="text-lg font-bold text-brand-950 font-mono tabular-nums mt-1.5">Rp {{ number_format($totalEquity, 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Navigasi laporan detail: 4 kartu seimbang --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('reports.income-statement', ['year' => $year, 'month' => $month]) }}" class="card p-5 sm:p-6 hover:border-brand-500/80 transition-all block group">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 dark:bg-brand-950/40 dark:text-brand-300">L/R</span>
                    <span class="text-xs text-slate-400 group-hover:text-brand-600 transition-colors">&rarr;</span>
                </div>
                <h2 class="text-lg font-bold font-heading text-brand-950 tracking-tight group-hover:text-brand-600 transition-colors">Laporan Laba Rugi</h2>
                <p class="text-sm text-slate-500 mt-1">Pendapatan, beban pokok penjualan, beban operasional, dan laba bersih per periode dengan perbandingan tahun lalu (YoY).</p>
            </a>

            <a href="{{ route('reports.balance-sheet', ['year' => $year, 'month' => $month]) }}" class="card p-5 sm:p-6 hover:border-brand-500/80 transition-all block group">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">Posisi</span>
                    <span class="text-xs text-slate-400 group-hover:text-brand-600 transition-colors">&rarr;</span>
                </div>
                <h2 class="text-lg font-bold font-heading text-brand-950 tracking-tight group-hover:text-brand-600 transition-colors">Neraca Keuangan</h2>
                <p class="text-sm text-slate-500 mt-1">Posisi aset riil, kewajiban/hutang, dan ekuitas modal s.d. periode berjalan lengkap dengan validasi balance.</p>
            </a>

            <a href="{{ route('reports.worksheet', ['year' => $year, 'month' => $month]) }}" class="card p-5 sm:p-6 hover:border-brand-500/80 transition-all block group">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">10 Kolom</span>
                    <span class="text-xs text-slate-400 group-hover:text-brand-600 transition-colors">&rarr;</span>
                </div>
                <h2 class="text-lg font-bold font-heading text-brand-950 tracking-tight group-hover:text-brand-600 transition-colors">Kertas Kerja (Worksheet)</h2>
                <p class="text-sm text-slate-500 mt-1">Sintesis neraca saldo, jurnal adjustment, saldo disesuaikan, laba rugi, dan neraca lajur komprehensif dalam satu tabel.</p>
            </a>

            <a href="{{ route('ledger.trial-balance') }}" class="card p-5 sm:p-6 hover:border-brand-500/80 transition-all block group">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-300">Buku Besar</span>
                    <span class="text-xs text-slate-400 group-hover:text-brand-600 transition-colors">&rarr;</span>
                </div>
                <h2 class="text-lg font-bold font-heading text-brand-950 tracking-tight group-hover:text-brand-600 transition-colors">Neraca Saldo</h2>
                <p class="text-sm text-slate-500 mt-1">Daftar saldo debit dan kredit semua akun buku besar untuk memastikan integritas dan keseimbangan pembukuan.</p>
            </a>
        </div>
    </div>
</x-app-layout>
