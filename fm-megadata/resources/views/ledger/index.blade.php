@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Buku Besar'">
    <div class="space-y-6">
        <div>
            <h1 class="page-title">Buku Besar</h1>
            <p class="text-sm text-muted-foreground mt-0.5">
                Rincian transaksi seluruh akun periode {{ $months[$month] }} {{ $year }} (jurnal approved).
                Klik kode akun untuk menelusuri mutasinya, atau nomor jurnal untuk melihat sumber transaksi.
            </p>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('ledger.index') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="label" for="year">Tahun</label>
                    <input id="year" name="year" type="number" value="{{ $year }}" class="input w-24">
                </div>
                <div>
                    <label class="label" for="month">Bulan</label>
                    <select id="month" name="month" class="input w-36">
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected($month == $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="search">Akun</label>
                    <input id="search" name="search" type="text" value="{{ $search }}" placeholder="Kode / nama akun" class="input w-56">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary">Tampilkan</button>
                </div>
            </form>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('exports.ledger-pdf') }}" class="flex flex-wrap items-end gap-3" x-data>
                <div class="w-full text-sm font-medium">Export Rincian Buku Besar</div>
                <div>
                    <label class="label" for="export-from">Dari tanggal</label>
                    <input id="export-from" name="from" type="date" value="{{ sprintf('%04d-01-01', $year) }}" class="input w-40" required>
                </div>
                <div>
                    <label class="label" for="export-to">Sampai tanggal</label>
                    <input id="export-to" name="to" type="date" value="{{ \Carbon\Carbon::create($year, $month, 1)->endOfMonth()->toDateString() }}" class="input w-40" required>
                </div>
                <input type="hidden" name="search" value="{{ $search }}">
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-secondary">Export PDF</button>
                    <button type="submit" formaction="{{ route('exports.ledger') }}" class="btn-secondary">Export Excel</button>
                </div>
            </form>
        </div>

        <x-unclosed-year-warning :carry="$carryForward" />

        @unless ($periodExists)
            <div class="card border-l-4 border-amber-500 text-sm text-amber-700 p-4">
                Periode {{ $months[$month] }} {{ $year }} belum dibuat. Tidak ada mutasi untuk ditampilkan.
            </div>
        @endunless

        @forelse ($sections as $section)
            <div class="card" id="akun-{{ $section->account->id }}">
                <div class="px-4 py-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <a href="{{ route('ledger.account', ['account' => $section->account, 'year' => $year, 'month' => $month]) }}" class="font-mono font-semibold text-primary hover:underline">{{ $section->account->code }}</a>
                        <span class="font-medium text-foreground ml-1">{{ $section->account->name }}</span>
                        <span class="text-xs text-muted-foreground ml-2">Saldo normal {{ $section->account->normal_balance }}</span>
                    </div>
                    <div class="text-xs text-muted-foreground">Saldo akhir <span class="font-mono font-semibold text-foreground">{{ number_format($section->closing, 2, ',', '.') }}</span></div>
                </div>
                <div class="sheet-scroll">
                    <table class="table-fin">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Jurnal</th>
                                <th>Deskripsi</th>
                                <th class="num">Debit</th>
                                <th class="num">Kredit</th>
                                <th class="num">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="bg-muted font-medium">
                                <td colspan="5" class="text-right text-xs text-muted-foreground font-semibold">Saldo Awal</td>
                                <td class="num font-mono font-semibold text-foreground">{{ number_format($section->opening, 2, ',', '.') }}</td>
                            </tr>
                            @foreach ($section->rows as $row)
                                <tr class="hover:bg-muted/70 transition-colors">
                                    <td class="font-mono text-xs">{{ $row->date ? \Carbon\Carbon::parse($row->date)->format('d/m/Y') : '—' }}</td>
                                    <td><a href="{{ route('journals.show', $row->journal_id) }}" class="font-mono text-primary hover:underline">{{ $row->journal_no }}</a></td>
                                    <td class="max-w-md truncate text-foreground">{{ $row->description ?? '—' }}</td>
                                    <td class="num font-mono">{{ $row->debit > 0 ? number_format($row->debit, 2, ',', '.') : '' }}</td>
                                    <td class="num font-mono">{{ $row->credit > 0 ? number_format($row->credit, 2, ',', '.') : '' }}</td>
                                    <td class="num font-mono font-medium text-foreground">{{ number_format($row->balance, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td colspan="3" class="text-right">Total Mutasi</td>
                                <td class="num font-mono">{{ number_format($section->total_debit, 2, ',', '.') }}</td>
                                <td class="num font-mono">{{ number_format($section->total_credit, 2, ',', '.') }}</td>
                                <td class="num font-mono">{{ number_format($section->closing, 2, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @empty
            @if ($periodExists)
                <div class="card p-8 text-center text-muted-foreground text-sm">Tidak ada mutasi atau saldo pada periode ini.</div>
            @endif
        @endforelse
    </div>
</x-app-layout>
