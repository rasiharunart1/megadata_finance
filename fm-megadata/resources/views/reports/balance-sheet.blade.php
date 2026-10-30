@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $balanced = abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.005;
    $isBumdes = $version === 'bumdes';
    $approver = $signatories['approvers']->first();
    $maker = $signatories['makers']->first();
@endphp
<x-app-layout :title="'Neraca'">
    <div class="space-y-6">
        <div class="flex items-start justify-between flex-wrap gap-2">
            <div>
                <h1 class="text-2xl font-bold text-brand-950">Neraca (Laporan Posisi Keuangan)</h1>
                <p class="text-sm text-slate-500 mt-1">Posisi s.d. {{ $months[$month] }} {{ $year }}. Hanya jurnal approved.
                    @if ($isBumdes)<span class="badge-adjustment">VERSI BUMDes</span>@endif
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('reports.balance-sheet', array_filter(['year' => $year, 'month' => $month, 'version' => $isBumdes ? null : 'bumdes'])) }}"
                   class="{{ $isBumdes ? 'btn-primary' : 'btn-secondary' }}">
                    {{ $isBumdes ? 'Versi BUMDes' : 'Versi Standar' }} ⇄
                </a>
            </div>
        </div>

        <div class="card">
            <form method="GET" action="{{ route('reports.balance-sheet') }}" class="sheet-toolbar">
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
                    <a href="{{ route('exports.balance-sheet', array_filter(['year' => $year, 'month' => $month, 'version' => $isBumdes ? 'bumdes' : null])) }}" class="btn-secondary">Export PDF</a>
                </div>
            </form>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            @if ($totalAssets == 0 && $totalLiabilities == 0 && $totalEquity == 0)
                <div class="card lg:col-span-2 text-center py-8 text-slate-400">
                    Tidak ada jurnal approved s.d. {{ $months[$month] }} {{ $year }}.<br>
                    <span class="text-xs">Pilih periode lain pada filter di atas, atau input jurnal terlebih dahulu.</span>
                </div>
            @else
            <div class="card">
                <h2 class="text-[11px] font-semibold text-brand-900 uppercase tracking-wide px-3 py-2 rounded-t-xl">ASET</h2>
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="text-left">Akun</th>
                            <th class="num">Saldo {{ $year }}</th>
                            <th class="num">Selisih {{ $year - 1 }}</th>
                            <th class="num">Perubahan</th>
                            <th class="text-left">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assets as $asset)
                            <tr>
                                <td><span class="font-mono text-brand-700 text-[12px]">{{ $asset->code }}</span> {{ $asset->name }}</td>
                                <td class="num font-mono">{{ number_format($asset->balance, 2, ',', '.') }}</td>
                                <td class="num font-mono text-slate-500">{{ number_format($asset->prev_balance, 2, ',', '.') }}</td>
                                <td class="num font-mono {{ $asset->change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $asset->change >= 0 ? '+' : '' }}{{ number_format($asset->change, 2, ',', '.') }}</td>
                                <td class="text-xs text-slate-500">{{ $asset->report_note ?? $asset->bumdes_note }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-slate-400 py-4">Belum ada data aset.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td>TOTAL ASET</td>
                            <td class="num font-mono">{{ number_format($totalAssets, 2, ',', '.') }}</td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="space-y-4">
                <div class="card">
                    <h2 class="text-[11px] font-semibold text-brand-900 uppercase tracking-wide px-3 py-2 rounded-t-xl">HUTANG</h2>
                    <table class="table-fin">
                        <thead>
                            <tr>
                                <th class="text-left">Akun</th>
                                <th class="num">Saldo {{ $year }}</th>
                                <th class="num">Selisih {{ $year - 1 }}</th>
                                <th class="num">Perubahan</th>
                                <th class="text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($liabilities as $liability)
                                <tr>
                                    <td><span class="font-mono text-brand-700 text-[12px]">{{ $liability->code }}</span> {{ $liability->name }}</td>
                                    <td class="num font-mono">{{ number_format($liability->balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono text-slate-500">{{ number_format($liability->prev_balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono {{ $liability->change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $liability->change >= 0 ? '+' : '' }}{{ number_format($liability->change, 2, ',', '.') }}</td>
                                    <td class="text-xs text-slate-500">{{ $liability->report_note ?? $liability->bumdes_note }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-slate-400 py-4">Belum ada data hutang.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td>TOTAL HUTANG</td>
                                <td class="num font-mono">{{ number_format($totalLiabilities, 2, ',', '.') }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="card">
                    <h2 class="text-[11px] font-semibold text-brand-900 uppercase tracking-wide px-3 py-2 rounded-t-xl">EKUITAS</h2>
                    <table class="table-fin">
                        <thead>
                            <tr>
                                <th class="text-left">Akun</th>
                                <th class="num">Saldo {{ $year }}</th>
                                <th class="num">Selisih {{ $year - 1 }}</th>
                                <th class="num">Perubahan</th>
                                <th class="text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($equityAccounts as $equity)
                                <tr>
                                    <td><span class="font-mono text-brand-700 text-[12px]">{{ $equity->code }}</span> {{ $equity->name }}</td>
                                    <td class="num font-mono">{{ number_format($equity->balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono text-slate-500">{{ number_format($equity->prev_balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono {{ $equity->change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $equity->change >= 0 ? '+' : '' }}{{ number_format($equity->change, 2, ',', '.') }}</td>
                                    <td class="text-xs text-slate-500">{{ $equity->report_note ?? $equity->bumdes_note }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-slate-400 text-center py-2">-</td></tr>
                            @endforelse
                            <tr>
                                <td>Laba / Rugi Tahun Berjalan (belum ditutup)</td>
                                <td class="num font-mono">{{ number_format($retainedEarnings, 2, ',', '.') }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td>TOTAL EKUITAS</td>
                                <td class="num font-mono">{{ number_format($totalEquity, 2, ',', '.') }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            @if ($isBumdes && $bumdesAdjustments->isNotEmpty())
                <div class="card lg:col-span-2">
                    <h2 class="text-[11px] font-semibold text-brand-900 uppercase tracking-wide px-3 py-2 rounded-t-xl">PENYESUAIAN BUMDes</h2>
                    <table class="table-fin">
                        <thead>
                            <tr>
                                <th class="text-left">Kode Akun</th>
                                <th class="text-left">Nama Akun</th>
                                <th class="num">Nilai Penyesuaian</th>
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

            <div class="card lg:col-span-2">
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
        </div>

        <div class="sheet-statusbar {{ $balanced ? 'text-emerald-700' : 'text-rose-700' }} ">
            <span class="font-semibold">{{ $balanced ? 'BALANCE: Aset = Hutang + Ekuitas' : 'TIDAK BALANCE!' }}</span>
            <span>Aset {{ number_format($totalAssets, 2, ',', '.') }}</span>
            <span>Hutang + Ekuitas {{ number_format($totalLiabilities + $totalEquity, 2, ',', '.') }}</span>
        </div>
        @endif
    </div>
</x-app-layout>
