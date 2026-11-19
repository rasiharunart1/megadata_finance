@php
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Buku Besar - ' . $account->name">
    <div class="space-y-6">
        <div class="flex items-start justify-between flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Buku Besar</h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    <span class="font-mono font-semibold text-brand-700">{{ $account->code }}</span> — {{ $account->name }}
                    &middot; {{ $allTransactions ? 'Semua transaksi s.d. '.$months[$month].' '.$year : $months[$month].' '.$year }}
                </p>
            </div>
            <a href="{{ route('accounts.index') }}" class="btn-secondary text-xs">Kembali ke CoA</a>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('ledger.account', $account) }}" class="flex flex-wrap items-end gap-3">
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
                    <label class="label" for="scope">Cakupan</label>
                    <select id="scope" name="scope" class="input w-48">
                        <option value="" @selected(! $allTransactions)>Periode ini saja</option>
                        <option value="all" @selected($allTransactions)>Semua transaksi s.d. periode</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary">Tampilkan</button>
                </div>
            </form>
        </div>

        @if (! $periodExists)
            <div class="card border-l-4 border-amber-500 text-sm text-amber-700 p-4">
                Periode {{ $months[$month] }} {{ $year }} belum dibuat. Tidak ada mutasi untuk ditampilkan.
            </div>
        @endif

        <div class="card">
            <div class="sheet-scroll">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="rownum">#</th>
                        <th>Tanggal</th>
                        <th>No. Jurnal</th>
                        <th>Deskripsi</th>
                        <th class="num">Debit</th>
                        <th class="num">Kredit</th>
                        <th class="num">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="bg-slate-50 font-medium">
                        <td class="rownum"></td>
                        <td colspan="5" class="text-right text-xs uppercase tracking-wider text-slate-500 font-semibold">Saldo Awal</td>
                        <td class="num font-mono font-semibold text-slate-900">{{ number_format($openingBalance, 2, ',', '.') }}</td>
                    </tr>
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="rownum">{{ $loop->iteration }}</td>
                            <td class="font-mono text-xs">{{ $row->date ? \Carbon\Carbon::parse($row->date)->format('d/m/Y') : '—' }}</td>
                            <td><a href="{{ route('journals.show', $row->journal_id) }}" class="font-mono text-brand-600 hover:underline">{{ $row->journal_no }}</a></td>
                            <td class="max-w-md truncate text-slate-700">{{ $row->description ?? '—' }}</td>
                            <td class="num font-mono">{{ $row->debit > 0 ? number_format($row->debit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono">{{ $row->credit > 0 ? number_format($row->credit, 2, ',', '.') : '' }}</td>
                            <td class="num font-mono font-medium text-slate-900">{{ number_format($row->balance, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-400 py-8">Tidak ada mutasi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="6" class="text-right">Saldo Akhir</td>
                        <td class="num font-mono">{{ number_format($closingBalance, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $rows->count() }} mutasi</span>
                <span>Saldo Awal: Rp {{ number_format($openingBalance, 2, ',', '.') }}</span>
                <span>Saldo Akhir: Rp {{ number_format($closingBalance, 2, ',', '.') }}</span>
            </div>
        </div>
    </div>
</x-app-layout>
