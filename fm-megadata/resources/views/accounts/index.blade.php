<x-app-layout title="Chart of Accounts">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h1 class="page-title">Chart of Accounts</h1>
                <p class="text-sm text-muted-foreground mt-1">{{ number_format($total) }} akun — daftar bagan akun beserta saldo awal neraca saldo.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-account')" class="btn-primary">+ Akun Baru</button>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-border">
                <form method="GET" action="{{ route('accounts.index') }}" class="flex flex-wrap items-center gap-3">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / nama akun..." class="input w-full sm:!w-64">
                    <select name="category" class="input w-full sm:!w-48" onchange="this.form.requestSubmit()">
                        <option value="">Semua Kategori</option>
                        @foreach (\App\Models\Account::CATEGORY_LABEL as $value => $label)
                            <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2 text-sm text-muted-foreground dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="include_inactive" value="1" onchange="this.form.requestSubmit()" @checked(request('include_inactive')) class="rounded border-border text-primary focus:ring-brand-500">
                        Tampilkan nonaktif
                    </label>
                    <button type="submit" class="btn-secondary">Filter</button>
                </form>
            </div>

            {{-- Ponsel: daftar kartu. Tanpa kotak centang massal; bulk tetap di tampilan tabel (layar lebar). --}}
            <ul class="space-y-2.5 p-3 md:hidden" aria-label="Daftar akun">
                @forelse ($accounts as $account)
                    <li class="neo-raised-sm rounded-2xl p-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-medium text-primary">{{ $account->code }} <span class="text-muted-foreground">· {{ $account->normal_balance === 'D' ? 'Debit' : 'Kredit' }}</span></p>
                                <p class="mt-0.5 font-medium text-foreground">{{ $account->name }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">{{ \App\Models\Account::CATEGORY_LABEL[$account->category] ?? $account->category }}</p>
                            </div>
                            {!! $account->is_active ? '<span class="badge-approved shrink-0">Aktif</span>' : '<span class="badge-rejected shrink-0">Nonaktif</span>' !!}
                        </div>
                        <div class="mt-3 space-y-2.5">
                            <p class="flex items-baseline justify-between gap-2 border-t border-border pt-2.5 text-xs text-muted-foreground">Saldo awal <span class="whitespace-nowrap text-sm font-semibold tabular-nums text-foreground">{{ \App\Support\Money::format($account->opening_balance) }}</span></p>
                            <div class="flex justify-end gap-1.5">
                                <a href="{{ route('ledger.account', $account) }}" class="btn-secondary btn-sm">Buku Besar</a>
                                <a href="{{ route('accounts.edit', $account) }}" class="btn-secondary btn-sm">Edit</a>
                                @unless ($account->is_retained_earnings)
                                    <form method="POST" action="{{ route('accounts.destroy', $account) }}" onsubmit="return confirm('Nonaktifkan/hapus akun {{ addslashes($account->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger-soft btn-sm">Hapus</button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="px-2 py-8 text-center text-sm text-muted-foreground">Belum ada akun.</li>
                @endforelse
            </ul>

            <div class="hidden overflow-x-auto sheet-scroll md:block">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua akun"></th>
                            <th class="rownum hidden 2xl:table-cell">#</th>
                            <th class="text-left">Kode</th>
                            <th class="text-left">Nama Akun</th>
                            <th class="text-left">Kategori</th>
                            <th class="text-center">D/K</th>
                            <th class="text-right">Saldo Awal</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            <tr>
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $account->id }}" form="bulk-form"></td>
                                <td class="rownum hidden font-mono text-muted-foreground 2xl:table-cell">{{ $loop->iteration }}</td>
                                <td class="font-mono font-medium text-primary">{{ $account->code }}</td>
                                <td class="text-foreground font-medium">
                                    {{ $account->name }}
                                    @if ($account->is_retained_earnings || $account->is_current_earnings)
                                        <span class="badge-adjustment ml-1">Akun sistem</span>
                                    @endif
                                </td>
                                <td class="max-w-[11rem]"><span class="badge-adjustment !whitespace-normal !text-left">{{ \App\Models\Account::CATEGORY_LABEL[$account->category] ?? $account->category }}</span></td>
                                <td class="text-center font-mono font-semibold">{{ $account->normal_balance }}</td>
                                <td class="num font-mono">{{ \App\Support\Money::format($account->opening_balance, false) }}</td>
                                <td class="text-center">{!! $account->is_active ? '<span class="badge-approved">Aktif</span>' : '<span class="badge-rejected">Nonaktif</span>' !!}</td>
                                <td class="text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('ledger.account', $account) }}" class="btn-secondary !px-2.5 !py-1 text-xs">Buku Besar</a>
                                    <a href="{{ route('accounts.edit', $account) }}" class="btn-secondary !px-2.5 !py-1 text-xs">Edit</a>
                                    @unless ($account->is_retained_earnings)
                                        <form method="POST" action="{{ route('accounts.destroy', $account) }}" class="inline" onsubmit="return confirm('Nonaktifkan/hapus akun {{ addslashes($account->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger !px-2.5 !py-1 text-xs">Hapus</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted-foreground py-10">
                                    Belum ada akun. Mulai dengan membuat akun per kategori (1=Aset, 2=Hutang, 3=Ekuitas, 4=Pendapatan, 5=Biaya Produksi, 6=Biaya Operasional, 7=Pendapatan Lain, 8=Beban Lain).
                                    @if ($canInstallTemplate && auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('accounts.install-template') }}" class="mt-4"
                                              onsubmit="return confirm('Pasang COA template 39 akun (UMKM jasa)? Akun bisa diubah atau dinonaktifkan setelahnya.');">
                                            @csrf
                                            <button type="submit" class="btn-primary">Pasang COA template (39 akun)</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ number_format($total) }} akun terdaftar</span>
                <span>Saldo awal membentuk jurnal saldo awal otomatis</span>
            </div>
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        @include('partials.bulk-bar', [
            'slot' => new Illuminate\Support\HtmlString(
                '<button type="button" onclick="bulkSubmit(\''.route('accounts.bulk-update').'?action=activate\', \'Aktifkan semua akun yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('accounts.bulk-update').'?action=deactivate\', \'Nonaktifkan semua akun yang dipilih?\')" class="btn-secondary !px-3 !py-1.5 text-[12px]">Nonaktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('accounts.bulk-destroy').'\', \'Hapus akun yang dipilih? Akun dengan histori jurnal hanya akan dinonaktifkan.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
            ),
        ])
    @endif

    @if (auth()->user()->isAdmin())
        <x-form-modal name="create-account" title="Akun Baru" maxWidth="3xl">
            <div class="flex justify-end mb-3">
                <button type="button" id="bulk-toggle" class="btn-secondary text-xs">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="space-y-4">
                <form method="POST" action="{{ route('accounts.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="code" class="label">Kode Akun <span class="text-rose-500">*</span></label>
                            <input id="code" type="text" name="code" value="{{ old('code') }}" required placeholder="Contoh: 1-10100" class="input font-mono">
                            <p class="mt-1 text-xs text-muted-foreground">Terisi otomatis saat kategori dipilih, boleh diubah. Awalan harus sesuai kategori (1=Aset, 2=Hutang, 3=Ekuitas, dll).</p>
                        </div>

                        <div>
                            <label for="name" class="label">Nama Akun <span class="text-rose-500">*</span></label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Kas Operasional" class="input">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="category" class="label">Kategori <span class="text-rose-500">*</span></label>
                            <select id="category" name="category" required class="input" data-suggest-url="{{ route('accounts.next-code') }}">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach (\App\Models\Account::CATEGORY_LABEL as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }} (awalan {{ \App\Models\Account::CATEGORY_PREFIX[$value] }})</option>
                                @endforeach
                            </select>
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
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="opening_balance" class="label">Saldo Awal <span class="text-muted-foreground font-normal">(neraca saldo, opsional)</span></label>
                            <input id="opening_balance" type="text" name="opening_balance" value="{{ old('opening_balance') }}" data-money data-money-negative class="input font-mono" placeholder="0,00">
                            <p class="mt-1 text-xs text-muted-foreground">Diisi pada sisi saldo normal akun. Selisih D/K otomatis masuk Laba Ditahan.</p>
                        </div>

                        <div>
                            <label for="report_note" class="label">Catatan Laporan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                            <input id="report_note" type="text" name="report_note" value="{{ old('report_note') }}" class="input" placeholder="mis. Termasuk saldo belum dikonfirmasi">
                        </div>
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
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

            @include('partials.bulk-panel', [
                'bulkColumns' => ['Kode', 'Nama', 'Kategori', 'Saldo Normal (D/K)', 'Saldo Awal (ops.)', 'Catatan Laporan (ops.)'],
                'bulkExample' => "1-10100\tKas\taset lancar\tD\t5000000\n1-20100\tPeralatan\taset tidak lancar\tD\t12500000",
                'bulkHint' => 'Paste baris dari Excel: kode, nama, kategori (Aset Lancar, Aset Tidak Lancar, Hutang, Ekuitas, Pendapatan, Biaya Produksi, Biaya Operasional, Pendapatan Lain, Beban Lain), saldo normal D/K (opsional), saldo awal (opsional). Kolom dipisah TAB.',
            ])
        </x-form-modal>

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
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
