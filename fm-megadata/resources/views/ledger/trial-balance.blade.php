@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $categoryLabels = \App\Models\Account::CATEGORY_LABEL;
@endphp
<x-app-layout :title="'Neraca Saldo'">
    <div class="space-y-6">
        <div>
            <h1 class="page-title">Neraca Saldo</h1>
            <p class="text-sm text-muted-foreground mt-0.5">Seluruh akun COA aktif dengan saldo kumulatif s.d. {{ $months[$month] }} {{ $year }} (jurnal approved). Klik Detail untuk melihat semua transaksi pada akun.</p>
        </div>

        <div class="card overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-border">
                <form method="GET" action="{{ route('ledger.trial-balance') }}" class="flex flex-wrap items-end gap-3">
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
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary text-xs">Tampilkan</button>
                        <a href="{{ route('exports.trial-balance', ['year' => $year, 'month' => $month]) }}" class="btn-secondary text-xs">Export Excel</a>
                    </div>
                </form>
            </div>

            <x-unclosed-year-warning :carry="$carryForward" />

            @if ($abnormalCount > 0)
                <div class="rounded-md border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-foreground" role="status">
                    <strong>{{ $abnormalCount }} akun</strong> bersaldo tidak wajar (berlawanan dengan saldo normalnya). Periksa jurnalnya atau kategori akun; pada akun pengurang, pastikan sudah ditandai sebagai akun pengurang.
                </div>
            @endif

            <div class="sheet-scroll overflow-x-auto">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="rownum">#</th>
                        <th>Kode</th>
                        <th>Akun</th>
                        <th>Kategori</th>
                        <th class="num">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="text-center">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="hover:bg-muted/70 transition-colors">
                            <td class="rownum">{{ $loop->iteration }}</td>
                            <td class="font-mono font-semibold text-primary text-xs">@if ($row->id)<a href="{{ route('ledger.account', ['account' => $row->id, 'year' => $year, 'month' => $month, 'scope' => 'all']) }}" class="hover:underline">{{ $row->code }}</a>@endif</td>
                            <td class="text-foreground">{{ $row->name }}@if ($row->abnormal) <span class="badge-rejected ml-1.5 !px-1.5 !py-0 text-[10px]" title="Saldo berlawanan dengan saldo normal akun. Periksa jurnal atau kategori akun ini.">Saldo tidak wajar</span> @endif</td>
                            <td><span class="text-xs text-muted-foreground">{{ $categoryLabels[$row->category] ?? $row->category }}</span></td>
                            <td class="num font-mono">{{ $row->debit > 0 ? number_format($row->debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->credit > 0 ? number_format($row->credit, 2, ',', '.') : '' }}</td>
                            <td class="text-center">@if ($row->id)<a href="{{ route('ledger.account', ['account' => $row->id, 'year' => $year, 'month' => $month, 'scope' => 'all']) }}" class="btn-secondary !px-2.5 !py-1 text-xs" title="Lihat semua transaksi akun {{ $row->code }}">Detail</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted-foreground py-8">Belum ada akun. Buat akun di Chart of Accounts dulu.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="4" class="text-right text-xs font-semibold">TOTAL</td>
                        <td class="num font-mono font-semibold">{{ number_format($totalDebit, 2, ',', '.') }}</td>
                        <td class="num font-mono font-semibold">{{ number_format($totalCredit, 2, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span><strong class="font-mono">{{ $rows->count() }}</strong> akun</span>
                <span>&Sigma; Debit: <strong class="font-mono">{{ number_format($totalDebit, 2, ',', '.') }}</strong></span>
                <span>&Sigma; Kredit: <strong class="font-mono">{{ number_format($totalCredit, 2, ',', '.') }}</strong></span>
                @if (abs($totalDebit - $totalCredit) > 0.005)
                    <span class="text-destructive font-semibold flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        PERINGATAN: tidak balance!
                    </span>
                @else
                    <span class="text-success font-semibold flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Balance
                    </span>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
