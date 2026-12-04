@php
    $statusMeta = [
        'draft' => ['label' => 'Draft', 'class' => 'badge-draft'],
        'approved' => ['label' => 'Disetujui', 'class' => 'badge-approved'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'badge-rejected'],
        'reversed' => ['label' => 'Reversed', 'class' => 'badge-adjustment'],
    ];
    $typeLabels = ['opening' => 'Saldo Awal', 'transaction' => 'Transaksi', 'adjustment' => 'Adjustment', 'closing' => 'Penutup', 'depreciation' => 'Penyusutan'];
    $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
@endphp
<x-app-layout :title="'Jurnal'">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h1 class="page-title">Jurnal Transaksi</h1>
                <p class="text-sm text-muted-foreground mt-0.5">Semua transaksi (Jurnal Umum, Kas Masuk, Kas Keluar, Penyesuaian, Invoice) tercatat di sini dengan jejak audit lengkap.</p>
                <p class="text-xs mt-2" data-testid="global-balance">
                    @if ($globalBalance['balanced'])
                        <span class="badge-approved">BALANCE</span>
                    @else
                        <span class="badge-rejected">CEK ULANG</span>
                    @endif
                    <span class="text-muted-foreground ml-1">Jurnal approved: debit {{ \App\Support\Money::format($globalBalance['debit']) }} &middot; kredit {{ \App\Support\Money::format($globalBalance['credit']) }}</span>
                </p>
            </div>
            @if (Route::has('journals.create') && auth()->user()->isAdmin())
                <div class="flex flex-wrap items-center gap-2">
                    {{-- Semua tombol membuka form Jurnal yang sama dengan jenis voucher terpilih (satu pintu input). --}}
                    <a href="{{ route('journals.create', ['voucher' => 'BKM']) }}" class="btn-secondary text-xs">+ Kas Masuk</a>
                    <a href="{{ route('journals.create', ['voucher' => 'BKK']) }}" class="btn-secondary text-xs">+ Kas Keluar</a>
                    <a href="{{ route('journals.create', ['voucher' => 'AJP']) }}" class="btn-secondary text-xs">+ Penyesuaian</a>
                    <a href="{{ route('invoices.create') }}" class="btn-secondary text-xs">+ Invoice</a>
                    <button type="button" x-data @click="$dispatch('open-modal', 'create-journal')" class="btn-primary text-xs">+ Jurnal Umum</button>
                </div>
            @endif
        </div>

        <div class="card">
            <form method="GET" action="{{ route('journals.index') }}" class="sheet-toolbar">
                <div>
                    <label class="label" for="search">Cari</label>
                    <input id="search" name="search" type="text" value="{{ request('search') }}" placeholder="No. jurnal / deskripsi" class="input w-52">
                </div>
                <div>
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="input w-32" onchange="this.form.requestSubmit()">
                        <option value="">Semua</option>
                        {{-- FIN-017: status "reversed" tidak pernah dipakai (jurnal dibalik tetap approved + label "Dibalik"). --}}
                        @foreach (collect($statusMeta)->except('reversed') as $key => $meta)
                            <option value="{{ $key }}" @selected(request('status') == $key)>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="type">Tipe</label>
                    <select id="type" name="type" class="input w-36" onchange="this.form.requestSubmit()">
                        <option value="">Semua</option>
                        @foreach ($typeLabels as $key => $label)
                            <option value="{{ $key }}" @selected(request('type') == $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="{{ route('exports.journals', array_filter(['status' => request('status'), 'type' => request('type'), 'search' => request('search')])) }}" class="btn-secondary">Export Excel</a>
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
                        <th class="hidden 2xl:table-cell">Periode</th>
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
                        <tr class="hover:bg-muted/70 transition-colors">
                            <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $journal->id }}" form="bulk-form" class="rounded border-slate-300 text-primary focus:ring-brand-500"></td>
                            <td class="rownum">{{ $journals->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap font-mono font-semibold text-primary text-xs">{{ $journal->journal_no }}</td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $journal->transaction_date->format('d/m/Y') }}</td>
                            <td class="hidden whitespace-nowrap text-xs text-muted-foreground 2xl:table-cell">{{ $months[$journal->period->month] }} {{ $journal->period->year }}</td>
                            <td class="whitespace-nowrap"><span class="text-xs text-foreground"><span class="font-mono font-semibold" title="{{ $journal->voucherLabel() }}">{{ $journal->voucherType() }}</span> &middot; {{ $typeLabels[$journal->type] }}</span></td>
                            <td class="min-w-[10rem] max-w-[14rem] truncate text-foreground" title="{{ $journal->description }}">{{ $journal->description ?? '—' }}</td>
                            <td class="num font-mono text-foreground font-medium">{{ 'Rp ' . number_format((float) $journal->total_debit, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap"><span class="{{ $statusMeta[$journal->status]['class'] }}">{{ $statusMeta[$journal->status]['label'] }}</span>@if ($journal->is_reversed) <span class="badge-adjustment" title="Sudah dibalik oleh reversal yang approved; pengaruh ke saldo nol">Dibalik</span>@endif</td>
                            <td class="whitespace-nowrap text-xs text-muted-foreground">{{ $journal->creator?->name ?? '—' }}</td>
                            <td class="text-right">
                                <a href="{{ route('journals.show', $journal) }}" class="text-primary hover:underline text-xs font-medium">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted-foreground py-8">Belum ada jurnal. {{ auth()->user()->isAdmin() ? 'Klik "+ Jurnal Baru" untuk input transaksi pertama.' : '' }}</td></tr>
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
