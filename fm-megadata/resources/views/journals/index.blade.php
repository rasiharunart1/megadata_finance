@php
    $statusMeta = [
        'draft' => ['label' => 'Draft', 'class' => 'badge-draft'],
        'approved' => ['label' => 'Disetujui', 'class' => 'badge-approved'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'badge-rejected'],
        'reversed' => ['label' => 'Dibalik', 'class' => 'badge-adjustment'],
    ];
    $typeLabels = ['opening' => 'Saldo Awal', 'transaction' => 'Transaksi', 'adjustment' => 'Penyesuaian', 'closing' => 'Penutup', 'depreciation' => 'Penyusutan'];
    $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
@endphp
<x-app-layout :title="'Jurnal'">
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <h1 class="page-title">Jurnal Transaksi</h1>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">Semua transaksi (Jurnal Umum, Kas Masuk, Kas Keluar, Penyesuaian, Invoice) tercatat di sini dengan jejak audit lengkap.</p>
                <p class="mt-3 flex flex-wrap items-center gap-2 text-xs" data-testid="global-balance">
                    @if ($globalBalance['balanced'])
                        <span class="badge-approved">BALANCE</span>
                    @else
                        <span class="badge-rejected">CEK ULANG</span>
                    @endif
                    <span class="tabular-nums text-muted-foreground">Jurnal disetujui: debit {{ \App\Support\Money::format($globalBalance['debit']) }} &middot; kredit {{ \App\Support\Money::format($globalBalance['credit']) }}</span>
                </p>
            </div>
            @if (Route::has('journals.create') && auth()->user()->isAdmin())
                {{-- Semua tombol membuka form Jurnal yang sama dengan jenis voucher terpilih (satu pintu input).
                     Ponsel: satu baris yang bisa digeser, tombol utama paling depan. --}}
                <div class="no-scrollbar -mx-3 flex w-[calc(100%+1.5rem)] items-center gap-2 overflow-x-auto px-3 pb-2 pt-1 sm:mx-0 sm:w-auto sm:flex-wrap sm:overflow-visible sm:p-0">
                    <button type="button" x-data @click="$dispatch('open-modal', 'create-journal')" class="btn-primary order-first shrink-0 sm:order-last"><x-icon name="plus" /> Jurnal Umum</button>
                    <a href="{{ route('journals.create', ['voucher' => 'BKM']) }}" class="btn-secondary shrink-0">Kas Masuk</a>
                    <a href="{{ route('journals.create', ['voucher' => 'BKK']) }}" class="btn-secondary shrink-0">Kas Keluar</a>
                    <a href="{{ route('journals.create', ['voucher' => 'AJP']) }}" class="btn-secondary shrink-0">Penyesuaian</a>
                    <a href="{{ route('invoices.create') }}" class="btn-secondary shrink-0">Invoice</a>
                </div>
            @endif
        </div>

        @php
            $activeFilters = collect(['search', 'status', 'type'])->filter(fn ($k) => filled(request($k)))->count();
        @endphp
        <div class="card" x-data="{ filterOpen: {{ $activeFilters ? 'true' : 'false' }} }">
            {{-- Ponsel: filter bisa dibuka/tutup; desktop selalu tampil --}}
            <button type="button" class="flex w-full items-center justify-between px-4 py-3 text-sm font-semibold md:hidden" @click="filterOpen = !filterOpen" :aria-expanded="filterOpen.toString()" aria-controls="journal-filter">
                <span class="inline-flex items-center gap-2"><x-icon name="search" class="h-4 w-4" /> Cari &amp; filter @if ($activeFilters)<span class="badge-adjustment">{{ $activeFilters }} aktif</span>@endif</span>
                <x-icon name="chevron-right" class="h-4 w-4 transition-transform" ::class="filterOpen ? 'rotate-90' : ''" />
            </button>
            <form id="journal-filter" method="GET" action="{{ route('journals.index') }}" class="hidden grid-cols-2 items-end gap-3 p-4 pt-0 md:flex md:flex-wrap md:pt-4" :class="filterOpen ? '!grid md:!flex' : ''">
                <div class="col-span-2 md:w-64">
                    <label class="label" for="search">Cari</label>
                    <input id="search" name="search" type="search" value="{{ request('search') }}" placeholder="No. jurnal / deskripsi" class="input">
                </div>
                <div class="md:w-36">
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="input" onchange="this.form.requestSubmit()">
                        <option value="">Semua</option>
                        {{-- FIN-017: status "reversed" tidak pernah dipakai (jurnal dibalik tetap approved + label "Dibalik"). --}}
                        @foreach (collect($statusMeta)->except('reversed') as $key => $meta)
                            <option value="{{ $key }}" @selected(request('status') == $key)>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:w-40">
                    <label class="label" for="type">Tipe</label>
                    <select id="type" name="type" class="input" onchange="this.form.requestSubmit()">
                        <option value="">Semua</option>
                        @foreach ($typeLabels as $key => $label)
                            <option value="{{ $key }}" @selected(request('type') == $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-2 flex items-end gap-2">
                    <button type="submit" class="btn-primary flex-1 md:flex-none"><x-icon name="search" /> Terapkan</button>
                    <a href="{{ route('exports.journals', array_filter(['status' => request('status'), 'type' => request('type'), 'search' => request('search')])) }}" class="btn-secondary flex-1 md:flex-none">Export Excel</a>
                </div>
            </form>

            {{-- Ponsel: daftar kartu, satu jurnal per kartu --}}
            <ul class="space-y-2.5 px-3 pb-3 md:hidden" aria-label="Daftar jurnal">
                @forelse ($journals as $journal)
                    <li>
                        <a href="{{ route('journals.show', $journal) }}" class="neo-raised-sm block rounded-xl p-3.5 transition-transform active:scale-[.99]">
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-mono text-xs font-semibold text-primary">{{ $journal->journal_no }}</span>
                                <span class="flex shrink-0 flex-wrap justify-end gap-1">
                                    <span class="{{ $statusMeta[$journal->status]['class'] }}">{{ $statusMeta[$journal->status]['label'] }}</span>
                                    @if ($journal->is_reversed)<span class="badge-adjustment">Dibalik</span>@endif
                                </span>
                            </div>
                            <p class="mt-1.5 line-clamp-2 text-sm font-medium text-foreground">{{ $journal->description ?? '—' }}</p>
                            <div class="mt-2 flex items-end justify-between gap-3 text-xs text-muted-foreground">
                                <span>{{ \App\Support\IndoDate::format($journal->transaction_date) }} &middot; {{ $journal->voucherType() }} {{ $typeLabels[$journal->type] }}</span>
                                <span class="shrink-0 text-sm font-semibold tabular-nums text-foreground">{{ \App\Support\Money::format($journal->total_debit) }}</span>
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="empty-state">Belum ada jurnal.</li>
                @endforelse
            </ul>

            <div class="hidden overflow-x-auto md:block">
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
                            <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $journal->id }}" form="bulk-form" aria-label="Pilih jurnal {{ $journal->journal_no }}"></td>
                            <td class="rownum">{{ $journals->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap font-mono font-semibold text-primary text-xs">{{ $journal->journal_no }}</td>
                            <td class="whitespace-nowrap font-mono text-xs">{{ $journal->transaction_date->format('d/m/Y') }}</td>
                            <td class="hidden whitespace-nowrap text-xs text-muted-foreground 2xl:table-cell">{{ $months[$journal->period->month] }} {{ $journal->period->year }}</td>
                            <td class="whitespace-nowrap"><span class="text-xs text-foreground"><span class="font-mono font-semibold" title="{{ $journal->voucherLabel() }}">{{ $journal->voucherType() }}</span> &middot; {{ $typeLabels[$journal->type] }}</span></td>
                            <td class="min-w-[10rem] max-w-[14rem] truncate text-foreground" title="{{ $journal->description }}">{{ $journal->description ?? '—' }}</td>
                            <td class="num font-medium text-foreground">{{ \App\Support\Money::format($journal->total_debit) }}</td>
                            <td class="whitespace-nowrap"><span class="{{ $statusMeta[$journal->status]['class'] }}">{{ $statusMeta[$journal->status]['label'] }}</span>@if ($journal->is_reversed) <span class="badge-adjustment" title="Sudah dibalik oleh reversal yang approved; pengaruh ke saldo nol">Dibalik</span>@endif</td>
                            <td class="whitespace-nowrap text-xs text-muted-foreground">{{ $journal->creator?->name ?? '—' }}</td>
                            <td class="text-right">
                                <a href="{{ route('journals.show', $journal) }}" class="btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted-foreground py-8">Belum ada jurnal. {{ auth()->user()->isAdmin() ? 'Klik "Jurnal Umum" untuk mencatat transaksi pertama.' : '' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>

            <div class="sheet-statusbar m-3">
                <span><strong class="tabular-nums text-foreground">{{ $journals->total() }}</strong> jurnal</span>
                <span>Jumlah di halaman ini: <strong class="tabular-nums text-foreground">{{ \App\Support\Money::format(\App\Support\Money::add(...$journals->getCollection()->pluck('total_debit')->all())) }}</strong></span>
            </div>

            <div class="px-3 pb-3">{{ $journals->links() }}</div>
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
