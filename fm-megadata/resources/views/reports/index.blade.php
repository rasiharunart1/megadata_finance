@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Laporan'">
    <div class="space-y-6">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div>
                <h1 class="text-2xl font-bold text-brand-950">Laporan Keuangan</h1>
                <p class="text-sm text-slate-500 mt-1">Ringkasan posisi keuangan s.d. {{ $months[$month] }} {{ $year }}. Hanya jurnal approved.</p>
            </div>
        </div>

        {{-- Filter periode --}}
        <div class="card">
            <form method="GET" action="{{ route('reports.index') }}" class="sheet-toolbar">
                <div>
                    <label class="label" for="year">Tahun</label>
                    <input id="year" name="year" type="number" value="{{ $year }}" class="input w-24">
                </div>
                <div>
                    <label class="label" for="month">Sampai Bulan</label>
                    <select id="month" name="month" class="input w-36">
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected($month == $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary">Tampilkan</button>
                </div>
            </form>
        </div>

        {{-- Snapshot keuangan --}}
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Pendapatan YTD</p>
                <p class="text-lg font-bold text-emerald-600 font-mono tabular-nums mt-1.5">Rp {{ number_format($revenue, 0, ',', '.') }}</p>
            </div>
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Laba / Rugi Bersih YTD</p>
                <p class="text-lg font-bold {{ $netProfit >= 0 ? 'text-brand-700' : 'text-rose-600' }} font-mono tabular-nums mt-1.5">Rp {{ number_format($netProfit, 0, ',', '.') }}</p>
            </div>
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Total Aset</p>
                <p class="text-lg font-bold text-brand-700 font-mono tabular-nums mt-1.5">Rp {{ number_format($totalAssets, 0, ',', '.') }}</p>
            </div>
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Total Hutang</p>
                <p class="text-lg font-bold text-rose-600 font-mono tabular-nums mt-1.5">Rp {{ number_format($totalLiabilities, 0, ',', '.') }}</p>
            </div>
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Total Ekuitas</p>
                <p class="text-lg font-bold text-brand-700 font-mono tabular-nums mt-1.5">Rp {{ number_format($totalEquity, 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Navigasi laporan detail --}}
        <div class="card p-6 hover:shadow-md transition-shadow">
            <a href="{{ route('reports.worksheet') }}" class="block">
                <h3 class="font-bold text-brand-950">Kertas Kerja</h3>
                <p class="text-sm text-slate-500 mt-1">Neraca saldo, adjustment, saldo disesuaikan, LR &amp; Neraca dalam satu tabel.</p>
            </a>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('reports.income-statement', ['year' => $year, 'month' => $month]) }}" class="card hover:border-brand-500 transition-colors block">
                <h2 class="font-semibold text-brand-950">Laba Rugi</h2>
                <p class="text-sm text-slate-500 mt-1">Pendapatan, beban, dan laba bersih per periode dengan perbandingan YoY.</p>
            </a>
            <a href="{{ route('reports.balance-sheet', ['year' => $year, 'month' => $month]) }}" class="card hover:border-brand-500 transition-colors block">
                <h2 class="font-semibold text-brand-950">Neraca</h2>
                <p class="text-sm text-slate-500 mt-1">Posisi aset, hutang, dan ekuitas s.d. periode tertentu.</p>
            </a>
            <a href="{{ route('ledger.trial-balance') }}" class="card hover:border-brand-500 transition-colors block">
                <h2 class="font-semibold text-brand-950">Neraca Saldo</h2>
                <p class="text-sm text-slate-500 mt-1">Saldo semua akun riil untuk verifikasi balance.</p>
            </a>
        </div>
    </div>
</x-app-layout>
