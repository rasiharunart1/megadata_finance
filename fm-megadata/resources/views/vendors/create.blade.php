@php $editMode = isset($vendor); @endphp
<x-app-layout title="{{ $editMode ? 'Edit Vendor' : 'Vendor Baru' }}">
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">{{ $editMode ? 'Edit Vendor: '.$vendor->name : 'Vendor Baru' }}</h2>
                <p class="text-sm text-slate-500">Kelola informasi mitra rekanan dan relasi akun hutang.</p>
            </div>
            <div class="flex gap-2">
                @if (! $editMode)
                    <button type="button" id="bulk-toggle" class="btn-secondary text-xs">Bulk (Paste dari Excel)</button>
                @endif
                <a href="{{ route('vendors.index') }}" class="btn-secondary text-xs">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card p-5 sm:p-6">
            <form method="POST" action="{{ $editMode ? route('vendors.update', $vendor) : route('vendors.store') }}" class="space-y-4">
                @csrf
                @if ($editMode) @method('PUT') @endif

                <div>
                    <label for="name" class="label">Nama Vendor</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $editMode ? $vendor->name : '') }}" required class="input {{ $errors->has('name') ? 'border-rose-500 focus:ring-rose-500' : '' }}" placeholder="mis. PT Nirkabel Solution">
                    @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="type" class="label">Tipe Vendor</label>
                    <select id="type" name="type" required class="input">
                        @foreach (\App\Http\Controllers\VendorController::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', $editMode ? $vendor->type : '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="payable_account_id" class="label">Akun Hutang Terkait <span class="text-slate-400 font-normal text-xs">(opsional)</span></label>
                    <select id="payable_account_id" name="payable_account_id" class="input">
                        <option value="">— Tidak terkait akun —</option>
                        @foreach ($payableAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('payable_account_id', $editMode ? $vendor->payable_account_id : '') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('payable_account_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editMode ? $vendor->is_active : true)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Vendor aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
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
