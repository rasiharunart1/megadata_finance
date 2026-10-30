@php $editMode = isset($vendor); @endphp
<x-app-layout title="{{ $editMode ? 'Edit Vendor' : 'Vendor Baru' }}">
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#1E293B]">{{ $editMode ? 'Edit Vendor: '.$vendor->name : 'Vendor Baru' }}</h2>
            <div class="flex gap-2">
                @if (! $editMode)
                    <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
                @endif
                <a href="{{ route('vendors.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card">
            <form method="POST" action="{{ $editMode ? route('vendors.update', $vendor) : route('vendors.store') }}" class="space-y-4">
                @csrf
                @if ($editMode) @method('PUT') @endif

                <div>
                    <label for="name" class="label">Nama Vendor</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $editMode ? $vendor->name : '') }}" required class="input {{ $errors->has('name') ? 'border-[#BE123C]' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="type" class="label">Tipe Vendor</label>
                    <select id="type" name="type" required class="input">
                        @foreach (\App\Http\Controllers\VendorController::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', $editMode ? $vendor->type : '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="payable_account_id" class="label">Akun Hutang Terkait <span class="text-[#64748B] font-normal">(opsional)</span></label>
                    <select id="payable_account_id" name="payable_account_id" class="input">
                        <option value="">-- Tidak terkait akun --</option>
                        @foreach ($payableAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('payable_account_id', $editMode ? $vendor->payable_account_id : '') == $account->id)>{{ $account->code }} ? {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('payable_account_id') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editMode ? $vendor->is_active : true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Vendor aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('vendors.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan' }}</button>
                </div>
            </form>
        </div>

        @if (! $editMode)
            @include('partials.bulk-panel', [
                'bulkColumns' => ['Nama', 'Tipe', 'Kode Akun Hutang (ops.)'],
                'bulkExample' => "PT Nirkabel Solution\tupstream\nCV Teknologi Jaya\toperasional\t2-21000",
                'bulkHint' => 'Paste baris dari Excel: nama, tipe (upstream/downstream/operasional/karyawan/pajak/lainnya), kode akun hutang (opsional). Kolom dipisah TAB.',
            ])
        @endif
    </div>

    @if (! $editMode)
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
    @endif
</x-app-layout>
