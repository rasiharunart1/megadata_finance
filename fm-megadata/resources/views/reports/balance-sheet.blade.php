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
                <h1 class="page-title">Neraca (Laporan Posisi Keuangan)</h1>
                <p class="text-sm text-muted-foreground mt-1">Posisi keuangan s.d. {{ $months[$month] }} {{ $year }}. Hanya jurnal approved.</p>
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

        @if ($abnormalCount > 0)
            <div class="rounded-md border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-foreground" role="status">
                <strong>{{ $abnormalCount }} akun</strong> bersaldo tidak wajar (berlawanan dengan saldo normalnya). Periksa jurnalnya atau kategori akun; pada akun pengurang, pastikan sudah ditandai sebagai akun pengurang.
            </div>
        @endif

        <div class="grid gap-4 2xl:grid-cols-2">
            @if ($totalAssets == 0 && $totalLiabilities == 0 && $totalEquity == 0)
                <div class="card 2xl:col-span-2 text-center py-10 text-muted-foreground">
                    <p class="font-medium">Tidak ada jurnal approved s.d. {{ $months[$month] }} {{ $year }}.</p>
                    <span class="text-xs text-muted-foreground mt-1 inline-block">Pilih periode lain pada filter di atas, atau input jurnal terlebih dahulu.</span>
                </div>
            @else
            <div class="card overflow-hidden">
                <h2 class="text-xs font-semibold text-foreground px-4 py-3 bg-surface-light/60 border-b border-border">Aset</h2>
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
                                    <td><span class="font-mono text-primary text-xs font-medium mr-1.5">{{ $asset->code }}</span> {{ $asset->name }}@if ($asset->abnormal) <span class="badge-rejected ml-1.5 !px-1.5 !py-0 text-[10px]" title="Saldo berlawanan dengan saldo normal akun. Periksa jurnal atau kategori akun ini.">Saldo tidak wajar</span> @endif</td>
                                    <td class="num font-mono font-medium">{{ number_format($asset->balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono text-muted-foreground">{{ number_format($asset->prev_balance, 2, ',', '.') }}</td>
                                    <td class="num font-mono {{ $asset->change >= 0 ? 'text-success' : 'text-destructive' }}">{{ $asset->change >= 0 ? '+' : '' }}{{ number_format($asset->change, 2, ',', '.') }}</td>
                                    <td class="text-xs text-muted-foreground">{{ $asset->report_note }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted-foreground py-4">Belum ada data aset.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td class="font-semibold">TOTAL ASET</td>
                                <td class="num font-mono font-semibold">{{ number_format($totalAssets, 2, ',', '.') }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="space-y-4">
                <div class="card overflow-hidden">
                    <h2 class="text-xs font-semibold text-foreground px-4 py-3 bg-surface-light/60 border-b border-border">Kewajiban / Hutang</h2>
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
                                        <td><span class="font-mono text-primary text-xs font-medium mr-1.5">{{ $liability->code }}</span> {{ $liability->name }}@if ($liability->abnormal) <span class="badge-rejected ml-1.5 !px-1.5 !py-0 text-[10px]" title="Saldo berlawanan dengan saldo normal akun. Periksa jurnal atau kategori akun ini.">Saldo tidak wajar</span> @endif</td>
                                        <td class="num font-mono font-medium">{{ number_format($liability->balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono text-muted-foreground">{{ number_format($liability->prev_balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono {{ $liability->change >= 0 ? 'text-success' : 'text-destructive' }}">{{ $liability->change >= 0 ? '+' : '' }}{{ number_format($liability->change, 2, ',', '.') }}</td>
                                        <td class="text-xs text-muted-foreground">{{ $liability->report_note }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted-foreground py-4">Belum ada data hutang.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="total-row">
                                    <td class="font-semibold">TOTAL HUTANG</td>
                                    <td class="num font-mono font-semibold">{{ number_format($totalLiabilities, 2, ',', '.') }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <h2 class="text-xs font-semibold text-foreground px-4 py-3 bg-surface-light/60 border-b border-border">Ekuitas Modal</h2>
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
                                        <td><span class="font-mono text-primary text-xs font-medium mr-1.5">{{ $equity->code }}</span> {{ $equity->name }}@if ($equity->abnormal) <span class="badge-rejected ml-1.5 !px-1.5 !py-0 text-[10px]" title="Saldo berlawanan dengan saldo normal akun. Periksa jurnal atau kategori akun ini.">Saldo tidak wajar</span> @endif</td>
                                        <td class="num font-mono font-medium">{{ number_format($equity->balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono text-muted-foreground">{{ number_format($equity->prev_balance, 2, ',', '.') }}</td>
                                        <td class="num font-mono {{ $equity->change >= 0 ? 'text-success' : 'text-destructive' }}">{{ $equity->change >= 0 ? '+' : '' }}{{ number_format($equity->change, 2, ',', '.') }}</td>
                                        <td class="text-xs text-muted-foreground">{{ $equity->report_note }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted-foreground text-center py-2">-</td></tr>
                                @endforelse
                                @if (abs($priorYearsEarnings) > 0.005)
                                    <tr>
                                        <td class="text-muted-foreground dark:text-slate-300 font-medium">Laba / Rugi Tahun Lalu (belum ditutup)</td>
                                        <td class="num font-mono font-semibold {{ $priorYearsEarnings >= 0 ? 'text-foreground' : 'text-destructive' }}">{{ number_format($priorYearsEarnings, 2, ',', '.') }}</td>
                                        <td colspan="3"></td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="text-muted-foreground dark:text-slate-300 font-medium">Laba / Rugi Tahun Berjalan</td>
                                    <td class="num font-mono font-semibold {{ $currentYearEarnings >= 0 ? 'text-foreground' : 'text-destructive' }}">{{ number_format($currentYearEarnings, 2, ',', '.') }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="total-row">
                                    <td class="font-semibold">TOTAL EKUITAS</td>
                                    <td class="num font-mono font-semibold">{{ number_format($totalEquity, 2, ',', '.') }}</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card p-6 2xl:col-span-2">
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
        </div>

        <div class="sheet-statusbar {{ $balanced ? 'text-success dark:text-emerald-400' : 'text-destructive dark:text-rose-400' }}">
            <span class="font-semibold">{{ $balanced ? 'BALANCE: Aset = Hutang + Ekuitas' : 'TIDAK BALANCE!' }}</span>
            <span>Aset: <strong class="font-mono">Rp {{ number_format($totalAssets, 2, ',', '.') }}</strong></span>
            <span>Hutang + Ekuitas: <strong class="font-mono">Rp {{ number_format($totalLiabilities + $totalEquity, 2, ',', '.') }}</strong></span>
        </div>
        @endif
    </div>
</x-app-layout>
