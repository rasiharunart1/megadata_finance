<x-app-layout title="Penyesuaian BUMDes">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Penyesuaian BUMDes</h2>
                <p class="text-sm text-[#64748B]">
                    Penyesuaian nilai versi BUMDes (kolom G pada LABA RUGI Excel). Mengurangi beban pada laporan versi BUMDes — nilai standar tidak berubah.
                </p>
            </div>
            <button type="button" x-data @click="$dispatch('open-modal', 'create-bumdes')" class="btn-primary">+ Penyesuaian Baru</button>
        </div>

        <div class="card">
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua penyesuaian"></th>
                            <th class="rownum">#</th>
                            <th class="text-left">Kode Akun</th>
                            <th class="text-left">Nama Akun</th>
                            <th class="num">Nilai Penyesuaian</th>
                            <th class="text-center">Berlaku Sejak</th>
                            <th class="text-left">Catatan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($adjustments as $adjustment)
                            <tr>
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $adjustment->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $loop->index + 1 }}</td>
                                <td class="font-mono text-xs">{{ $adjustment->account?->code }}</td>
                                <td>{{ $adjustment->account?->name }}</td>
                                <td class="num font-mono">{{ number_format((float) $adjustment->adjustment, 2, ',', '.') }}</td>
                                <td class="text-center text-xs">
                                    @if ($adjustment->year === null)
                                        <span class="badge-approved">Semua periode</span>
                                    @else
                                        {{ $adjustment->month ? \Carbon\Carbon::create($adjustment->year, $adjustment->month)->translatedFormat('M Y') : $adjustment->year }}
                                    @endif
                                </td>
                                <td class="max-w-xs truncate" title="{{ $adjustment->note }}">{{ $adjustment->note }}</td>
                                <td class="text-right whitespace-nowrap">
                                    <button type="button" x-data @click="$dispatch('open-modal', 'edit-bumdes-{{ $adjustment->id }}')" class="btn-secondary !px-2 !py-1 text-xs">Edit</button>
                                    <form method="POST" action="{{ route('bumdes-adjustments.destroy', $adjustment) }}" class="inline"
                                          onsubmit="return confirm('Hapus penyesuaian ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger !px-2 !py-1 text-xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-[#64748B] py-8">
                                    Belum ada penyesuaian BUMDes. Tambahkan untuk melihat laporan versi BUMDes.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $adjustments->count() }} penyesuaian</span>
                <span>Lihat hasilnya: Laporan → Laba Rugi / Neraca → toggle "Versi BUMDes"</span>
            </div>
        </div>
    </div>

    @include('partials.bulk-bar', [
        'slot' => new Illuminate\Support\HtmlString(
            '<button type="button" onclick="bulkSubmit(\''.route('bumdes-adjustments.bulk-destroy').'\', \'Hapus semua penyesuaian yang dipilih?\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
        ),
    ])

    <x-form-modal name="create-bumdes" title="Penyesuaian BUMDes Baru" maxWidth="lg">
        <div class="flex justify-end mb-2">
            <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
        </div>
        <div id="single-form" class="card">
            <form method="POST" action="{{ route('bumdes-adjustments.store') }}" data-ajax class="space-y-4">
                @csrf
                <div>
                    <label for="account_id" class="label">Akun</label>
                    <select id="account_id" name="account_id" required class="input">
                        <option value="">— Pilih akun beban/pendapatan —</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="adjustment" class="label">Nilai Penyesuaian (Rp)</label>
                    <input id="adjustment" type="number" step="0.01" min="0.01" name="adjustment" value="{{ old('adjustment') }}" required class="input" placeholder="mis. 261491724.40">
                </div>
                <div>
                    <label for="note" class="label">Catatan</label>
                    <input id="note" type="text" name="note" value="{{ old('note') }}" required class="input" placeholder="mis. Gaji versi BUMDes">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="year" class="label">Tahun (opsional)</label>
                        <input id="year" type="number" name="year" min="2020" max="2100" value="{{ old('year') }}" class="input" placeholder="kosong = semua tahun">
                    </div>
                    <div>
                        <label for="month" class="label">Bulan (opsional)</label>
                        <input id="month" type="number" name="month" min="1" max="12" value="{{ old('month') }}" class="input" placeholder="kosong = sepanjang tahun">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>

        @include('partials.bulk-panel', [
            'bulkColumns' => ['Kode Akun', 'Nilai', 'Catatan', 'Tahun', 'Bulan'],
            'bulkExample' => "5-50100\t261491724.40\tGaji versi BUMDes\t2025\t\n5-50200\t20997672\tTHR & Bonus versi BUMDes\t2025\t",
            'bulkHint' => 'Paste baris dari Excel: kode akun, nilai, catatan, tahun (opsional), bulan (opsional). Kolom dipisah TAB.',
        ])
    </x-form-modal>

    @foreach ($adjustments as $adjustment)
        <x-form-modal name="edit-bumdes-{{ $adjustment->id }}" title="Edit Penyesuaian BUMDes" maxWidth="lg">
            <form method="POST" action="{{ route('bumdes-adjustments.update', $adjustment) }}" data-ajax class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="label">Akun</label>
                    <div class="input bg-slate-50">{{ $adjustment->account?->code }} — {{ $adjustment->account?->name }}</div>
                </div>
                <div>
                    <label for="adjustment-{{ $adjustment->id }}" class="label">Nilai Penyesuaian (Rp)</label>
                    <input id="adjustment-{{ $adjustment->id }}" type="number" step="0.01" min="0.01" name="adjustment" value="{{ $adjustment->adjustment }}" required class="input">
                </div>
                <div>
                    <label for="note-{{ $adjustment->id }}" class="label">Catatan</label>
                    <input id="note-{{ $adjustment->id }}" type="text" name="note" value="{{ $adjustment->note }}" required class="input">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="year-{{ $adjustment->id }}" class="label">Tahun (opsional)</label>
                        <input id="year-{{ $adjustment->id }}" type="number" name="year" min="2020" max="2100" value="{{ $adjustment->year }}" class="input">
                    </div>
                    <div>
                        <label for="month-{{ $adjustment->id }}" class="label">Bulan (opsional)</label>
                        <input id="month-{{ $adjustment->id }}" type="number" name="month" min="1" max="12" value="{{ $adjustment->month }}" class="input">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </x-form-modal>
    @endforeach

    <script>
        window.bulkConfig = {
            url: '{{ route('bumdes-adjustments.bulk') }}',
            example: "5-50100\t261491724.40\tGaji versi BUMDes\t2025\t\n5-50200\t20997672\tTHR & Bonus versi BUMDes\t2025\t",
            columns: [
                { label: 'Kode Akun', type: 'text', required: true },
                { label: 'Nilai', type: 'number', required: true },
                { label: 'Catatan', type: 'text', required: true },
                { label: 'Tahun', type: 'text', required: false },
                { label: 'Bulan', type: 'text', required: false }
            ]
        };
    </script>
    <script src="{{ asset('js/bulk-form.js') }}" defer></script>
    <script src="{{ asset('js/modal-form.js') }}" defer></script>
</x-app-layout>
