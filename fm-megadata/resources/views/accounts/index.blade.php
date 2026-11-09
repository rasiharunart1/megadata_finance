<x-app-layout title="Chart of Accounts">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Chart of Accounts</h1>
                <p class="text-sm text-slate-500 mt-1">{{ number_format($total) }} akun — hierarki bagan akun sesuai standar pembukuan.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-account')" class="btn-primary">+ Akun Baru</button>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-card-border">
                <form method="GET" action="{{ route('accounts.index') }}" class="flex flex-wrap items-center gap-3">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / nama akun..." class="input !w-64">
                    <select name="category" class="input !w-48">
                        <option value="">Semua Kategori</option>
                        @foreach (\App\Http\Controllers\AccountController::CATEGORY_LABEL as $value => $label)
                            <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="include_inactive" value="1" @checked(request('include_inactive')) class="rounded border-card-border text-brand-600 focus:ring-brand-500">
                        Tampilkan nonaktif
                    </label>
                    <button type="submit" class="btn-secondary">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua akun"></th>
                            <th class="rownum font-heading">#</th>
                            <th class="text-left font-heading">Kode</th>
                            <th class="text-left font-heading">Nama Akun</th>
                            <th class="text-left font-heading">Kategori</th>
                            <th class="text-center font-heading">D/K</th>
                            <th class="text-center font-heading">Status</th>
                            <th class="text-right font-heading">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $rowIndex = 0;
                            $renderNode = function ($node, $depth) use (&$renderNode, &$rowIndex) {
                                $account = $node['account'];
                                $rowIndex++;
                                echo '<tr>';
                                echo '<td class="rownum"><input type="checkbox" name="ids[]" value="' . $account->id . '" form="bulk-form"></td>';
                                echo '<td class="rownum font-mono text-slate-400">' . $rowIndex . '</td>';
                                echo '<td class="font-mono font-medium text-brand-700">' . str_repeat('&nbsp;&nbsp;&nbsp;', $depth) . $account->code . '</td>';
                                echo '<td class="text-brand-950 font-medium">' . str_repeat('&nbsp;&nbsp;&nbsp;', $depth) . ($depth > 0 ? '↳ ' : '') . e($account->name) . '</td>';
                                echo '<td><span class="badge-adjustment">' . \App\Http\Controllers\AccountController::CATEGORY_LABEL[$account->category] . '</span></td>';
                                echo '<td class="text-center font-mono font-semibold">' . $account->normal_balance . '</td>';
                                echo '<td class="text-center">' . ($account->is_active ? '<span class="badge-approved">Aktif</span>' : '<span class="badge-rejected">Nonaktif</span>') . '</td>';
                                echo '<td class="text-right whitespace-nowrap space-x-1">';
                                echo '<a href="' . route('ledger.account', $account) . '" class="btn-secondary !px-2.5 !py-1 text-xs">Buku Besar</a> ';
                                echo '<a href="' . route('accounts.edit', $account) . '" class="btn-secondary !px-2.5 !py-1 text-xs">Edit</a> ';
                                echo '<form method="POST" action="' . route('accounts.destroy', $account) . '" class="inline" onsubmit="return confirm(\'Nonaktifkan/hapus akun ' . addslashes($account->name) . '?\');">';
                                echo csrf_field() . method_field('DELETE');
                                echo '<button type="submit" class="btn-danger !px-2.5 !py-1 text-xs">Hapus</button></form>';
                                echo '</td></tr>';
                                foreach ($node['children'] as $child) {
                                    $renderNode($child, $depth + 1);
                                }
                            };
                        @endphp
                        @forelse ($tree as $node)
                            @php $renderNode($node, 0); @endphp
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-slate-400 py-10">
                                    Belum ada akun. Mulai dengan membuat akun induk per kategori (1=Aset, 2=Hutang, 3=Ekuitas, 4=Pendapatan, 5-6=Biaya, 7-8=Lain-lain, 9=BHP USO).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ number_format($total) }} akun terdaftar</span>
                <span>Hierarki bagan akun tersusun</span>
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
                            <p class="mt-1 text-xs text-slate-500">Awalan harus sesuai kategori.</p>
                        </div>

                        <div>
                            <label for="name" class="label">Nama Akun <span class="text-rose-500">*</span></label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Kas Operasional" class="input">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="category" class="label">Kategori <span class="text-rose-500">*</span></label>
                            <select id="category" name="category" required class="input">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach (\App\Http\Controllers\AccountController::CATEGORY_LABEL as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }} (awalan {{ \App\Http\Controllers\AccountController::CATEGORY_PREFIX[$value] }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="normal_balance" class="label">Saldo Normal <span class="text-rose-500">*</span></label>
                            <select id="normal_balance" name="normal_balance" required class="input">
                                <option value="D" @selected(old('normal_balance') === 'D')>D — Debit (Aset & Biaya)</option>
                                <option value="K" @selected(old('normal_balance') === 'K')>K — Kredit (Hutang, Ekuitas & Pendapatan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="parent_id" class="label">Parent Akun <span class="text-slate-500 font-normal">(opsional)</span></label>
                            <select id="parent_id" name="parent_id" class="input">
                                <option value="">-- Tanpa Parent (akun induk) --</option>
                                @foreach ($parents as $parent)
                                    <option value="{{ $parent->id }}" @selected(old('parent_id') == $parent->id)>{{ $parent->code }} — {{ $parent->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="report_note" class="label">Catatan Laporan <span class="text-slate-500 font-normal">(opsional)</span></label>
                            <input id="report_note" type="text" name="report_note" value="{{ old('report_note') }}" class="input" placeholder="mis. Termasuk saldo belum dikonfirmasi">
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 text-sm text-brand-950 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-card-border text-brand-600 focus:ring-brand-500">
                            Akun aktif
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-card-border">
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

            @include('partials.bulk-panel', [
                'bulkColumns' => ['Kode', 'Nama', 'Kategori', 'Saldo Normal (D/K)', 'Kode Induk (ops.)', 'Catatan Laporan (ops.)'],
                'bulkExample' => "1-10100\tKas\taset\tD\n1-10110\tBank BCA\taset\tD\t1-10100",
                'bulkHint' => 'Paste baris dari Excel: kode, nama, kategori (Aset, Hutang, Ekuitas, Pendapatan, Biaya Produksi, Biaya Operasional, dll. atau ketik "Biaya" untuk kode awalan 5/6/8), saldo normal D/K (opsional), kode induk (opsional). Kolom dipisah TAB.',
            ])
        </x-form-modal>

        <script>
            window.bulkConfig = {
                url: '{{ route('accounts.bulk') }}',
                example: "1-10100\tKas\taset\tD\n1-10110\tBank BCA\taset\tD\t1-10100",
                columns: [
                    { label: 'Kode', type: 'text', required: true },
                    { label: 'Nama', type: 'text', required: true },
                    { label: 'Kategori', type: 'select', required: true, options: [
                        'aset', 'hutang', 'ekuitas', 'pendapatan', 'biaya_produksi', 'biaya_operasional', 'pendapatan_lain', 'beban_lain', 'beban_bhp_uso',
                        'Aset', 'Hutang', 'Ekuitas', 'Pendapatan', 'Biaya Produksi', 'Biaya Operasional', 'Pendapatan Lain', 'Beban Lain', 'Beban BHP USO',
                        'Biaya', 'Beban', 'HPP', 'Aktiva', 'Modal', 'Kewajiban', 'Liabilitas', 'Beban Usaha', 'Biaya Usaha', 'Beban Pokok', 'Pendapatan Usaha', 'Penjualan', 'Operasional'
                    ] },
                    { label: 'Saldo Normal', type: 'select', required: false, options: ['D', 'K'] },
                    { label: 'Kode Induk', type: 'text', required: false }
                ]
            };
        </script>
        <script src="{{ asset('js/bulk-form.js') }}" defer></script>
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
