@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $yoyChange = $prevNet != 0 ? (($netProfit - $prevNet) / abs($prevNet)) * 100 : null;
    $approver = $signatories['approvers']->first();
    $maker = $signatories['makers']->first();
@endphp
<x-app-layout :title="'Laba Rugi'">
    <div class="space-y-6">
        <div class="flex items-start justify-between flex-wrap gap-2">
            <div>
                <h1 class="page-title">Laporan Laba Rugi</h1>
                <p class="text-sm text-muted-foreground mt-1">Periode Januari – {{ $months[$month] }} {{ $year }} (YTD). Hanya jurnal approved.</p>
            </div>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('reports.income-statement') }}" class="flex flex-wrap items-end gap-3">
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
                    <a href="{{ route('exports.income-statement', array_filter(['year' => $year, 'month' => $month])) }}" class="btn-secondary">Export PDF</a>
                </div>
            </form>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-fin min-w-[500px]">
                    @if ($revenue == 0 && $cogs == 0 && $opex == 0 && $otherIncome == 0 && $otherExpense == 0)
                        <tbody>
                            <tr>
                                <td colspan="2" class="text-center py-10 text-muted-foreground">
                                    <p class="font-medium">Tidak ada jurnal approved pada periode {{ $months[$month] }} {{ $year }}.</p>
                                    <span class="text-xs text-muted-foreground mt-1 inline-block">Pilih periode lain pada filter di atas, atau input jurnal terlebih dahulu.</span>
                                </td>
                            </tr>
                        </tbody>
                    @else
                    <tbody>
                        <tr class="subtotal-row">
                            <td colspan="2" class="font-semibold text-xs text-foreground">Pendapatan Usaha</td>
                        </tr>
                        @foreach ($details['pendapatan'] as $line)
                            <tr>
                                <td class="pl-12 text-xs text-muted-foreground"><a href="{{ route('ledger.account', ['account' => $line['id'], 'year' => $year, 'month' => $month]) }}" class="font-mono text-primary hover:underline">{{ $line['code'] }}</a> {{ $line['name'] }}</td>
                                <td class="num font-mono text-xs">{{ number_format($line['amount'], 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="pl-8 font-medium">Total Pendapatan</td>
                            <td class="num font-mono font-medium">{{ number_format($revenue, 2, ',', '.') }}</td>
                        </tr>
                        <tr class="subtotal-row">
                            <td colspan="2" class="font-semibold text-xs text-foreground">Harga Pokok Penjualan (HPP)</td>
                        </tr>
                        @foreach ($details['biaya_produksi'] as $line)
                            <tr>
                                <td class="pl-12 text-xs text-muted-foreground"><a href="{{ route('ledger.account', ['account' => $line['id'], 'year' => $year, 'month' => $month]) }}" class="font-mono text-primary hover:underline">{{ $line['code'] }}</a> {{ $line['name'] }}</td>
                                <td class="num font-mono text-xs">({{ number_format($line['amount'], 2, ',', '.') }})</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="pl-8 font-medium">Total Biaya Produksi</td>
                            <td class="num font-mono font-medium">({{ number_format($cogs, 2, ',', '.') }})</td>
                        </tr>
                        <tr class="subtotal-row bg-surface-light/70">
                            <td class="font-semibold text-foreground">LABA KOTOR</td>
                            <td class="num font-mono font-semibold text-foreground">{{ number_format($grossProfit, 2, ',', '.') }}</td>
                        </tr>
                        <tr class="subtotal-row">
                            <td colspan="2" class="font-semibold text-xs text-foreground">Beban Operasional</td>
                        </tr>
                        @foreach ($details['biaya_operasional'] as $line)
                            <tr>
                                <td class="pl-12 text-xs text-muted-foreground"><a href="{{ route('ledger.account', ['account' => $line['id'], 'year' => $year, 'month' => $month]) }}" class="font-mono text-primary hover:underline">{{ $line['code'] }}</a> {{ $line['name'] }}</td>
                                <td class="num font-mono text-xs">({{ number_format($line['amount'], 2, ',', '.') }})</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="pl-8 font-medium">Total Beban Operasional</td>
                            <td class="num font-mono font-medium">({{ number_format($opex, 2, ',', '.') }})</td>
                        </tr>
                        <tr class="subtotal-row bg-surface-light/70">
                            <td class="font-semibold text-foreground">LABA OPERASI</td>
                            <td class="num font-mono font-semibold text-foreground">{{ number_format($operatingProfit, 2, ',', '.') }}</td>
                        </tr>
                        <tr class="subtotal-row">
                            <td colspan="2" class="font-semibold text-xs text-foreground">Pendapatan & Beban Lain-lain</td>
                        </tr>
                        <tr>
                            <td class="pl-8 text-muted-foreground dark:text-slate-300">Pendapatan Lain-lain</td>
                            <td class="num font-mono">{{ number_format($otherIncome, 2, ',', '.') }}</td>
                        </tr>
                        @foreach ($details['pendapatan_lain'] as $line)
                            <tr>
                                <td class="pl-12 text-xs text-muted-foreground"><a href="{{ route('ledger.account', ['account' => $line['id'], 'year' => $year, 'month' => $month]) }}" class="font-mono text-primary hover:underline">{{ $line['code'] }}</a> {{ $line['name'] }}</td>
                                <td class="num font-mono text-xs">{{ number_format($line['amount'], 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="pl-8 text-muted-foreground dark:text-slate-300">Beban Lain-lain</td>
                            <td class="num font-mono">({{ number_format($otherExpense, 2, ',', '.') }})</td>
                        </tr>
                        @foreach ($details['beban_lain'] as $line)
                            <tr>
                                <td class="pl-12 text-xs text-muted-foreground"><a href="{{ route('ledger.account', ['account' => $line['id'], 'year' => $year, 'month' => $month]) }}" class="font-mono text-primary hover:underline">{{ $line['code'] }}</a> {{ $line['name'] }}</td>
                                <td class="num font-mono text-xs">({{ number_format($line['amount'], 2, ',', '.') }})</td>
                            </tr>
                        @endforeach
                                                <tr class="total-row">
                            <td class="font-semibold text-foreground">LABA / (RUGI) BERSIH (YTD {{ $year }})</td>
                            <td class="num font-mono font-bold text-base {{ $netProfit >= 0 ? 'text-success' : 'text-destructive' }}">{{ number_format($netProfit, 2, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="pl-8 text-xs text-muted-foreground">Laba Bersih Kumulatif (awal buku s.d. {{ $months[$month] }} {{ $year }}) <span class="text-xs text-muted-foreground">†</span></td>
                            <td class="num font-mono text-xs text-muted-foreground font-medium">{{ number_format($netProfitCumulative, 2, ',', '.') }}</td>
                        </tr>
                    </tbody>
                    @endif
                </table>
            </div>
            @if (abs($profitReconciliation) > 0.005)
                <p class="text-xs text-muted-foreground px-4 py-2.5 border-t border-border bg-surface-light/30">
                    † Selisih {{ number_format(abs($profitReconciliation), 2, ',', '.') }} antara laba YTD dan saldo kumulatif berasal dari laba/rugi tahun sebelumnya yang belum ditutup buku, atau laba yang sudah dipindahkan ke ekuitas lewat jurnal penutup. Angka kumulatif dipakai di Neraca.
                </p>
            @endif
        </div>

        <div class="card p-6">
            <div class="grid grid-cols-2 gap-8 pt-2">
                <div class="text-center">
                    <p class="text-sm text-muted-foreground">Menyetujui,</p>
                    <div class="h-14"></div>
                    <p class="font-semibold text-foreground">{{ $approver?->name ?? '________________' }}</p>
                    <p class="text-xs text-muted-foreground">{{ $approver?->position ?? 'Approver belum diatur' }}</p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-muted-foreground">Dibuat oleh,</p>
                    <div class="h-14"></div>
                    <p class="font-semibold text-foreground">{{ $maker?->name ?? '________________' }}</p>
                    <p class="text-xs text-muted-foreground">{{ $maker?->position ?? 'Maker belum diatur' }}</p>
                </div>
            </div>
            <p class="text-center text-xs text-muted-foreground mt-4">{{ ($place = \App\Support\TenantContext::tenant()?->city) ? $place.', ' : '' }}{{ now()->translatedFormat('d F Y') }}</p>
        </div>

        <div class="sheet-statusbar">
            <span>YoY: Laba bersih {{ $months[$month] }} {{ $year - 1 }}: <span class="font-mono font-semibold text-foreground">Rp {{ number_format($prevNet, 2, ',', '.') }}</span></span>
            @if ($yoyChange !== null)
                <span class="{{ $yoyChange >= 0 ? 'text-success dark:text-emerald-400' : 'text-destructive dark:text-rose-400' }} font-semibold">
                    {{ $yoyChange >= 0 ? '+' : '' }}{{ number_format($yoyChange, 1, ',', '.') }}%
                </span>
            @else
                <span class="text-muted-foreground">(tidak ada data tahun lalu)</span>
            @endif
        </div>
    </div>
</x-app-layout>
