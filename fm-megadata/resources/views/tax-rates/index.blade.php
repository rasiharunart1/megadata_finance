<x-app-layout title="Tarif Pajak">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Tarif Pajak</h2>
                <p class="text-sm text-[#64748B]">Tarif PPN/PPh aktif untuk kalkulasi otomatis di jurnal.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-tax-rate')" class="btn-primary">+ Tarif Baru</button>
            @endif
        </div>

        <div class="card">
            <div class="overflow-x-auto">
                <table class="table-fin">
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
                            <tr>
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $taxRate->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $taxRates->firstItem() + $loop->index }}</td>
                                <td class="font-medium">{{ $taxRate->name }}</td>
                                <td class="num font-mono">{{ number_format((float) $taxRate->rate, 2) }}%</td>
                                <td>{{ $taxRate->effective_from->format('d M Y') }}</td>
                                <td class="text-center">
                                    @if ($taxRate->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('tax-rates.edit', $taxRate) }}" class="btn-secondary !px-2 !py-1 text-xs">Edit</a>
                                    @if ($taxRate->is_active)
                                    <form method="POST" action="{{ route('tax-rates.destroy', $taxRate) }}" class="inline"
                                          onsubmit="return confirm('Hapus permanen tarif {{ $taxRate->name }}? Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger !px-2 !py-1 text-xs">Hapus</button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-[#64748B] py-8">Belum ada tarif pajak.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $taxRates->total() }} tarif</span>
                <span>Halaman {{ $taxRates->currentPage() }} dari {{ $taxRates->lastPage() }}</span>
            </div>
            <div class="mt-4">{{ $taxRates->links() }}</div>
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
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="card">
                <form method="POST" action="{{ route('tax-rates.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="label">Nama Tarif</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="contoh: PPN 11%" class="input">
                    </div>

                    <div>
                        <label for="rate" class="label">Tarif (%)</label>
                        <input id="rate" type="number" name="rate" value="{{ old('rate') }}" required step="0.01" min="0" max="100" class="input font-mono">
                    </div>

                    <div>
                        <label for="effective_from" class="label">Berlaku Dari</label>
                        <input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from') }}" required class="input">
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                            Tarif aktif
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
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
