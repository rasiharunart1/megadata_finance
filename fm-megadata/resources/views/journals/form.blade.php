@php
    $editMode = isset($journal);
    $typeLabels = ['opening' => 'Saldo Awal', 'transaction' => 'Transaksi', 'adjustment' => 'Adjustment', 'closing' => 'Penutup', 'depreciation' => 'Penyusutan'];
    // SoD: operator hanya boleh membuat jurnal saldo awal/transaksi (keputusan workflow Gemini gap 1)
    $typeOptions = auth()->user()->isAdmin()
        ? $typeLabels
        : ['opening' => $typeLabels['opening'], 'transaction' => $typeLabels['transaction']];
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

    // Flatten account tree to options grouped by top-level parent
    $accountOptions = [];
    foreach ($accounts as $parent) {
        $group = $parent->code . ' - ' . $parent->name;
        $accountOptions[$group][$parent->id] = $parent->code . ' - ' . $parent->name;
        foreach ($parent->children as $child) {
            $accountOptions[$group][$child->id] = str_repeat('&nbsp;&nbsp;', 1) . $child->code . ' - ' . $child->name;
            foreach ($child->children as $grandchild) {
                $accountOptions[$group][$grandchild->id] = str_repeat('&nbsp;&nbsp;', 2) . $grandchild->code . ' - ' . $grandchild->name;
            }
        }
    }

    $existingLines = $editMode ? $journal->lines->map(fn ($l) => ['account_id' => $l->account_id, 'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'ref' => $l->ref])->toArray() : [];
    $jsLines = json_encode($existingLines);
@endphp
<form method="POST" action="{{ $editMode ? route('journals.update', $journal) : route('journals.store') }}" id="journal-form" data-ajax>
    @csrf
    @if ($editMode)
        @method('PUT')
    @endif

    <div class="card space-y-4">
        <h2 class="font-semibold text-brand-950">Informasi Jurnal</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="transaction_date">Tanggal Transaksi</label>
                <input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', $editMode ? $journal->transaction_date->format('Y-m-d') : now()->format('Y-m-d')) }}" class="input" required>
                @error('transaction_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="type">Tipe Jurnal</label>
                <select id="type" name="type" class="input" required>
                    @foreach ($typeOptions as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $editMode ? $journal->type : 'transaction') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            @if (! $editMode)
                <div>
                    <label class="label" for="period_select">Periode</label>
                    <select id="period_select" class="input" required>
                        @forelse ($openPeriods as $p)
                            <option value="{{ $p->year }}-{{ $p->month }}" data-year="{{ $p->year }}" data-month="{{ $p->month }}">{{ $months[$p->month] }} {{ $p->year }}{{ $p->status === 'adjustment' ? ' (adjustment)' : '' }}</option>
                        @empty
                            <option value="">Tidak ada periode terbuka</option>
                        @endforelse
                    </select>
                    <input type="hidden" name="year" id="period_year">
                    <input type="hidden" name="month" id="period_month">
                    @error('month') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="{{ $editMode ? 'sm:col-span-2' : '' }}">
                <label class="label" for="description">Deskripsi</label>
                <input id="description" name="description" type="text" value="{{ old('description', $editMode ? $journal->description : '') }}" placeholder="Contoh: Pembayaran tagihan upstream bulan ini" class="input">
                @error('description') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="card space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-brand-950">Baris Jurnal (Double Entry)</h2>
            <button type="button" id="add-line" class="btn-secondary text-sm">+ Baris</button>
        </div>

        <details id="paste-lines-section" class="rounded-xl">
            <summary class="px-4 py-2 text-sm font-medium text-[#1E293B] cursor-pointer select-none">
                Paste baris dari Excel (kode akun, debit, kredit)
            </summary>
            <div class="px-4 pb-4 space-y-2">
                <textarea id="paste-lines-input" rows="5" class="input font-mono text-sm" placeholder="1-10100	1500000
2-21000		1500000" spellcheck="false"></textarea>
                <p class="text-xs text-[#64748B]">Format per baris: kode_akun [TAB] debit [TAB] kredit. Angka format Indonesia diterima (contoh: 1.500.000). Kode akun yang tidak ditemukan akan dilaporkan.</p>
                <div class="flex gap-2">
                    <button type="button" id="paste-lines-add" class="btn-secondary text-sm">Tambahkan ke Tabel</button>
                    <button type="button" id="paste-lines-clear" class="btn-secondary text-sm">Kosongkan</button>
                </div>
                <div id="paste-lines-msg" class="hidden text-sm"></div>
            </div>
        </details>

        <details id="tax-calc-section" class="rounded-xl">
            <summary class="px-4 py-2 text-sm font-medium text-[#1E293B] cursor-pointer select-none">
                Kalkulator Otomatis (Nota PPN / BHP USO) — sistem menghitung DPP &amp; pajak
            </summary>
            <div class="px-4 pb-4 space-y-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="calc-mode">Jenis Kalkulasi</label>
                        <select id="calc-mode" class="input">
                            <option value="ppn_inclusive">Nota termasuk PPN (pecah DPP + PPN)</option>
                            <option value="ppn_exclusive">Nilai belum termasuk PPN (tambah PPN)</option>
                            <option value="bhp_uso">BHP + USO dari pendapatan</option>
                        </select>
                    </div>
                    <div id="calc-direction-wrap">
                        <label class="label" for="calc-direction">Jenis Nota</label>
                        <select id="calc-direction" class="input">
                            <option value="masukan">Nota Belanja (PPN Masukan)</option>
                            <option value="keluaran">Nota Penjualan (PPN Keluaran)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="calc-amount">Nilai Nota (Rp)</label>
                        <input id="calc-amount" type="number" step="0.01" min="0" class="input font-mono" placeholder="Contoh: 1110000">
                    </div>
                    <div>
                        <label class="label" for="calc-main-account">Akun Utama (beban/aset/pendapatan)</label>
                        <select id="calc-main-account" class="input">
                            <option value="">— pilih akun —</option>
                            @foreach ($accountOptions as $group => $opts)
                                <optgroup label="{{ $group }}">
                                    @foreach ($opts as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div id="calc-payment-wrap">
                        <label class="label" for="calc-payment-account">Akun Pembayaran (kas/bank/piutang/hutang)</label>
                        <select id="calc-payment-account" class="input">
                            <option value="">— pilih akun —</option>
                            @foreach ($accountOptions as $group => $opts)
                                <optgroup label="{{ $group }}">
                                    @foreach ($opts as $id => $label)
                                        <option value="{{ $id }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div id="calc-preview" class="hidden rounded-xl bg-[#F1F5F9] px-4 py-3 text-sm font-mono space-y-1"></div>
                <div class="flex items-center gap-2">
                    <button type="button" id="calc-add" class="btn-primary text-sm">Tambahkan ke Jurnal</button>
                    <span id="calc-msg" class="text-sm"></span>
                </div>
                <p class="text-xs text-[#64748B]">Sistem memecah nilai nota otomatis (padanan formula Excel <span class="font-mono">DPP = nilai / 1.11</span>, <span class="font-mono">BHP = pendapatan × 0,0175</span>, <span class="font-mono">USO = pendapatan × 0,005</span>) lalu menambahkan baris jurnal seimbang. Rate dibaca dari menu Pajak sesuai tanggal transaksi.</p>
            </div>
        </details>

        @error('lines')
            <div class="border-l-4 border-rose-500 bg-rose-50 text-sm text-rose-700 px-4 py-2">{{ $message }}</div>
        @enderror

        <div class="overflow-x-auto">
            <table class="table-fin min-w-[560px]" id="lines-table">
                <thead>
                    <tr>
                        <th class="w-8">#</th>
                        <th>Akun</th>
                        <th class="w-28">Ref</th>
                        <th class="text-right w-40">Debit (Rp)</th>
                        <th class="text-right w-40">Kredit (Rp)</th>
                        <th class="w-12"></th>
                    </tr>
                </thead>
                <tbody id="lines-body"></tbody>
                <tfoot>
                    <tr class="font-semibold">
                        <td colspan="2" class="text-right">Total</td>
                        <td class="text-right font-mono" id="total-debit">0,00</td>
                        <td class="text-right font-mono" id="total-credit">0,00</td>
                        <td></td>
                    </tr>
                    <tr id="balance-row" class="hidden">
                        <td colspan="5" class="text-center text-sm font-medium py-2" id="balance-msg"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('journals.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan sebagai Draft' }}</button>
        </div>
    </div>
</form>

<script>
    window.accountOptions = {!! json_encode($accountOptions) !!};
    window.existingLines = {!! $jsLines !!};
    window.accountByCode = {!! json_encode($accounts->flatMap(fn ($p) => collect([$p])->merge($p->children)->flatMap(fn ($a) => collect([$a])->merge($a->children))->mapWithKeys(fn ($a) => [$a->code => $a->id]))->all()) !!};
    window.taxCalcConfig = {
        urls: {
            taxConfig: '{{ route('journals.tax-config') }}',
            calculate: '{{ route('journals.calculate') }}',
        },
        csrf: '{{ csrf_token() }}',
    };
</script>
<script src="{{ asset('js/journal-form.js') }}" defer></script>
