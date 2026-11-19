@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $fmt = fn (float $n) => number_format($n, 2, ',', '.');
    $safety = $projection['safety_threshold'];
@endphp
<x-app-layout :title="'Arus Kas'">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Laporan Arus Kas</h1>
            <p class="text-sm text-slate-500 mt-1">
                Metode langsung dari jurnal approved pada akun kas/bank periode {{ $months[$month] }} {{ $year }}.
                Aktivitas ditentukan dari akun lawan: aset tidak lancar = investasi, ekuitas = pendanaan, selainnya = operasi.
            </p>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('reports.cash-flow') }}" class="flex flex-wrap items-end gap-3">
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
                <button type="submit" class="btn-primary">Tampilkan</button>
            </form>
        </div>

        @if ($report['cash_accounts']->isEmpty())
            <div class="card border-l-4 border-amber-500 text-sm text-amber-700 p-4">
                Belum ada akun kas/bank. Tandai akun kas/bank di <a href="{{ route('accounts.index') }}" class="underline font-medium">Chart of Accounts</a> (centang "Akun kas / bank") agar arus kas terhitung.
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-4"><p class="text-xs uppercase tracking-wide text-slate-500">Kas Awal</p><p class="font-mono text-lg font-semibold text-brand-950 mt-1">{{ $fmt($report['opening']) }}</p></div>
            <div class="card p-4"><p class="text-xs uppercase tracking-wide text-slate-500">Kas Masuk</p><p class="font-mono text-lg font-semibold text-emerald-600 mt-1">{{ $fmt($report['receipts']) }}</p></div>
            <div class="card p-4"><p class="text-xs uppercase tracking-wide text-slate-500">Kas Keluar</p><p class="font-mono text-lg font-semibold text-rose-600 mt-1">{{ $fmt($report['payments']) }}</p></div>
            <div class="card p-4"><p class="text-xs uppercase tracking-wide text-slate-500">Kas Akhir</p><p class="font-mono text-lg font-semibold text-brand-950 mt-1">{{ $fmt($report['closing']) }}</p></div>
        </div>

        <div class="card overflow-hidden">
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="text-left font-heading">Keterangan</th>
                            <th class="num font-heading">Kas Masuk</th>
                            <th class="num font-heading">Kas Keluar</th>
                            <th class="num font-heading">Bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="bg-slate-50 font-medium">
                            <td colspan="3" class="text-right text-xs uppercase tracking-wider text-slate-500 font-semibold">Saldo Kas Awal</td>
                            <td class="num font-mono font-semibold">{{ $fmt($report['opening']) }}</td>
                        </tr>
                        @foreach ($report['activities'] as $activity)
                            <tr class="bg-surface-light/70">
                                <td colspan="4" class="font-heading font-semibold text-brand-950">{{ $activity['label'] }}</td>
                            </tr>
                            @forelse ($activity['lines'] as $line)
                                <tr>
                                    <td class="pl-8"><a href="{{ route('ledger.account', $line['account_id']) }}" class="font-mono text-xs text-brand-700 hover:underline mr-1.5">{{ $line['code'] }}</a>{{ $line['name'] }}</td>
                                    <td class="num font-mono">{{ $line['flow'] > 0 ? $fmt($line['flow']) : '' }}</td>
                                    <td class="num font-mono">{{ $line['flow'] < 0 ? $fmt(abs($line['flow'])) : '' }}</td>
                                    <td class="num font-mono">{{ $fmt($line['flow']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="pl-8 text-slate-400 text-xs">Tidak ada arus kas.</td></tr>
                            @endforelse
                            <tr class="font-semibold">
                                <td class="pl-8">Arus kas bersih {{ strtolower($activity['label']) }}</td>
                                <td class="num font-mono">{{ $fmt($activity['receipts']) }}</td>
                                <td class="num font-mono">{{ $fmt($activity['payments']) }}</td>
                                <td class="num font-mono">{{ $fmt($activity['net']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td>KENAIKAN / (PENURUNAN) KAS BERSIH</td>
                            <td class="num font-mono">{{ $fmt($report['receipts']) }}</td>
                            <td class="num font-mono">{{ $fmt($report['payments']) }}</td>
                            <td class="num font-mono">{{ $fmt($report['net']) }}</td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="3" class="text-right">SALDO KAS AKHIR</td>
                            <td class="num font-mono">{{ $fmt($report['closing']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-card-border">
                <h2 class="font-heading font-semibold text-brand-950">Proyeksi Kas 3 Bulan</h2>
                <p class="text-xs text-slate-500 mt-0.5">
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
                                <td>{{ $months[$row['month']] }} {{ $row['year'] }} <span class="text-xs text-slate-400">aktual</span></td>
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
                                <td class="num font-mono font-semibold {{ $row['closing'] < $safety ? 'text-rose-600' : '' }}">
                                    {{ $fmt($row['closing']) }}
                                    @if ($row['closing'] < $safety)
                                        <span class="text-[10px] uppercase">di bawah ambang</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
