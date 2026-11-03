@php $editMode = isset($vendor); @endphp
<x-app-layout title="{{ $editMode ? 'Edit Vendor' : 'Vendor Baru' }}">
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">{{ $editMode ? 'Edit Vendor: '.$vendor->name : 'Vendor Baru' }}</h2>
            <a href="{{ route('vendors.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card p-5 sm:p-6">
            <form method="POST" action="{{ $editMode ? route('vendors.update', $vendor) : route('vendors.store') }}" class="space-y-4">
                @csrf
                @if ($editMode) @method('PUT') @endif

                <div>
                    <label for="name" class="label">Nama Vendor</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $editMode ? $vendor->name : '') }}" required class="input {{ $errors->has('name') ? 'border-rose-500' : '' }}">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="type" class="label">Tipe Vendor</label>
                    <select id="type" name="type" required class="input">
                        @foreach (\App\Http\Controllers\VendorController::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', $editMode ? $vendor->type : '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="payable_account_id" class="label">Akun Hutang Terkait <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <select id="payable_account_id" name="payable_account_id" class="input font-mono">
                        <option value="">-- Tidak terkait akun --</option>
                        @foreach ($payableAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('payable_account_id', $editMode ? $vendor->payable_account_id : '') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('payable_account_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editMode ? $vendor->is_active : true)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Vendor aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('vendors.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan' }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
