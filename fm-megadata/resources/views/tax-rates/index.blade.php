<x-app-layout title="Tarif Pajak">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-semibold text-foreground tracking-tight">Tarif Pajak</h2>
                <p class="text-sm text-muted-foreground">Tarif PPN/PPh aktif untuk kalkulasi otomatis di pencatatan jurnal.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-tax-rate')" class="btn-primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tarif Baru
                </button>
            @endif
        </div>

        <div class="card p-0 overflow-hidden">
            <div class="sheet-scroll">
                <table class="table-fin table-stack">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua tarif"></th>
                            <th class="rownum">#</th>
                            <th class="text-left">Nama</th>
                            <th class="num">Tarif (%)</th>
                            <th class="text-left">Berlaku Dari</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($taxRates as $taxRate)
                            <tr class="hover:bg-muted/70 transition-colors">
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $taxRate->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $taxRates->firstItem() + $loop->index }}</td>
                                <td class="stack-title font-medium text-foreground">{{ $taxRate->name }}</td>
                                <td data-label="Tarif (%)" class="num font-mono font-medium text-foreground">{{ $taxRate->rate_percent }}%</td>
                                <td data-label="Berlaku Dari" class="font-mono text-xs text-muted-foreground">{{ $taxRate->effective_from->format('d M Y') }}</td>
                                <td data-label="Status" class="text-center">
                                    @if ($taxRate->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="stack-actions text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('tax-rates.edit', $taxRate) }}" class="btn-secondary !px-2.5 !py-1 text-xs">Edit</a>
                                        @if ($taxRate->is_active)
                                        <form method="POST" action="{{ route('tax-rates.destroy', $taxRate) }}" class="inline"
                                              onsubmit="return confirm('Hapus permanen tarif {{ $taxRate->name }}? Tindakan ini tidak dapat dibatalkan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger !px-2.5 !py-1 text-xs">Hapus</button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="stack-empty text-center text-muted-foreground py-10">Belum ada tarif pajak.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $taxRates->total() }} tarif</span>
                <span>Halaman {{ $taxRates->currentPage() }} dari {{ $taxRates->lastPage() }}</span>
            </div>
            @if ($taxRates->hasPages())
                <div class="p-3 border-t border-border bg-muted/50">
                    {{ $taxRates->links() }}
                </div>
            @endif
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        @include('partials.bulk-bar', [
            'slot' => new Illuminate\Support\HtmlString(
                '<button type="button" onclick="bulkSubmit(\''.route('tax-rates.bulk-update').'?action=activate\', \'Aktifkan semua tarif yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('tax-rates.bulk-update').'?action=deactivate\', \'Nonaktifkan semua tarif yang dipilih?\')" class="btn-secondary !px-3 !py-1.5 text-[12px]">Nonaktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('tax-rates.bulk-destroy').'\', \'Hapus permanen semua tarif yang dipilih? Tindakan ini tidak dapat dibatalkan.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
            ),
        ])
    @endif

    @if (auth()->user()->isAdmin())
        <x-form-modal name="create-tax-rate" title="Tarif Pajak Baru" maxWidth="2xl">
            <div class="flex justify-end mb-2">
                <button type="button" id="bulk-toggle" class="btn-secondary text-xs">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="space-y-4">
                <form method="POST" action="{{ route('tax-rates.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="label">Nama Tarif</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="contoh: PPN 11%" class="input">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="rate" class="label">Tarif (%)</label>
                            <input id="rate" type="number" name="rate" value="{{ old('rate') }}" required step="0.01" min="0" max="100" class="input font-mono" placeholder="11.00">
                        </div>

                        <div>
                            <label for="effective_from" class="label">Berlaku Dari</label>
                            <input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from', date('Y-m-d')) }}" required class="input font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300 text-primary focus:ring-brand-500">
                            Tarif aktif
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-border">
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

            @include('partials.bulk-panel', [
                'bulkColumns' => ['Nama', 'Tarif (%)', 'Berlaku Dari'],
                'bulkExample' => "PPN 11%\t11\t2025-01-01\nPPh 21\t2,5\t01/01/2025",
                'bulkHint' => 'Paste baris dari Excel: nama, tarif (angka 0-100, format ID atau US), tanggal berlaku (YYYY-MM-DD atau DD/MM/YYYY). Kolom dipisah TAB.',
            ])
        </x-form-modal>

        <script>
            window.bulkConfig = {
                url: '{{ route('tax-rates.bulk') }}',
                example: "PPN 11%\t11\t2025-01-01\nPPh 21\t2,5\t01/01/2025",
                columns: [
                    { label: 'Nama', type: 'text', required: true },
                    { label: 'Tarif (%)', type: 'number', required: true, min: 0, max: 100 },
                    { label: 'Berlaku Dari', type: 'date', required: true }
                ]
            };
        </script>
        <script src="{{ asset('js/bulk-form.js') }}" defer></script>
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
