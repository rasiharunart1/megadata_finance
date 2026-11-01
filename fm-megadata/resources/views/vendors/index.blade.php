<x-app-layout title="Vendor">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Vendor</h2>
                <p class="text-sm text-[#64748B]">Daftar pemasok, pelanggan, dan pihak terkait.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-vendor')" class="btn-primary">+ Vendor Baru</button>
            @endif
        </div>

        <div class="card">
            <form method="GET" action="{{ route('vendors.index') }}" class="sheet-toolbar">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama vendor..." class="input !w-64">
                <select name="type" class="input !w-56">
                    <option value="">Semua Tipe</option>
                    @foreach (\App\Http\Controllers\VendorController::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 text-sm text-[#64748B]">
                    <input type="checkbox" name="include_inactive" value="1" @checked(request('include_inactive')) class="rounded border-[#E2E8F0] text-brand-600">
                    Tampilkan nonaktif
                </label>
                <button type="submit" class="btn-secondary">Filter</button>
            </form>

            <div class="overflow-x-auto">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua vendor"></th>
                            <th class="rownum">#</th>
                            <th class="text-left">Nama</th>
                            <th class="text-left">Tipe</th>
                            <th class="text-left">Akun Hutang</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vendors as $vendor)
                            <tr>
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $vendor->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $vendors->firstItem() + $loop->index }}</td>
                                <td class="font-medium">{{ $vendor->name }}</td>
                                <td><span class="badge-adjustment">{{ \App\Http\Controllers\VendorController::TYPES[$vendor->type] ?? $vendor->type }}</span></td>
                                <td class="text-[#64748B] font-mono text-xs">{{ $vendor->payableAccount?->code ?? '?' }}</td>
                                <td class="text-center">
                                    @if ($vendor->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('vendors.edit', $vendor) }}" class="btn-secondary !px-2 !py-1 text-xs">Edit</a>
                                    @if ($vendor->is_active)
                                    <form method="POST" action="{{ route('vendors.destroy', $vendor) }}" class="inline"
                                          onsubmit="return confirm('Hapus permanen vendor {{ $vendor->name }}? Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger !px-2 !py-1 text-xs">Hapus</button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-[#64748B] py-8">Belum ada vendor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $vendors->total() }} vendor</span>
                <span>Halaman {{ $vendors->currentPage() }} dari {{ $vendors->lastPage() }}</span>
            </div>
            <div class="mt-4">{{ $vendors->links() }}</div>
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        @include('partials.bulk-bar', [
            'slot' => new Illuminate\Support\HtmlString(
                '<button type="button" onclick="bulkSubmit(\''.route('vendors.bulk-update').'?action=activate\', \'Aktifkan semua vendor yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('vendors.bulk-update').'?action=deactivate\', \'Nonaktifkan semua vendor yang dipilih?\')" class="btn-secondary !px-3 !py-1.5 text-[12px]">Nonaktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('vendors.bulk-destroy').'\', \'Hapus permanen semua vendor yang dipilih? Tindakan ini tidak dapat dibatalkan.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
            ),
        ])
    @endif

    @if (auth()->user()->isAdmin())
        <x-form-modal name="create-vendor" title="Vendor Baru" maxWidth="2xl">
            <div class="flex justify-end mb-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="card">
                <form method="POST" action="{{ route('vendors.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="label">Nama Vendor</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input">
                    </div>

                    <div>
                        <label for="type" class="label">Tipe Vendor</label>
                        <select id="type" name="type" required class="input">
                            @foreach (\App\Http\Controllers\VendorController::TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="payable_account_id" class="label">Akun Hutang Terkait <span class="text-[#64748B] font-normal">(opsional)</span></label>
                        <select id="payable_account_id" name="payable_account_id" class="input">
                            <option value="">-- Tidak terkait akun --</option>
                            @foreach ($payableAccounts as $account)
                                <option value="{{ $account->id }}" @selected(old('payable_account_id') == $account->id)>{{ $account->code }} ? {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                            Vendor aktif
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

            @include('partials.bulk-panel', [
                'bulkColumns' => ['Nama', 'Tipe', 'Kode Akun Hutang (ops.)'],
                'bulkExample' => "PT Nirkabel Solution\tupstream\nCV Teknologi Jaya\toperasional\t2-21000",
                'bulkHint' => 'Paste baris dari Excel: nama, tipe (upstream/downstream/operasional/karyawan/pajak/lainnya), kode akun hutang (opsional). Kolom dipisah TAB.',
            ])
        </x-form-modal>

        <script>
            window.bulkConfig = {
                url: '{{ route('vendors.bulk') }}',
                example: "PT Nirkabel Solution\tupstream\nCV Teknologi Jaya\toperasional\t2-21000",
                columns: [
                    { label: 'Nama', type: 'text', required: true },
                    { label: 'Tipe', type: 'select', required: true, options: ['upstream', 'downstream', 'operasional', 'karyawan', 'pajak', 'lainnya'] },
                    { label: 'Kode Akun Hutang', type: 'text', required: false }
                ]
            };
        </script>
        <script src="{{ asset('js/bulk-form.js') }}" defer></script>
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
