@php
    $statusMeta = [
        'draft' => ['label' => 'Draft', 'class' => 'badge-draft'],
        'approved' => ['label' => 'Approved', 'class' => 'badge-approved'],
        'rejected' => ['label' => 'Rejected', 'class' => 'badge-rejected'],
        'reversed' => ['label' => 'Reversed', 'class' => 'badge-adjustment'],
    ];
    $typeLabels = ['opening' => 'Saldo Awal', 'transaction' => 'Transaksi', 'adjustment' => 'Adjustment', 'closing' => 'Penutup', 'depreciation' => 'Penyusutan'];
    $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
@endphp
<x-app-layout :title="'Jurnal'">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-brand-950">Jurnal Umum</h1>
                <p class="text-sm text-slate-500 mt-1">Semua transaksi keuangan tercatat di sini dengan jejak audit lengkap.</p>
            </div>
            @if (Route::has('journals.create'))
                <button type="button" x-data @click="$dispatch('open-modal', 'create-journal')" class="btn-primary">+ Jurnal Baru</button>
            @endif
        </div>

        @if (session('success'))
            <div class="card border-l-4 border-emerald-500 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        <div class="card">
            <form method="GET" action="{{ route('journals.index') }}" class="sheet-toolbar">
                <div>
                    <label class="label" for="search">Cari</label>
                    <input id="search" name="search" type="text" value="{{ request('search') }}" placeholder="No. jurnal / deskripsi" class="input w-52">
                </div>
                <div>
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="input w-32">
                        <option value="">Semua</option>
                        @foreach ($statusMeta as $key => $meta)
                            <option value="{{ $key }}" @selected(request('status') == $key)>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="type">Tipe</label>
                    <select id="type" name="type" class="input w-36">
                        <option value="">Semua</option>
                        @foreach ($typeLabels as $key => $label)
                            <option value="{{ $key }}" @selected(request('type') == $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="{{ route('exports.journals', array_filter(['status' => request('status'), 'search' => request('search')])) }}" class="btn-secondary">Export Excel</a>
                </div>
            </form>

            <div class="overflow-x-auto">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="rownum">#</th>
                        <th>No. Jurnal</th>
                        <th>Tanggal</th>
                        <th>Periode</th>
                        <th>Tipe</th>
                        <th>Deskripsi</th>
                        <th class="num">Nilai</th>
                        <th>Status</th>
                        <th>Dibuat oleh</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($journals as $journal)
                        <tr>
                            <td class="rownum">{{ $journals->firstItem() + $loop->index }}</td>
                            <td class="font-mono font-medium text-brand-700">{{ $journal->journal_no }}</td>
                            <td class="whitespace-nowrap">{{ $journal->transaction_date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap">{{ $months[$journal->period->month] }} {{ $journal->period->year }}</td>
                            <td>{{ $typeLabels[$journal->type] }}</td>
                            <td class="max-w-xs truncate">{{ $journal->description ?? '-' }}</td>
                            <td class="num font-mono">{{ 'Rp ' . number_format((float) $journal->total_debit, 2, ',', '.') }}</td>
                            <td><span class="{{ $statusMeta[$journal->status]['class'] }}">{{ $statusMeta[$journal->status]['label'] }}</span></td>
                            <td>{{ $journal->creator?->name ?? '-' }}</td>
                            <td class="text-right">
                                <a href="{{ route('journals.show', $journal) }}" class="text-brand-600 hover:underline text-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-slate-400 py-8">Belum ada jurnal. {{ Route::has('journals.create') ? 'Klik "+ Jurnal Baru" untuk input transaksi pertama.' : '' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $journals->total() }} jurnal</span>
                <span>&Sigma; Halaman ini: Rp {{ number_format($journals->getCollection()->sum(fn ($j) => (float) $j->total_debit), 2, ',', '.') }}</span>
            </div>

            {{ $journals->links() }}
        </div>
    </div>

    @if (Route::has('journals.create'))
        @php unset($journal); @endphp
        <x-form-modal name="create-journal" title="Jurnal Baru" maxWidth="4xl">
            @include('journals.form')
        </x-form-modal>
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
