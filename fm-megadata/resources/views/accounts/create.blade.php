<x-app-layout title="Akun Baru">
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#1E293B]">Akun Baru</h2>
            <div class="flex gap-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
                <a href="{{ route('accounts.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card">
            <form method="POST" action="{{ route('accounts.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="code" class="label">Kode Akun</label>
                    <input id="code" type="text" name="code" value="{{ old('code') }}" required placeholder="contoh: 1-10100" class="input font-mono {{ $errors->has('code') ? 'border-[#BE123C]' : '' }}">
                    @error('code') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-[#64748B]">Format: angka dengan tanda hubung. Awalan harus sesuai kategori.</p>
                </div>

                <div>
                    <label for="name" class="label">Nama Akun</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input {{ $errors->has('name') ? 'border-[#BE123C]' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="category" class="label">Kategori</label>
                    <select id="category" name="category" required class="input">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach (\App\Http\Controllers\AccountController::CATEGORY_LABEL as $value => $label)
                            <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }} (awalan {{ \App\Http\Controllers\AccountController::CATEGORY_PREFIX[$value] }})</option>
                        @endforeach
                    </select>
                    @error('category') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="normal_balance" class="label">Saldo Normal</label>
                    <select id="normal_balance" name="normal_balance" required class="input">
                        <option value="D" @selected(old('normal_balance') === 'D')>D ? Debit (Aset & Biaya)</option>
                        <option value="K" @selected(old('normal_balance') === 'K')>K ? Kredit (Hutang, Ekuitas & Pendapatan)</option>
                    </select>
                    @error('normal_balance') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="parent_id" class="label">Parent Akun <span class="text-[#64748B] font-normal">(opsional ? untuk sub-akun)</span></label>
                    <select id="parent_id" name="parent_id" class="input">
                        <option value="">-- Tanpa Parent (akun induk) --</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}" @selected(old('parent_id') == $parent->id)>{{ $parent->code }} ? {{ $parent->name }}</option>
                        @endforeach
                    </select>
                    @error('parent_id') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Akun aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('accounts.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>

        @include('partials.bulk-panel', [
            'bulkColumns' => ['Kode', 'Nama', 'Kategori', 'Saldo Normal (D/K)', 'Kode Induk (ops.)'],
            'bulkExample' => "1-10100\tKas\taset\tD\n1-10110\tBank BCA\taset\tD\t1-10100",
            'bulkHint' => 'Paste baris dari Excel: kode, nama, kategori (key atau label), saldo normal D/K (opsional, otomatis dari kategori), kode induk (opsional). Kolom dipisah TAB.',
        ])
    </div>

    <script>
        window.bulkConfig = {
            url: '{{ route('accounts.bulk') }}',
            example: "1-10100\tKas\taset\tD\n1-10110\tBank BCA\taset\tD\t1-10100",
            columns: [
                { label: 'Kode', type: 'text', required: true },
                { label: 'Nama', type: 'text', required: true },
                { label: 'Kategori', type: 'select', required: true, options: ['aset', 'hutang', 'ekuitas', 'pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain', 'beban_bhp_uso', 'Aset', 'Hutang', 'Ekuitas', 'Pendapatan', 'Biaya Produksi', 'Biaya Operasional', 'Pendapatan Lain', 'Beban Lain', 'Beban BHP USO'] },
                { label: 'Saldo Normal', type: 'select', required: false, options: ['D', 'K'] },
                { label: 'Kode Induk', type: 'text', required: false }
            ]
        };
    </script>
    <script src="{{ asset('js/bulk-form.js') }}" defer></script>
</x-app-layout>
