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
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Jurnal Umum</h1>
                <p class="text-sm text-slate-500 mt-0.5">Semua transaksi keuangan tercatat di sini dengan jejak audit lengkap.</p>
            </div>
            @if (Route::has('journals.create') && auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-journal')" class="btn-primary text-xs">+ Jurnal Baru</button>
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
                        <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua jurnal"></th>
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
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $journal->id }}" form="bulk-form" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"></td>
                            <td class="rownum">{{ $journals->firstItem() + $loop->index }}</td>
                            <td class="font-mono font-semibold text-brand-700 text-xs">{{ $journal->journal_no }}</td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $journal->transaction_date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap text-xs text-slate-600">{{ $months[$journal->period->month] }} {{ $journal->period->year }}</td>
                            <td><span class="text-xs text-slate-700">{{ $typeLabels[$journal->type] }}</span></td>
                            <td class="max-w-xs truncate text-slate-700">{{ $journal->description ?? '—' }}</td>
                            <td class="num font-mono text-slate-900 font-medium">{{ 'Rp ' . number_format((float) $journal->total_debit, 2, ',', '.') }}</td>
                            <td><span class="{{ $statusMeta[$journal->status]['class'] }}">{{ $statusMeta[$journal->status]['label'] }}</span></td>
                            <td class="text-xs text-slate-600">{{ $journal->creator?->name ?? '—' }}</td>
                            <td class="text-right">
                                <a href="{{ route('journals.show', $journal) }}" class="text-brand-600 hover:underline text-xs font-medium">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-slate-400 py-8">Belum ada jurnal. {{ auth()->user()->isAdmin() ? 'Klik "+ Jurnal Baru" untuk input transaksi pertama.' : '' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>

            <div class="sheet-statusbar">
                <span><strong class="font-mono">{{ $journals->total() }}</strong> jurnal</span>
                <span>&Sigma; Halaman ini: <strong class="font-mono">Rp {{ number_format($journals->getCollection()->sum(fn ($j) => (float) $j->total_debit), 2, ',', '.') }}</strong></span>
            </div>

            {{ $journals->links() }}
        </div>
    </div>

    @include('partials.bulk-bar', [
        'slot' => new Illuminate\Support\HtmlString(
            (auth()->user()->isAdmin()
                ? '<button type="button" onclick="bulkSubmit(\''.route('journals.bulk-approve').'\', \'Setujui semua jurnal draft yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Setujui</button>'
                  .'<button type="button" x-data @click="$dispatch(\'open-modal\', \'bulk-reject\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Tolak</button>'
                : '')
            .'<button type="button" onclick="bulkSubmit(\''.route('journals.bulk-destroy').'\', \'Hapus semua jurnal draft yang dipilih? Tindakan ini permanen.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
        ),
    ])

    @if (auth()->user()->isAdmin())
        <x-form-modal name="bulk-reject" title="Tolak Jurnal Terpilih" maxWidth="lg">
            <form onsubmit="bulkRejectSubmit('{{ route('journals.bulk-reject') }}'); return false;" class="space-y-4">
                <div>
                    <label class="label" for="bulk-reject-reason">Alasan Penolakan</label>
                    <textarea id="bulk-reject-reason" rows="3" maxlength="1000" class="input w-full" placeholder="Contoh: bukti transaksi belum lengkap" required></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" x-data @click="$dispatch('close-modal', 'bulk-reject')">Batal</button>
                    <button type="submit" class="btn-danger">Tolak Jurnal</button>
                </div>
            </form>
        </x-form-modal>
    @endif

    @if (Route::has('journals.create') && auth()->user()->isAdmin())
        @php unset($journal); @endphp
        <x-form-modal name="create-journal" title="Jurnal Baru" maxWidth="6xl">
            @include('journals.form')
        </x-form-modal>
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
