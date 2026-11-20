@php
    $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    $openPeriods = \App\Models\Period::whereIn('status', ['open', 'adjustment'])->orderByDesc('year')->orderByDesc('month')->get();
@endphp
<x-app-layout title="Aset & Penyusutan">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-xl font-semibold text-foreground tracking-tight">Aset & Penyusutan</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Daftar aset tetap dan jadwal penyusutan bulanan.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-asset')" class="btn-primary">+ Aset Baru</button>
            @endif
        </div>

        <div class="card">
            <form method="GET" action="{{ route('assets.index') }}" class="sheet-toolbar">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode/nama aset..." class="input !w-64">
                <label class="flex items-center gap-2 text-sm text-muted-foreground">
                    <input type="checkbox" name="include_inactive" value="1" @checked(request('include_inactive')) class="rounded border-slate-300 text-primary focus:ring-brand-500">
                    Tampilkan nonaktif
                </label>
                <button type="submit" class="btn-secondary">Filter</button>
            </form>

            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua aset"></th>
                            <th class="rownum">#</th>
                            <th class="text-left">Kode</th>
                            <th class="text-left">Nama</th>
                            <th class="text-left">Akun Aset</th>
                            <th class="num">Cost</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Umur (bln)</th>
                            <th class="num">Penyusutan/bln</th>
                            <th class="num">Akumulasi</th>
                            <th class="num">Nilai Buku</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assets as $asset)
                            <tr>
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $asset->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $assets->firstItem() + $loop->index }}</td>
                                <td class="font-mono text-xs font-semibold text-foreground">{{ $asset->code }}</td>
                                <td class="font-medium text-foreground">{{ $asset->name }}</td>
                                <td class="text-muted-foreground font-mono text-xs">{{ $asset->assetAccount?->code ?? '—' }}</td>
                                <td class="num font-mono text-xs">{{ number_format($asset->acquisition_cost, 2, ',', '.') }}</td>
                                <td class="text-center text-xs font-mono">{{ rtrim(rtrim(number_format((float) ($asset->quantity ?? 1), 2, '.', ''), '0'), '.') ?: '0' }}{{ $asset->unit ? ' ' . $asset->unit : '' }}</td>
                                <td class="text-center font-mono text-xs">{{ $asset->useful_life_months }}</td>
                                <td class="num font-mono text-xs">{{ number_format($asset->nextMonthlyDepreciation(), 2, ',', '.') }}</td>
                                <td class="num font-mono text-xs">{{ number_format($asset->accumulatedDepreciation(), 2, ',', '.') }}</td>
                                <td class="num font-mono text-xs font-semibold text-foreground">{{ number_format($asset->bookValue(), 2, ',', '.') }}</td>
                                <td class="text-center">
                                    @if ($asset->isDisposed())
                                        <span class="badge-reversed">Dilepas</span>
                                    @elseif ($asset->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('assets.edit', $asset) }}" class="btn-secondary !px-2 !py-1 text-xs">Edit</a>
                                    @if ($asset->is_active && ! $asset->isDisposed())
                                    <a href="{{ route('assets.dispose.form', $asset) }}" class="btn-secondary !px-2 !py-1 text-xs">Lepas</a>
                                    @endif
                                    @if ($asset->is_active)
                                    <form method="POST" action="{{ route('assets.destroy', $asset) }}" class="inline"
                                          onsubmit="return confirm('Hapus aset {{ $asset->code }}? Aset dengan histori penyusutan akan dinonaktifkan, sisanya dihapus permanen.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger !px-2 !py-1 text-xs">Hapus</button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center text-muted-foreground py-8">Belum ada aset. Klik "+ Aset Baru" untuk menambah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $assets->total() }} aset</span>
                <span>Halaman {{ $assets->currentPage() }} dari {{ $assets->lastPage() }}</span>
            </div>
            <div class="mt-4">{{ $assets->links() }}</div>
        </div>

        @if (auth()->user()->isAdmin())
        <div class="card p-5">
            <h3 class="font-semibold text-foreground mb-1 text-base">Generate Jurnal Penyusutan Bulanan</h3>
            <p class="text-xs text-muted-foreground mb-4">Membuat jurnal draft (tipe Penyusutan) untuk semua aset aktif pada periode terpilih. Debit akun beban penyusutan, kredit akun akumulasi penyusutan. Jurnal tetap butuh approval.</p>
            @if ($openPeriods->isEmpty())
                <p class="text-xs text-destructive bg-rose-50 border border-rose-200 rounded-md p-3">Belum ada periode open. Buat periode dulu di menu Periode.</p>
            @else
                <form method="POST" action="{{ route('assets.generate-depreciation') }}" class="flex flex-wrap items-end gap-3"
                      onsubmit="return confirm('Buat jurnal penyusutan untuk semua aset aktif pada periode terpilih?');">
                    @csrf
                    <div>
                        <label for="dep-year" class="label">Tahun</label>
                        <select id="dep-year" name="year" class="input !w-28 font-mono">
                            @foreach ($openPeriods->pluck('year')->unique()->sortDesc() as $y)
                                <option value="{{ $y }}" @selected($y == now()->year)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dep-month" class="label">Bulan</label>
                        <select id="dep-month" name="month" class="input !w-36">
                            @foreach ($months as $num => $label)
                                <option value="{{ $num }}" @selected($num == now()->month)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-primary text-xs">Generate Penyusutan</button>
                </form>
            @endif
        </div>
        @endif
    </div>

    @if (auth()->user()->isAdmin())
        @include('partials.bulk-bar', [
            'slot' => new Illuminate\Support\HtmlString(
                '<button type="button" onclick="bulkSubmit(\''.route('assets.bulk-update').'?action=activate\', \'Aktifkan semua aset yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('assets.bulk-update').'?action=deactivate\', \'Nonaktifkan semua aset yang dipilih?\')" class="btn-secondary !px-3 !py-1.5 text-[12px]">Nonaktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('assets.bulk-destroy').'\', \'Hapus aset yang dipilih? Aset dengan histori penyusutan akan dinonaktifkan, sisanya dihapus permanen.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
            ),
        ])
    @endif

    @if (auth()->user()->isAdmin())
        <x-form-modal name="create-asset" title="Aset Baru" maxWidth="4xl">
            <div class="flex justify-end mb-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="space-y-4">
                <form method="POST" action="{{ route('assets.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="code" class="label">Kode Aset</label>
                            <input id="code" type="text" name="code" value="{{ old('code') }}" required class="input font-mono font-medium" placeholder="AST-001">
                        </div>
                        <div>
                            <label for="name" class="label">Nama Aset</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input" placeholder="Router Core">
                        </div>
                    </div>

                    <div>
                        <label for="asset_account_id" class="label">Akun Aset (Debit saat perolehan)</label>
                        <select id="asset_account_id" name="asset_account_id" required class="input">
                            <option value="">-- Pilih akun aset --</option>
                            @foreach ($assetAccounts as $account)
                                <option value="{{ $account->id }}" @selected(old('asset_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="accumulated_depreciation_account_id" class="label">Akun Akumulasi Penyusutan (Kredit saat penyusutan)</label>
                        <select id="accumulated_depreciation_account_id" name="accumulated_depreciation_account_id" required class="input">
                            <option value="">-- Pilih akun kontra aset --</option>
                            @foreach ($contraAccounts as $account)
                                <option value="{{ $account->id }}" @selected(old('accumulated_depreciation_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="expense_account_id" class="label">Akun Beban Penyusutan (Debit saat penyusutan)</label>
                        <select id="expense_account_id" name="expense_account_id" required class="input">
                            <option value="">-- Pilih akun beban --</option>
                            @foreach ($expenseAccounts as $account)
                                <option value="{{ $account->id }}" @selected(old('expense_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="acquisition_date" class="label">Tanggal Perolehan</label>
                            <input id="acquisition_date" type="date" name="acquisition_date" value="{{ old('acquisition_date') }}" required class="input">
                        </div>
                        <div>
                            <label for="acquisition_cost" class="label">Harga Perolehan (Total)</label>
                            <input id="acquisition_cost" type="text" data-money name="acquisition_cost" value="{{ old('acquisition_cost') }}" required class="input font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="quantity" class="label">Kuantitas <span class="text-muted-foreground font-normal">(ops.)</span></label>
                            <input id="quantity" type="text" data-money name="quantity" value="{{ old('quantity') }}" class="input font-mono" placeholder="1">
                        </div>
                        <div>
                            <label for="unit" class="label">Satuan <span class="text-muted-foreground font-normal">(ops.)</span></label>
                            <input id="unit" type="text" name="unit" value="{{ old('unit') }}" class="input" placeholder="unit / pcs">
                        </div>
                        <div>
                            <label for="unit_price" class="label">Harga Satuan <span class="text-muted-foreground font-normal">(ops.)</span></label>
                            <input id="unit_price" type="text" data-money name="unit_price" value="{{ old('unit_price') }}" class="input font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="useful_life_months" class="label">Umur Ekonomis (bulan)</label>
                            <input id="useful_life_months" type="number" min="1" max="600" name="useful_life_months" value="{{ old('useful_life_months') }}" required class="input font-mono">
                        </div>
                        <div>
                            <label for="salvage_value" class="label">Nilai Residu <span class="text-muted-foreground font-normal">(opsional)</span></label>
                            <input id="salvage_value" type="text" data-money name="salvage_value" value="{{ old('salvage_value', 0) }}" class="input font-mono">
                        </div>
                    </div>

                    <div>
                        <label for="method" class="label">Metode Penyusutan</label>
                        <select id="method" name="method" class="input">
                            @foreach (\App\Models\Asset::METHODS as $value => $label)
                                <option value="{{ $value }}" @selected(old('method', 'straight_line') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-muted-foreground">Saldo menurun mengabaikan isian "Penyusutan per Bulan".</p>
                    </div>

                    <div>
                        <label for="monthly_depreciation" class="label">Penyusutan per Bulan <span class="text-muted-foreground font-normal">(opsional — default: (cost - residu) / umur)</span></label>
                        <input id="monthly_depreciation" type="text" data-money name="monthly_depreciation" value="{{ old('monthly_depreciation') }}" class="input font-mono" placeholder="Otomatis jika kosong">
                    </div>

                    <div>
                        <label for="notes" class="label">Catatan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                        <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes') }}</textarea>
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300 text-primary focus:ring-brand-500">
                            Aset aktif
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

            @include('partials.bulk-panel', [
                'bulkColumns' => ['Kode', 'Nama', 'Kode Akun Aset', 'Kode Akun Akum.', 'Kode Akun Beban', 'Harga', 'Kuantitas (ops.)', 'Satuan (ops.)', 'Harga Satuan (ops.)', 'Tanggal', 'Umur (bln)', 'Residu (ops.)', 'Penyusutan/bln (ops.)', 'Mulai Penyusutan (ops.)', 'Catatan (ops.)'],
                'bulkExample' => "AST-001	Router Core	1-13100	1-13900	6-11100	15000000	1	unit	15000000	2025-01-15	60	500000",
                'bulkHint' => 'Paste baris dari Excel: kode, nama, kode akun aset, kode akun akumulasi, kode akun beban, harga, tanggal (YYYY-MM-DD / DD/MM/YYYY), umur bulan, lalu opsional: residu, penyusutan per bulan, tanggal mulai penyusutan, catatan. Kolom dipisah TAB.',
            ])
        </x-form-modal>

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
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
