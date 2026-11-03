@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $balanced = abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.005;
    $approver = $signatories['approvers']->first();
    $maker = $signatories['makers']->first();
@endphp
<x-app-layout :title="'Neraca'">
    <div class="space-y-6">
        <div class="flex items-start justify-between flex-wrap gap-2">
            <div>
                <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Neraca (Laporan Posisi Keuangan)</h1>
                <p class="text-sm text-slate-500 mt-1">Posisi keuangan s.d. {{ $months[$month] }} {{ $year }}. Hanya jurnal approved.</p>
            </div>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('reports.balance-sheet') }}" class="flex flex-wrap items-end gap-3">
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
                    <a href="{{ route('exports.balance-sheet', array_filter(['year' => $year, 'month' => $month])) }}" class="btn-secondary">Export PDF</a>
                </div>
            </form>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            @if ($totalAssets == 0 && $totalLiabilities == 0 && $totalEquity == 0)
                <div class="card lg:col-span-2 text-center py-10 text-slate-400">
                    <p class="font-medium">Tidak ada jurnal approved s.d. {{ $months[$month] }} {{ $year }}.</p>
                    <span class="text-xs text-slate-500 mt-1 inline-block">Pilih periode lain pada filter di atas, atau input jurnal terlebih dahulu.</span>
                </div>
            @else
            <div class="card overflow-hidden">
                <h2 class="text-xs font-bold font-heading text-brand-950 uppercase tracking-wider px-4 py-3 bg-surface-light/60 border-b border-card-border">Aset</h2>
                <div class="overflow-x-auto">
                    <table class="table-fin min-w-[480px]">
                        <thead>
                            <tr>
                                <th class="text-left">Akun</th>
                                <th class="num">Saldo {{ $year }}</th>
                                <th class="num">Saldo {{ $year - 1 }}</th>
                                <th class="num">Perubahan</th>
                                <th class="text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assets as $asset)
                                <tr>
                                    <td><span class="font-mono text-brand-700 text-xs font-medium mr-1.5">{{ $asset->code }}</span> {{ $asset->name }}</td>
                                    <td class="num font-mono font-medium">{{ number_format($asset->balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono text-slate-500">{{ number_format($asset->prev_balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono {{ $asset->change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $asset->change >= 0 ? '+' : '' }}{{ number_format($asset->change, 2, ',', '.') }}</td>
                                    <td class="text-xs text-slate-500">{{ $asset->report_note }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-slate-400 py-4">Belum ada data aset.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td class="font-bold">TOTAL ASET</td>
                                <td class="num font-mono font-bold">{{ number_format($totalAssets, 2, ',', '.') }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="space-y-4">
                <div class="card overflow-hidden">
                    <h2 class="text-xs font-bold font-heading text-brand-950 uppercase tracking-wider px-4 py-3 bg-surface-light/60 border-b border-card-border">Kewajiban / Hutang</h2>
                    <div class="overflow-x-auto">
                        <table class="table-fin min-w-[480px]">
                            <thead>
                                <tr>
                                    <th class="text-left">Akun</th>
                                    <th class="num">Saldo {{ $year }}</th>
                                    <th class="num">Saldo {{ $year - 1 }}</th>
                                    <th class="num">Perubahan</th>
                                    <th class="text-left">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($liabilities as $liability)
                                    <tr>
                                        <td><span class="font-mono text-brand-700 text-xs font-medium mr-1.5">{{ $liability->code }}</span> {{ $liability->name }}</td>
                                        <td class="num font-mono font-medium">{{ number_format($liability->balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono text-slate-500">{{ number_format($liability->prev_balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono {{ $liability->change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $liability->change >= 0 ? '+' : '' }}{{ number_format($liability->change, 2, ',', '.') }}</td>
                                        <td class="text-xs text-slate-500">{{ $liability->report_note }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-slate-400 py-4">Belum ada data hutang.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="total-row">
                                    <td class="font-bold">TOTAL HUTANG</td>
                                    <td class="num font-mono font-bold">{{ number_format($totalLiabilities, 2, ',', '.') }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <h2 class="text-xs font-bold font-heading text-brand-950 uppercase tracking-wider px-4 py-3 bg-surface-light/60 border-b border-card-border">Ekuitas Modal</h2>
                    <div class="overflow-x-auto">
                        <table class="table-fin min-w-[480px]">
                            <thead>
                                <tr>
                                    <th class="text-left">Akun</th>
                                    <th class="num">Saldo {{ $year }}</th>
                                    <th class="num">Saldo {{ $year - 1 }}</th>
                                    <th class="num">Perubahan</th>
                                    <th class="text-left">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($equityAccounts as $equity)
                                    <tr>
                                        <td><span class="font-mono text-brand-700 text-xs font-medium mr-1.5">{{ $equity->code }}</span> {{ $equity->name }}</td>
                                        <td class="num font-mono font-medium">{{ number_format($equity->balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono text-slate-500">{{ number_format($equity->prev_balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono {{ $equity->change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $equity->change >= 0 ? '+' : '' }}{{ number_format($equity->change, 2, ',', '.') }}</td>
                                        <td class="text-xs text-slate-500">{{ $equity->report_note }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-slate-400 text-center py-2">-</td></tr>
                                @endforelse
                                <tr>
                                    <td class="text-slate-600 dark:text-slate-300 font-medium">Laba / Rugi Tahun Berjalan (belum ditutup)</td>
                                    <td class="num font-mono font-semibold {{ $retainedEarnings >= 0 ? 'text-brand-950' : 'text-rose-600' }}">{{ number_format($retainedEarnings, 2, ',', '.') }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="total-row">
                                    <td class="font-bold">TOTAL EKUITAS</td>
                                    <td class="num font-mono font-bold">{{ number_format($totalEquity, 2, ',', '.') }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card p-6 lg:col-span-2">
                <div class="grid grid-cols-2 gap-8 pt-2">
                    <div class="text-center">
                        <p class="text-sm text-slate-500">Menyetujui,</p>
                        <div class="h-14"></div>
                        <p class="font-semibold text-brand-950 font-heading">{{ $approver?->name ?? '________________' }}</p>
                        <p class="text-xs text-slate-500">{{ $approver?->position ?? 'Approver belum diatur' }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-sm text-slate-500">Dibuat oleh,</p>
                        <div class="h-14"></div>
                        <p class="font-semibold text-brand-950 font-heading">{{ $maker?->name ?? '________________' }}</p>
                        <p class="text-xs text-slate-500">{{ $maker?->position ?? 'Maker belum diatur' }}</p>
                    </div>
                </div>
                <p class="text-center text-xs text-slate-400 mt-4">Banyumas, {{ now()->translatedFormat('d F Y') }}</p>
            </div>
        </div>

        <div class="sheet-statusbar {{ $balanced ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
            <span class="font-semibold">{{ $balanced ? 'BALANCE: Aset = Hutang + Ekuitas' : 'TIDAK BALANCE!' }}</span>
            <span>Aset: <strong class="font-mono">Rp {{ number_format($totalAssets, 2, ',', '.') }}</strong></span>
            <span>Hutang + Ekuitas: <strong class="font-mono">Rp {{ number_format($totalLiabilities + $totalEquity, 2, ',', '.') }}</strong></span>
        </div>
        @endif
    </div>
</x-app-layout>
