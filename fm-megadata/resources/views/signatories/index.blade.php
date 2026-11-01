<x-app-layout title="Pejabat Tanda Tangan">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Pejabat Tanda Tangan</h2>
                <p class="text-sm text-[#64748B]">Nama &amp; jabatan penanda tangan laporan keuangan (blok "Menyetujui / Dibuat oleh").</p>
            </div>
            <button type="button" x-data @click="$dispatch('open-modal', 'create-signatory')" class="btn-primary">+ Pejabat Baru</button>
        </div>

        <div class="card">
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua pejabat"></th>
                            <th class="rownum">#</th>
                            <th class="text-left">Nama</th>
                            <th class="text-left">Jabatan</th>
                            <th class="text-left">Peran TTD</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($signatories as $signatory)
                            <tr>
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $signatory->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $loop->index + 1 }}</td>
                                <td class="font-medium">{{ $signatory->name }}</td>
                                <td>{{ $signatory->position }}</td>
                                <td>
                                    @if ($signatory->role_type === 'approver')
                                        <span class="badge-approved">Menyetujui (Approver)</span>
                                    @else
                                        <span class="badge-adjustment">Dibuat oleh (Maker)</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($signatory->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <button type="button" x-data @click="$dispatch('open-modal', 'edit-signatory-{{ $signatory->id }}')" class="btn-secondary !px-2 !py-1 text-xs">Edit</button>
                                    <form method="POST" action="{{ route('signatories.destroy', $signatory) }}" class="inline"
                                          onsubmit="return confirm('Hapus pejabat {{ $signatory->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger !px-2 !py-1 text-xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-[#64748B] py-8">Belum ada pejabat TTD. Tambahkan untuk muncul di blok tanda tangan laporan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $signatories->count() }} pejabat</span>
                <span>Approver = "Menyetujui", Maker = "Dibuat oleh"</span>
            </div>
        </div>
    </div>

    @include('partials.bulk-bar', [
        'slot' => new Illuminate\Support\HtmlString(
            '<button type="button" onclick="bulkSubmit(\''.route('signatories.bulk-destroy').'\', \'Hapus semua pejabat TTD yang dipilih?\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
        ),
    ])

    <x-form-modal name="create-signatory" title="Pejabat TTD Baru" maxWidth="lg">
        <div class="flex justify-end mb-2">
            <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
        </div>
        <div id="single-form" class="card">
            <form method="POST" action="{{ route('signatories.store') }}" data-ajax class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input">
                </div>
                <div>
                    <label for="position" class="label">Jabatan</label>
                    <input id="position" type="text" name="position" value="{{ old('position') }}" required placeholder="contoh: Manager Bisnis dan Operasional" class="input">
                </div>
                <div>
                    <label for="role_type" class="label">Peran TTD</label>
                    <select id="role_type" name="role_type" required class="input">
                        <option value="maker" @selected(old('role_type') === 'maker')>Maker ? "Dibuat oleh,"</option>
                        <option value="approver" @selected(old('role_type') === 'approver')>Approver ? "Menyetujui,"</option>
                    </select>
                </div>
                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Aktif (tampil di laporan)
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>

        @include('partials.bulk-panel', [
            'bulkColumns' => ['Nama', 'Jabatan', 'Tipe (maker/approver)'],
            'bulkExample' => "Aji Taruno\tManager Bisnis dan Operasional\tapprover\nAli Mafruhi\tPJ Accounting\tmaker",
            'bulkHint' => 'Paste baris dari Excel: nama, jabatan, tipe (maker = "Dibuat oleh" / approver = "Menyetujui"). Kolom dipisah TAB.',
        ])
    </x-form-modal>

    @foreach ($signatories as $signatory)
        <x-form-modal name="edit-signatory-{{ $signatory->id }}" title="Edit Pejabat TTD" maxWidth="lg">
            <form method="POST" action="{{ route('signatories.update', $signatory) }}" data-ajax class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="name-{{ $signatory->id }}" class="label">Nama Lengkap</label>
                    <input id="name-{{ $signatory->id }}" type="text" name="name" value="{{ $signatory->name }}" required class="input">
                </div>
                <div>
                    <label for="position-{{ $signatory->id }}" class="label">Jabatan</label>
                    <input id="position-{{ $signatory->id }}" type="text" name="position" value="{{ $signatory->position }}" required class="input">
                </div>
                <div>
                    <label for="role_type-{{ $signatory->id }}" class="label">Peran TTD</label>
                    <select id="role_type-{{ $signatory->id }}" name="role_type" required class="input">
                        <option value="maker" @selected($signatory->role_type === 'maker')>Maker ? "Dibuat oleh,"</option>
                        <option value="approver" @selected($signatory->role_type === 'approver')>Approver ? "Menyetujui,"</option>
                    </select>
                </div>
                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked($signatory->is_active) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Aktif (tampil di laporan)
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </x-form-modal>
    @endforeach

    <script>
        window.bulkConfig = {
            url: '{{ route('signatories.bulk') }}',
            example: "Aji Taruno\tManager Bisnis dan Operasional\tapprover\nAli Mafruhi\tPJ Accounting\tmaker",
            columns: [
                { label: 'Nama', type: 'text', required: true },
                { label: 'Jabatan', type: 'text', required: true },
                { label: 'Tipe', type: 'select', required: true, options: ['maker', 'approver'] }
            ]
        };
    </script>
    <script src="{{ asset('js/bulk-form.js') }}" defer></script>
    <script src="{{ asset('js/modal-form.js') }}" defer></script>
</x-app-layout>
