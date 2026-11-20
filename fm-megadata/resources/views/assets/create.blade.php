@php $editMode = isset($asset); @endphp
<x-app-layout title="{{ $editMode ? 'Edit Aset' : 'Aset Baru' }}">
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-foreground tracking-tight">{{ $editMode ? 'Edit Aset: '.$asset->code : 'Aset Baru' }}</h2>
            <div class="flex gap-2">
                @if (! $editMode)
                    <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
                @endif
                <a href="{{ route('assets.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card p-5 sm:p-6">
            <form method="POST" action="{{ $editMode ? route('assets.update', $asset) : route('assets.store') }}" class="space-y-4">
                @csrf
                @if ($editMode) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="code" class="label">Kode Aset</label>
                        <input id="code" type="text" name="code" value="{{ old('code', $editMode ? $asset->code : '') }}" required class="input font-mono font-medium {{ $errors->has('code') ? 'border-rose-500' : '' }}" placeholder="AST-001">
                        @error('code') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="name" class="label">Nama Aset</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $editMode ? $asset->name : '') }}" required class="input {{ $errors->has('name') ? 'border-rose-500' : '' }}" placeholder="Router Core">
                        @error('name') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="asset_account_id" class="label">Akun Aset (Debit saat perolehan)</label>
                    <select id="asset_account_id" name="asset_account_id" required class="input">
                        <option value="">— Pilih akun aset —</option>
                        @foreach ($assetAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('asset_account_id', $editMode ? $asset->asset_account_id : '') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('asset_account_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="accumulated_depreciation_account_id" class="label">Akun Akumulasi Penyusutan (Kredit saat penyusutan)</label>
                    <select id="accumulated_depreciation_account_id" name="accumulated_depreciation_account_id" required class="input">
                        <option value="">— Pilih akun kontra aset —</option>
                        @foreach ($contraAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('accumulated_depreciation_account_id', $editMode ? $asset->accumulated_depreciation_account_id : '') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('accumulated_depreciation_account_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="expense_account_id" class="label">Akun Beban Penyusutan (Debit saat penyusutan)</label>
                    <select id="expense_account_id" name="expense_account_id" required class="input">
                        <option value="">— Pilih akun beban —</option>
                        @foreach ($expenseAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('expense_account_id', $editMode ? $asset->expense_account_id : '') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('expense_account_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="acquisition_date" class="label">Tanggal Perolehan</label>
                        <input id="acquisition_date" type="date" name="acquisition_date" value="{{ old('acquisition_date', $editMode ? $asset->acquisition_date?->format('Y-m-d') : '') }}" required class="input {{ $errors->has('acquisition_date') ? 'border-rose-500' : '' }}">
                        @error('acquisition_date') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="acquisition_cost" class="label">Harga Perolehan (Total)</label>
                        <input id="acquisition_cost" type="text" data-money name="acquisition_cost" value="{{ old('acquisition_cost', $editMode ? $asset->acquisition_cost : '') }}" required class="input font-mono {{ $errors->has('acquisition_cost') ? 'border-rose-500' : '' }}">
                        @error('acquisition_cost') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="quantity" class="label">Kuantitas <span class="text-muted-foreground font-normal">(ops.)</span></label>
                        <input id="quantity" type="text" data-money name="quantity" value="{{ old('quantity', $editMode ? $asset->quantity : '') }}" class="input font-mono" placeholder="1">
                        @error('quantity') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="unit" class="label">Satuan <span class="text-muted-foreground font-normal">(ops.)</span></label>
                        <input id="unit" type="text" name="unit" value="{{ old('unit', $editMode ? $asset->unit : '') }}" class="input" placeholder="unit / pcs">
                        @error('unit') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="unit_price" class="label">Harga Satuan <span class="text-muted-foreground font-normal">(ops.)</span></label>
                        <input id="unit_price" type="text" data-money name="unit_price" value="{{ old('unit_price', $editMode ? $asset->unit_price : '') }}" class="input font-mono">
                        @error('unit_price') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="useful_life_months" class="label">Umur Ekonomis (bulan)</label>
                        <input id="useful_life_months" type="number" min="1" max="600" name="useful_life_months" value="{{ old('useful_life_months', $editMode ? $asset->useful_life_months : '') }}" required class="input font-mono {{ $errors->has('useful_life_months') ? 'border-rose-500' : '' }}">
                        @error('useful_life_months') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="salvage_value" class="label">Nilai Residu <span class="text-muted-foreground font-normal">(opsional)</span></label>
                        <input id="salvage_value" type="text" data-money name="salvage_value" value="{{ old('salvage_value', $editMode ? $asset->salvage_value : 0) }}" class="input font-mono">
                        @error('salvage_value') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="method" class="label">Metode Penyusutan</label>
                    <select id="method" name="method" class="input">
                        @foreach (\App\Models\Asset::METHODS as $value => $label)
                            <option value="{{ $value }}" @selected(old('method', $editMode ? $asset->method : 'straight_line') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-muted-foreground">Saldo menurun mengabaikan isian "Penyusutan per Bulan".</p>
                    @error('method') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="monthly_depreciation" class="label">Penyusutan per Bulan <span class="text-muted-foreground font-normal">(opsional — default: (cost - residu) / umur)</span></label>
                    <input id="monthly_depreciation" type="text" data-money name="monthly_depreciation" value="{{ old('monthly_depreciation', $editMode ? $asset->monthly_depreciation : '') }}" class="input font-mono" placeholder="Otomatis jika kosong">
                    @error('monthly_depreciation') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="notes" class="label">Catatan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                    <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes', $editMode ? $asset->notes : '') }}</textarea>
                    @error('notes') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editMode ? $asset->is_active : true)) class="rounded border-slate-300 text-primary focus:ring-brand-500">
                        Aset aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('assets.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan' }}</button>
                </div>
            </form>
        </div>

        @if (! $editMode)
            @include('partials.bulk-panel', [
                'bulkColumns' => ['Kode', 'Nama', 'Kode Akun Aset', 'Kode Akun Akum.', 'Kode Akun Beban', 'Harga', 'Tanggal', 'Umur (bln)', 'Residu (ops.)', 'Penyusutan/bln (ops.)', 'Mulai Penyusutan (ops.)', 'Catatan (ops.)'],
                'bulkExample' => "AST-001\tRouter Core\t1-13100\t1-13900\t6-11100\t15000000\t2025-01-15\t60\t500000",
                'bulkHint' => 'Paste baris dari Excel: kode, nama, kode akun aset, kode akun akumulasi, kode akun beban, harga, tanggal (YYYY-MM-DD / DD/MM/YYYY), umur bulan, lalu opsional: residu, penyusutan per bulan, tanggal mulai penyusutan, catatan. Kolom dipisah TAB.',
            ])
        @endif
    </div>

    @if (! $editMode)
        <script>
            window.bulkConfig = {
                url: '{{ route('assets.bulk') }}',
                example: "AST-001\tRouter Core\t1-13100\t1-13900\t6-11100\t15000000\t2025-01-15\t60\t500000",
                columns: [
                    { label: 'Kode', type: 'text', required: true },
                    { label: 'Nama', type: 'text', required: true },
                    { label: 'Kode Akun Aset', type: 'text', required: true },
                    { label: 'Kode Akun Akum.', type: 'text', required: true },
                    { label: 'Kode Akun Beban', type: 'text', required: true },
                    { label: 'Harga', type: 'number', required: true, min: 0 },
                    { label: 'Tanggal', type: 'date', required: true },
                    { label: 'Umur (bln)', type: 'number', required: true, min: 1, max: 600 },
                    { label: 'Residu', type: 'number', required: false, min: 0 },
                    { label: 'Penyusutan/bln', type: 'number', required: false, min: 0 },
                    { label: 'Mulai Penyusutan', type: 'date', required: false },
                    { label: 'Catatan', type: 'text', required: false }
                ]
            };
        </script>
        <script src="{{ asset('js/bulk-form.js') }}" defer></script>
    @endif
</x-app-layout>
