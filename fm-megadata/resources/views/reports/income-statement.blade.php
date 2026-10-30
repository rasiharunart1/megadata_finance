@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $yoyChange = $prevNet != 0 ? (($netProfit - $prevNet) / abs($prevNet)) * 100 : null;
    $isBumdes = $version === 'bumdes';
    $approver = $signatories['approvers']->first();
    $maker = $signatories['makers']->first();
@endphp
<x-app-layout :title="'Laba Rugi'">
    <div class="space-y-6">
        <div class="flex items-start justify-between flex-wrap gap-2">
            <div>
                <h1 class="text-2xl font-bold text-brand-950">Laporan Laba Rugi</h1>
                <p class="text-sm text-slate-500 mt-1">Periode Januari - {{ $months[$month] }} {{ $year }} (YTD). Hanya jurnal approved.
                    @if ($isBumdes)<span class="badge-adjustment">VERSI BUMDes</span>@endif
                </p>
            </div>
            <a href="{{ route('reports.income-statement', array_filter(['year' => $year, 'month' => $month, 'version' => $isBumdes ? null : 'bumdes'])) }}"
               class="{{ $isBumdes ? 'btn-primary' : 'btn-secondary' }}">
                {{ $isBumdes ? 'Versi BUMDes' : 'Versi Standar' }} ⇄
            </a>
        </div>

        <div class="card">
            <form method="GET" action="{{ route('reports.income-statement') }}" class="sheet-toolbar">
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
                <div>
                    <label class="label" for="version">Versi</label>
                    <select id="version" name="version" class="input w-40">
                        <option value="">Standar</option>
                        <option value="bumdes" @selected($isBumdes)>BUMDes (penyesuaian)</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary">Tampilkan</button>
                    <a href="{{ route('exports.income-statement', array_filter(['year' => $year, 'month' => $month, 'version' => $isBumdes ? 'bumdes' : null])) }}" class="btn-secondary">Export PDF</a>
                </div>
            </form>
        </div>

        <div class="card">
            <table class="table-fin">
                @if ($revenue == 0 && $cogs == 0 && $opex == 0 && $otherIncome == 0 && $otherExpense == 0 && $usoExpense == 0)
                    <tbody>
                        <tr>
                            <td colspan="2" class="text-center py-8 text-slate-400">
                                Tidak ada jurnal approved pada periode {{ $months[$month] }} {{ $year }}.<br>
                                <span class="text-xs">Pilih periode lain pada filter di atas, atau input jurnal terlebih dahulu.</span>
                            </td>
                        </tr>
                    </tbody>
                @else
                <tbody>
                    <tr class="subtotal-row">
                        <td colspan="2">PENDAPATAN USAHA</td>
                    </tr>
                    <tr>
                        <td class="pl-8">Total Pendapatan</td>
                        <td class="num font-mono">{{ number_format($revenue, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td colspan="2">HARGA POKOK PENJUALAN</td>
                    </tr>
                    <tr>
                        <td class="pl-8">Total Biaya Produksi</td>
                        <td class="num font-mono">({{ number_format($cogs, 2, ',', '.') }})</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td>LABA KOTOR</td>
                        <td class="num font-mono">{{ number_format($grossProfit, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td colspan="2">BEBAN OPERASIONAL</td>
                    </tr>
                    <tr>
                        <td class="pl-8">Total Beban Operasional</td>
                        <td class="num font-mono">({{ number_format($opex, 2, ',', '.') }})</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td>LABA OPERASI</td>
                        <td class="num font-mono">{{ number_format($operatingProfit, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td colspan="2">PENDAPATAN & BEBAN LAIN</td>
                    </tr>
                    <tr>
                        <td class="pl-8">Pendapatan Lain-lain</td>
                        <td class="num font-mono">{{ number_format($otherIncome, 2, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="pl-8">Beban Lain-lain</td>
                        <td class="num font-mono">({{ number_format($otherExpense, 2, ',', '.') }})</td>
                    </tr>
                    <tr>
                        <td class="pl-8">Beban BHP USO</td>
                        <td class="num font-mono">({{ number_format($usoExpense, 2, ',', '.') }})</td>
                    </tr>
                    <tr class="total-row">
                        <td>LABA / RUGI BERSIH{{ $isBumdes ? ' (VERSI BUMDes)' : '' }}</td>
                        <td class="num font-mono {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format($netProfit, 2, ',', '.') }}</td>
                    </tr>
                </tbody>
                @endif
            </table>
        </div>

        @if ($isBumdes && $bumdesAdjustments->isNotEmpty())
            <div class="card">
                <h2 class="text-[11px] font-semibold text-brand-900 uppercase tracking-wide px-3 py-2 rounded-t-xl">PENYESUAIAN BUMDes (kolom G Excel)</h2>
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="text-left">Kode Akun</th>
                            <th class="text-left">Nama Akun</th>
                            <th class="num">Pengurangan Beban</th>
                            <th class="text-left">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bumdesAdjustments as $adj)
                            <tr>
                                <td class="font-mono">{{ $adj->account?->code }}</td>
                                <td>{{ $adj->account?->name }}</td>
                                <td class="num font-mono">{{ number_format((float) $adj->adjustment, 2, ',', '.') }}</td>
                                <td class="text-xs text-slate-500">{{ $adj->note }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="card">
            <div class="grid grid-cols-2 gap-8 pt-2">
                <div class="text-center">
                    <p class="text-sm text-slate-500">Menyetujui,</p>
                    <div class="h-14"></div>
                    <p class="font-semibold text-brand-950">{{ $approver?->name ?? '________________' }}</p>
                    <p class="text-xs text-slate-500">{{ $approver?->position ?? 'Approver belum diatur' }}</p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-slate-500">Dibuat oleh,</p>
                    <div class="h-14"></div>
                    <p class="font-semibold text-brand-950">{{ $maker?->name ?? '________________' }}</p>
                    <p class="text-xs text-slate-500">{{ $maker?->position ?? 'Maker belum diatur' }}</p>
                </div>
            </div>
            <p class="text-center text-xs text-slate-400 mt-4">Banyumas, {{ now()->translatedFormat('d F Y') }}</p>
        </div>

        <div class="sheet-statusbar ">
            <span>YoY: Laba bersih {{ $months[$month] }} {{ $year - 1 }}: <span class="font-mono font-semibold">{{ number_format($prevNet, 2, ',', '.') }}</span></span>
            @if ($yoyChange !== null)
                <span class="{{ $yoyChange >= 0 ? 'text-emerald-700' : 'text-rose-700' }} font-semibold">
                    {{ $yoyChange >= 0 ? '+' : '' }}{{ number_format($yoyChange, 1, ',', '.') }}%
                </span>
            @else
                <span class="text-slate-400">(tidak ada data tahun lalu)</span>
            @endif
        </div>
    </div>
</x-app-layout>
