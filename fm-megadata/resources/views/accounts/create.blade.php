<x-app-layout title="Akun Baru">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h1 class="page-title">Akun Baru</h1>
                <p class="text-sm text-muted-foreground mt-1">Tambahkan akun baru ke bagan akun (Chart of Accounts).</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
                <a href="{{ route('accounts.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card p-5 sm:p-6">
            <form method="POST" action="{{ route('accounts.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="code" class="label">Kode Akun <span class="text-rose-500">*</span></label>
                        <input id="code" type="text" name="code" value="{{ old('code') }}" required placeholder="Contoh: 1-10100" class="input font-mono {{ $errors->has('code') ? '!border-rose-500' : '' }}">
                        @error('code') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-muted-foreground">Terisi otomatis saat kategori dipilih, boleh diubah. Awalan harus sesuai kategori (1=Aset, 2=Hutang, 3=Ekuitas, dll).</p>
                    </div>

                    <div>
                        <label for="name" class="label">Nama Akun <span class="text-rose-500">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Kas Operasional" class="input {{ $errors->has('name') ? '!border-rose-500' : '' }}">
                        @error('name') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="category" class="label">Kategori <span class="text-rose-500">*</span></label>
                        <select id="category" name="category" required class="input" data-suggest-url="{{ route('accounts.next-code') }}">
                            <option value="">— Pilih Kategori —</option>
                            @foreach (\App\Models\Account::CATEGORY_LABEL as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }} (awalan {{ \App\Models\Account::CATEGORY_PREFIX[$value] }})</option>
                            @endforeach
                        </select>
                        @error('category') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="normal_balance" class="label">Saldo Normal <span class="text-rose-500">*</span></label>
                        <select id="normal_balance" name="normal_balance" required class="input">
                            <option value="D" @selected(old('normal_balance') === 'D')>D — Debit (Aset & Biaya)</option>
                            <option value="K" @selected(old('normal_balance') === 'K')>K — Kredit (Hutang, Ekuitas & Pendapatan)</option>
                        </select>
                        <label class="mt-2 flex items-start gap-2 text-xs text-muted-foreground cursor-pointer"><input type="checkbox" name="is_contra" value="1" @checked(old('is_contra', false)) class="mt-0.5 rounded border-border text-primary focus:ring-brand-500"><span>Akun pengurang (contra): saldo normal sengaja berlawanan dengan kategorinya, mis. Akumulasi Penyusutan.</span></label>
                        <div class="mt-3">
                            <label class="label" for="tax_role">Peran Pajak <span class="text-muted-foreground font-normal">(opsional, untuk kalkulator PPN / BHP USO)</span></label>
                            <select id="tax_role" name="tax_role" class="input">
                                <option value="">Bukan akun pajak</option>
                                @foreach (\App\Models\Account::TAX_ROLES as $roleKey => $roleMeta)
                                    <option value="{{ $roleKey }}" @selected(old('tax_role', null) === $roleKey)>{{ $roleMeta['label'] }}</option>
                                @endforeach
                            </select>
                            @error('tax_role') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                        </div>
                        @error('normal_balance') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="opening_balance" class="label">Saldo Awal <span class="text-muted-foreground font-normal">(neraca saldo, opsional)</span></label>
                        <input id="opening_balance" type="text" name="opening_balance" value="{{ old('opening_balance') }}" data-money data-money-negative class="input font-mono" placeholder="0,00">
                        @error('opening_balance') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-muted-foreground">Diisi pada sisi saldo normal akun. Selisih D/K otomatis masuk Laba Ditahan.</p>
                    </div>

                    <div>
                        <label for="report_note" class="label">Catatan Laporan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                        <input id="report_note" type="text" name="report_note" value="{{ old('report_note') }}" class="input" placeholder="mis. Termasuk saldo belum dikonfirmasi">
                        @error('report_note') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="cash_flow_activity" class="label">Aktivitas Arus Kas <span class="text-muted-foreground font-normal">(opsional, penimpa kategori)</span></label>
                    <select id="cash_flow_activity" name="cash_flow_activity" class="input">
                        <option value="">Ikuti kategori akun</option>
                        @foreach (\App\Models\Account::CASH_FLOW_ACTIVITIES as $activity)
                            <option value="{{ $activity }}" @selected(old('cash_flow_activity', null) === $activity)>{{ ucfirst($activity) }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-muted-foreground">Mis. pinjaman bank jangka panjang &rarr; Pendanaan.</p>
                </div>

                <div class="pt-1">
                    <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                        <input type="checkbox" name="is_cash" value="1" @checked(old('is_cash', false)) class="rounded border-border text-primary focus:ring-brand-500">
                        Akun kas / bank (dipakai Laporan Arus Kas)
                    </label>
                    <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-border text-primary focus:ring-brand-500">
                        Akun aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-border">
                    <a href="{{ route('accounts.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>

        @include('partials.bulk-panel', [
            'bulkColumns' => ['Kode', 'Nama', 'Kategori', 'Saldo Normal (D/K)', 'Saldo Awal (ops.)'],
            'bulkExample' => "1-10100\tKas\taset lancar\tD\t5000000\n1-20100\tPeralatan\taset tidak lancar\tD\t12500000",
            'bulkHint' => 'Paste baris dari Excel: kode, nama, kategori (Aset Lancar, Aset Tidak Lancar, Hutang, Ekuitas, Pendapatan, Biaya Produksi, Biaya Operasional, Pendapatan Lain, Beban Lain), saldo normal D/K (opsional, otomatis dari kategori), saldo awal (opsional). Kolom dipisah TAB.',
        ])
    </div>

    <script>
        window.bulkConfig = {
            url: '{{ route('accounts.bulk') }}',
            example: "1-10100\tKas\taset lancar\tD\t5000000\n1-20100\tPeralatan\taset tidak lancar\tD\t12500000",
            columns: [
                { label: 'Kode', type: 'text', required: true },
                { label: 'Nama', type: 'text', required: true },
                { label: 'Kategori', type: 'select', required: true, options: [
                    'aset_lancar', 'aset_tidak_lancar', 'hutang', 'ekuitas', 'pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain',
                        'Aset Lancar', 'Aset Tidak Lancar', 'Hutang', 'Ekuitas', 'Pendapatan', 'Biaya Produksi (HPP)', 'Biaya Operasional (Beban Usaha)', 'Pendapatan Lain', 'Beban Lain',
                        'Aset', 'Biaya', 'Beban', 'HPP', 'Aktiva', 'Modal', 'Kewajiban', 'Liabilitas', 'Beban Usaha', 'Biaya Usaha', 'Beban Pokok', 'Pendapatan Usaha', 'Penjualan', 'Operasional'
                ] },
                { label: 'Saldo Normal', type: 'select', required: false, options: ['D', 'K'] },
                { label: 'Saldo Awal', type: 'number', required: false }
            ]
        };
    </script>
    <script src="{{ asset('js/account-code-suggest.js') }}" defer></script>
        <script src="{{ asset('js/bulk-form.js') }}" defer></script>
</x-app-layout>
