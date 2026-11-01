<x-app-layout title="Chart of Accounts">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Chart of Accounts</h2>
                <p class="text-sm text-[#64748B]">{{ number_format($total) }} akun ? struktur pohon sesuai file Excel.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-account')" class="btn-primary">+ Akun Baru</button>
            @endif
        </div>

        <div class="card">
            <form method="GET" action="{{ route('accounts.index') }}" class="sheet-toolbar">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / nama akun..." class="input !w-64">
                <select name="category" class="input !w-48">
                    <option value="">Semua Kategori</option>
                    @foreach (\App\Http\Controllers\AccountController::CATEGORY_LABEL as $value => $label)
                        <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 text-sm text-[#64748B]">
                    <input type="checkbox" name="include_inactive" value="1" @checked(request('include_inactive')) class="rounded border-[#E2E8F0] text-brand-600">
                    Tampilkan nonaktif
                </label>
                <button type="submit" class="btn-secondary">Filter</button>
            </form>

            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua akun"></th>
                            <th class="rownum">#</th>
                            <th class="text-left">Kode</th>
                            <th class="text-left">Nama Akun</th>
                            <th class="text-left">Kategori</th>
                            <th class="text-center">D/K</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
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
                                echo '<td class="rownum">' . $rowIndex . '</td>';
                                echo '<td class="font-mono font-medium">' . str_repeat('&nbsp;&nbsp;&nbsp;', $depth) . $account->code . '</td>';
                                echo '<td>' . str_repeat('&nbsp;&nbsp;&nbsp;', $depth) . ($depth > 0 ? '? ' : '') . e($account->name) . '</td>';
                                echo '<td><span class="badge-adjustment">' . \App\Http\Controllers\AccountController::CATEGORY_LABEL[$account->category] . '</span></td>';
                                echo '<td class="text-center font-mono">' . $account->normal_balance . '</td>';
                                echo '<td class="text-center">' . ($account->is_active ? '<span class="badge-approved">Aktif</span>' : '<span class="badge-rejected">Nonaktif</span>') . '</td>';
                                echo '<td class="text-right whitespace-nowrap">';
                                echo '<a href="' . route('ledger.account', $account) . '" class="btn-secondary !px-2 !py-1 text-xs">Buku Besar</a> ';
                                echo '<a href="' . route('accounts.edit', $account) . '" class="btn-secondary !px-2 !py-1 text-xs">Edit</a> ';
                                echo '<form method="POST" action="' . route('accounts.destroy', $account) . '" class="inline" onsubmit="return confirm(\'Nonaktifkan/hapus akun ' . addslashes($account->name) . '?\');">';
                                echo csrf_field() . method_field('DELETE');
                                echo '<button type="submit" class="btn-danger !px-2 !py-1 text-xs">Hapus</button></form>';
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
                                <td colspan="8" class="text-center text-[#64748B] py-8">
                                    Belum ada akun. Mulai dengan membuat akun induk per kategori (1=Aset, 2=Hutang, 3=Ekuitas, 4=Pendapatan, 5-6=Biaya, 7-8=Lain-lain, 9=BHP USO).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ number_format($total) }} akun</span>
                <span>Struktur pohon sesuai file Excel</span>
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
        <x-form-modal name="create-account" title="Akun Baru" maxWidth="2xl">
            <div class="flex justify-end mb-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="card">
                <form method="POST" action="{{ route('accounts.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div>
                        <label for="code" class="label">Kode Akun</label>
                        <input id="code" type="text" name="code" value="{{ old('code') }}" required placeholder="contoh: 1-10100" class="input font-mono">
                        <p class="mt-1 text-xs text-[#64748B]">Format: angka dengan tanda hubung. Awalan harus sesuai kategori.</p>
                    </div>

                    <div>
                        <label for="name" class="label">Nama Akun</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input">
                    </div>

                    <div>
                        <label for="category" class="label">Kategori</label>
                        <select id="category" name="category" required class="input">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach (\App\Http\Controllers\AccountController::CATEGORY_LABEL as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }} (awalan {{ \App\Http\Controllers\AccountController::CATEGORY_PREFIX[$value] }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="normal_balance" class="label">Saldo Normal</label>
                        <select id="normal_balance" name="normal_balance" required class="input">
                            <option value="D" @selected(old('normal_balance') === 'D')>D ? Debit (Aset & Biaya)</option>
                            <option value="K" @selected(old('normal_balance') === 'K')>K ? Kredit (Hutang, Ekuitas & Pendapatan)</option>
                        </select>
                    </div>

                    <div>
                        <label for="parent_id" class="label">Parent Akun <span class="text-[#64748B] font-normal">(opsional ? untuk sub-akun)</span></label>
                        <select id="parent_id" name="parent_id" class="input">
                            <option value="">-- Tanpa Parent (akun induk) --</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" @selected(old('parent_id') == $parent->id)>{{ $parent->code }} ? {{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="report_note" class="label">Catatan Laporan <span class="text-[#64748B] font-normal">(opsional ? tampil di Neraca/Laba Rugi)</span></label>
                        <input id="report_note" type="text" name="report_note" value="{{ old('report_note') }}" class="input" placeholder="mis. Termasuk saldo belum dikonfirmasi">
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                            Akun aktif
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

            @include('partials.bulk-panel', [
                'bulkColumns' => ['Kode', 'Nama', 'Kategori', 'Saldo Normal (D/K)', 'Kode Induk (ops.)', 'Catatan Laporan (ops.)'],
                'bulkExample' => "1-10100\tKas\taset\tD\n1-10110\tBank BCA\taset\tD\t1-10100",
                'bulkHint' => 'Paste baris dari Excel: kode, nama, kategori (key atau label), saldo normal D/K (opsional, otomatis dari kategori), kode induk (opsional). Kolom dipisah TAB.',
            ])
        </x-form-modal>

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
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
