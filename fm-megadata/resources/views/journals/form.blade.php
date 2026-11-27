@php
    $editMode = isset($journal);
    $typeLabels = ['opening' => 'Saldo Awal', 'transaction' => 'Transaksi', 'adjustment' => 'Adjustment', 'closing' => 'Penutup', 'depreciation' => 'Penyusutan'];
    // Hanya admin yang boleh menginput jurnal (route dilindungi role:admin).
    // FIN-001: opening/closing hanya dibuat sistem. Jurnal sistem yang diedit tetap menampilkan tipenya sendiri.
    $typeOptions = collect($typeLabels)
        ->only(($editMode && in_array($journal->type, \App\Models\Journal::SYSTEM_TYPES, true)) ? [$journal->type] : \App\Models\Journal::MANUAL_TYPES)
        ->all();
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

    // Daftar akun datar dikelompokkan per kategori
    $accountOptions = [];
    foreach ($accounts as $account) {
        $group = \App\Models\Account::CATEGORY_LABEL[$account->category] ?? $account->category;
        $accountOptions[$group][$account->id] = $account->code . ' - ' . $account->name;
    }

    // Mode koreksi: form jurnal baru diisi salinan jurnal yang dibalik ($copyFrom), tinggal diperbaiki.
    $copyFrom = $editMode ? null : ($copyFrom ?? null);
    $lineSource = $editMode ? $journal : $copyFrom;
    $defaultDate = $copyFrom && in_array($copyFrom->period?->status, ['open', 'adjustment'], true)
        ? $copyFrom->transaction_date->format('Y-m-d')
        : now()->format('Y-m-d');
    $defaultType = $editMode ? $journal->type : ($copyFrom?->type ?? 'transaction');
    if (! array_key_exists($defaultType, $typeOptions)) {
        $defaultType = 'transaction';
    }
    $defaultDescription = $editMode ? $journal->description : ($copyFrom ? 'Koreksi '.$copyFrom->journal_no.($copyFrom->description ? ': '.$copyFrom->description : '') : '');

    $existingLines = $lineSource ? $lineSource->lines->map(fn ($l) => ['account_id' => $l->account_id, 'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'ref' => $l->ref])->values()->toArray() : [];
    $jsLines = json_encode($existingLines);
@endphp
<form method="POST" action="{{ $editMode ? route('journals.update', $journal) : route('journals.store') }}" id="journal-form" data-ajax class="space-y-6">
    @csrf
    @if ($editMode)
        @method('PUT')
    @endif

    <div class="card p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-foreground text-base">Informasi Jurnal</h2>
            <div class="text-xs text-muted-foreground space-y-0.5 sm:text-right" data-testid="journal-creator">
                <div>
                    Dibuat oleh
                    <span class="font-semibold text-foreground">{{ $editMode ? ($journal->creator?->name ?? '-') : auth()->user()->name }}</span>
                    <span class="badge-adjustment">{{ $editMode ? ($journal->creator?->roleLabel() ?? '-') : auth()->user()->roleLabel() }}</span>
                    @if ($editMode)
                        &middot; {{ $journal->created_at?->format('d/m/Y H:i') }}
                    @endif
                </div>
                @if ($editMode && $journal->editor)
                    <div>
                        Terakhir diubah oleh
                        <span class="font-semibold text-foreground">{{ $journal->editor->name }}</span>
                        <span class="badge-adjustment">{{ $journal->editor->roleLabel() }}</span>
                        &middot; {{ $journal->updated_at?->format('d/m/Y H:i') }}
                    </div>
                @endif
                @if ($editMode && $journal->status === 'approved')
                    <div>
                        Dikonfirmasi oleh
                        <span class="font-semibold text-foreground">{{ $journal->approver?->name ?? '-' }}</span>
                        @if ($journal->approver)
                            <span class="badge-adjustment">{{ $journal->approver->roleLabel() }}</span>
                        @endif
                    </div>
                @endif
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="transaction_date">Tanggal Transaksi</label>
                <input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', $editMode ? $journal->transaction_date->format('Y-m-d') : $defaultDate) }}" class="input" required>
                @error('transaction_date') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="type">Tipe Jurnal</label>
                <select id="type" name="type" class="input" required>
                    @foreach ($typeOptions as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $defaultType) == $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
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
                    @error('month') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="{{ $editMode ? 'sm:col-span-2' : '' }}">
                <label class="label" for="description">Deskripsi</label>
                <input id="description" name="description" type="text" value="{{ old('description', $defaultDescription) }}" placeholder="Contoh: Pembayaran tagihan upstream bulan ini" class="input">
                @error('description') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-foreground text-base">Baris Jurnal (Double Entry)</h2>
            <button type="button" id="add-line" class="btn-secondary text-sm font-medium">+ Baris</button>
        </div>

        <details id="paste-lines-section" class="rounded-md border border-border bg-surface-light/40 overflow-hidden transition-colors">
            <summary class="px-4 py-2.5 text-sm font-medium text-foreground cursor-pointer select-none flex items-center justify-between hover:bg-surface-light">
                <span>Paste baris dari Excel (kode akun, debit, kredit)</span>
                <span class="text-xs text-muted-foreground">klik untuk buka</span>
            </summary>
            <div class="px-4 pb-4 pt-1 space-y-2 border-t border-border/60">
                <textarea id="paste-lines-input" rows="5" class="input font-mono text-xs sm:text-sm" placeholder="1-10100	1500000&#10;2-21000		1500000" spellcheck="false"></textarea>
                <p class="text-xs text-muted-foreground">Format per baris: <code class="font-mono bg-surface-light px-1 py-0.5 rounded border border-border">kode_akun [TAB] debit [TAB] kredit</code>. Angka format Indonesia diterima (contoh: 1.500.000). Kode akun yang tidak ditemukan akan dilaporkan.</p>
                <div class="flex items-center gap-2 pt-1">
                    <button type="button" id="paste-lines-add" class="btn-secondary text-xs sm:text-sm">Tambahkan ke Tabel</button>
                    <button type="button" id="paste-lines-clear" class="btn-secondary text-xs sm:text-sm">Kosongkan</button>
                </div>
                <div id="paste-lines-msg" class="hidden text-sm pt-1"></div>
            </div>
        </details>

        <details id="tax-calc-section" class="rounded-md border border-border bg-surface-light/40 overflow-hidden transition-colors">
            <summary class="px-4 py-2.5 text-sm font-medium text-foreground cursor-pointer select-none flex items-center justify-between hover:bg-surface-light">
                <span>Kalkulator Otomatis (Nota PPN / BHP USO) — hitung DPP &amp; pajak</span>
                <span class="text-xs text-muted-foreground">klik untuk buka</span>
            </summary>
            <div class="px-4 pb-4 pt-1 space-y-3 border-t border-border/60">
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
                        <input id="calc-amount" type="text" data-money class="input font-mono" placeholder="Contoh: 1110000">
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
                <div id="calc-preview" class="hidden rounded-md bg-surface-light border border-border px-4 py-3 text-sm font-mono space-y-1"></div>
                <div class="flex items-center gap-2 pt-1">
                    <button type="button" id="calc-add" class="btn-primary text-xs sm:text-sm">Tambahkan ke Jurnal</button>
                    <span id="calc-msg" class="text-sm"></span>
                </div>
                <p class="text-xs text-muted-foreground">Sistem memecah nilai nota otomatis (padanan formula Excel <code class="font-mono bg-surface-light px-1 py-0.5 rounded border border-border">DPP = nilai / 1.11</code>, <code class="font-mono bg-surface-light px-1 py-0.5 rounded border border-border">BHP = pendapatan × 0,0175</code>, <code class="font-mono bg-surface-light px-1 py-0.5 rounded border border-border">USO = pendapatan × 0,005</code>) lalu menambahkan baris jurnal seimbang. Rate dibaca dari menu Pajak sesuai tanggal transaksi.</p>
            </div>
        </details>

        @error('lines')
            <div class="rounded-lg border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/30 text-sm text-destructive dark:text-rose-300 px-4 py-2 font-medium">{{ $message }}</div>
        @enderror

        <div class="overflow-x-auto rounded-md border border-border">
            <table class="table-fin min-w-[640px]" id="lines-table">
                <thead>
                    <tr>
                        <th class="w-8">#</th>
                        <th class="min-w-[180px] max-w-[320px]">Akun</th>
                        <th class="w-28">Ref</th>
                        <th class="text-right w-40">Debit (Rp)</th>
                        <th class="text-right w-40">Kredit (Rp)</th>
                        <th class="w-12"></th>
                    </tr>
                </thead>
                <tbody id="lines-body"></tbody>
                <tfoot>
                    <tr class="font-semibold bg-surface-light/50 border-t-2 border-border">
                        <td colspan="3" class="text-right font-semibold text-foreground">Total</td>
                        <td class="text-right font-mono font-semibold text-foreground" id="total-debit">0,00</td>
                        <td class="text-right font-mono font-semibold text-foreground" id="total-credit">0,00</td>
                        <td></td>
                    </tr>
                    <tr id="balance-row" class="hidden">
                        <td colspan="6" class="text-center text-sm font-medium py-2.5 rounded-lg" id="balance-msg"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('journals.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan sebagai Draft' }}</button>
        </div>
    </div>
</form>

<script>
    window.accountOptions = {!! json_encode($accountOptions) !!};
    window.existingLines = {!! $jsLines !!};
    window.accountByCode = {!! json_encode($accounts->mapWithKeys(fn ($a) => [$a->code => $a->id])->all()) !!};
    window.taxCalcConfig = {
        urls: {
            taxConfig: '{{ route('journals.tax-config') }}',
            calculate: '{{ route('journals.calculate') }}',
        },
        csrf: '{{ csrf_token() }}',
    };
</script>
<script src="{{ asset('js/journal-form.js') }}" defer></script>
