@php
    $editMode = isset($journal);
    $isSystemJournal = $editMode && in_array($journal->type, \App\Models\Journal::SYSTEM_TYPES, true);
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

    // Daftar akun datar dikelompokkan per kategori
    $accountOptions = [];
    foreach ($accounts as $account) {
        $group = \App\Models\Account::CATEGORY_LABEL[$account->category] ?? $account->category;
        $accountOptions[$group][$account->id] = $account->code . ' - ' . $account->name;
    }
    $cashAccounts = $accounts->where('is_cash', true)->values();

    // Mode koreksi: form jurnal baru diisi salinan jurnal yang dibalik ($copyFrom), tinggal diperbaiki.
    $copyFrom = $editMode ? null : ($copyFrom ?? null);
    $lineSource = $editMode ? $journal : $copyFrom;
    $defaultDate = $copyFrom && in_array($copyFrom->period?->status, ['open', 'adjustment'], true)
        ? $copyFrom->transaction_date->format('Y-m-d')
        : now()->format('Y-m-d');
    $defaultDescription = $editMode ? $journal->description : ($copyFrom ? 'Koreksi '.$copyFrom->journal_no.($copyFrom->description ? ': '.$copyFrom->description : '') : '');

    // Jenis voucher (satu pintu input: JU/BKM/BKK/AJP di form yang sama). Tipe jurnal JU: transaksi atau penyusutan.
    $defaultVoucher = old('voucher_type', $lineSource?->voucherType() ?? ($defaultVoucherType ?? 'JU'));
    if (! in_array($defaultVoucher, \App\Models\Journal::MANUAL_VOUCHER_TYPES, true)) {
        $defaultVoucher = 'JU';
    }
    $defaultType = old('type', $lineSource?->type ?? 'transaction');
    if (! $isSystemJournal && ! in_array($defaultType, ['transaction', 'depreciation'], true)) {
        $defaultType = 'transaction';
    }

    // BKM/BKK: baris kas (sisi debit untuk BKM, kredit untuk BKK) menjadi header; sisanya rincian.
    $sourceLines = $lineSource ? $lineSource->lines->values() : collect();
    $cashHeader = ['account_id' => null, 'cash_flow_code_id' => null];
    if ($lineSource && in_array($defaultVoucher, ['BKM', 'BKK'], true)) {
        $cashSide = $defaultVoucher === 'BKM' ? 'debit' : 'credit';
        $cashIndex = $sourceLines->search(fn ($l) => $l->account?->is_cash && (float) $l->{$cashSide} > 0);
        if ($cashIndex !== false) {
            $cashHeader = ['account_id' => $sourceLines[$cashIndex]->account_id, 'cash_flow_code_id' => $sourceLines[$cashIndex]->cash_flow_code_id];
            $sourceLines = $sourceLines->forget($cashIndex)->values();
        } else {
            $defaultVoucher = 'JU';
        }
    }

    $existingLines = $sourceLines->map(fn ($l) => [
        'account_id' => $l->account_id,
        'debit' => (float) $l->debit,
        'credit' => (float) $l->credit,
        'ref' => $l->ref,
        'description' => $l->description,
        'cash_flow_code_id' => $l->cash_flow_code_id,
    ])->values()->toArray();
    $jsLines = json_encode($existingLines);
    $codeOptions = $cashFlowCodes->map(fn ($c) => ['id' => $c->id, 'label' => $c->code.' - '.$c->name])->values();
@endphp
<form method="POST" action="{{ $editMode ? route('journals.update', $journal) : route('journals.store') }}" id="journal-form" data-ajax class="space-y-6">
    @csrf
    @if ($editMode)
        @method('PUT')
    @else
        {{-- FIN-012: token sekali pakai, kiriman ganda tidak membuat jurnal kedua --}}
        <input type="hidden" name="submission_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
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
        </div>

        @if ($isSystemJournal)
            <input type="hidden" name="type" value="{{ $journal->type }}">
            <input type="hidden" name="voucher_type" value="{{ $journal->voucherType() === 'INV' ? 'JU' : $journal->voucherType() }}">
            <p class="text-sm text-muted-foreground">Jurnal sistem ({{ \App\Models\Journal::TYPE_LABELS[$journal->type] ?? $journal->type }}): jenis dan tipenya tidak bisa diubah.</p>
        @else
            <div>
                <span class="label">Jenis Voucher</span>
                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap" role="radiogroup" aria-label="Jenis Voucher">
                    @foreach (\App\Models\Journal::MANUAL_VOUCHER_TYPES as $code)
                        @continue($code === 'AJP' && ! auth()->user()->isAdmin())
                        <label class="cursor-pointer">
                            <input type="radio" name="voucher_type" value="{{ $code }}" class="peer sr-only" @checked($defaultVoucher === $code)>
                            <span class="flex h-full items-center gap-1.5 rounded-md border border-border px-3 py-2 text-sm sm:inline-flex sm:py-1.5 peer-checked:border-primary peer-checked:bg-primary/10 peer-checked:text-primary peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                <span class="font-mono font-semibold">{{ $code }}</span> {{ \App\Models\Journal::VOUCHER_TYPES[$code] }}
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="text-xs text-muted-foreground mt-1" id="voucher-hint"></p>
                @error('voucher_type') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="transaction_date">Tanggal Transaksi</label>
                <input id="transaction_date" name="transaction_date" type="date" value="{{ old('transaction_date', $editMode ? $journal->transaction_date->format('Y-m-d') : $defaultDate) }}" class="input" required>
                @error('transaction_date') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
            @unless ($isSystemJournal)
                <div id="type-wrap">
                    <label class="label" for="type">Tipe Jurnal</label>
                    <select id="type" name="type" class="input" required>
                        <option value="transaction" @selected($defaultType === 'transaction')>Transaksi</option>
                        @if (auth()->user()->isAdmin())
                            <option value="depreciation" @selected($defaultType === 'depreciation')>Penyusutan</option>
                        @endif
                        <option value="adjustment" hidden>Penyesuaian</option>
                    </select>
                    @error('type') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
                </div>
            @endunless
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
                <label class="label" for="description">Keterangan</label>
                <input id="description" name="description" type="text" value="{{ old('description', $defaultDescription) }}" placeholder="Contoh: Gaji karyawan bulan Agustus 2026" class="input">
                @error('description') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
        </div>

        <div id="cash-header" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 rounded-md border border-border bg-surface-light/40 p-4 hidden">
            <div>
                <label class="label" for="counterparty" id="counterparty-label">Pembayaran dari</label>
                <input id="counterparty" name="counterparty" type="text" maxlength="150" value="{{ old('counterparty', $lineSource?->counterparty) }}" class="input" placeholder="mis. Pemilik / nama pelanggan">
                @error('counterparty') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
            <div id="cash-account-wrap">
                <label class="label" for="cash_account_id" id="cash-account-label">Diterima di (Kas/Bank)</label>
                <select id="cash_account_id" name="cash_account_id" class="input">
                    <option value="">-- Pilih akun Kas/Bank --</option>
                    @foreach ($cashAccounts as $cash)
                        <option value="{{ $cash->id }}" @selected((int) old('cash_account_id', $cashHeader['account_id']) === $cash->id)>{{ $cash->code }} - {{ $cash->name }}</option>
                    @endforeach
                </select>
                @error('cash_account_id') <p class="text-xs text-destructive mt-1 font-medium">{{ $message }}</p> @enderror
                @if ($cashAccounts->isEmpty())
                    <p class="text-xs text-destructive mt-1">Belum ada akun bertanda Kas/Bank di Chart of Accounts.</p>
                @endif
            </div>
            <div id="cash-code-wrap">
                <label class="label" for="cash_flow_code_id">Kode Arus Kas</label>
                <select id="cash_flow_code_id" name="cash_flow_code_id" class="input">
                    <option value="">-- Pilih kode --</option>
                    @foreach ($cashFlowCodes as $code)
                        <option value="{{ $code->id }}" @selected((int) old('cash_flow_code_id', $cashHeader['cash_flow_code_id']) === $code->id)>{{ $code->code }} - {{ $code->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="invoice_id">Nomor Invoice <span class="text-muted-foreground font-normal">(opsional)</span></label>
                <select id="invoice_id" name="invoice_id" class="input">
                    <option value="">-- Tidak merujuk invoice --</option>
                    @foreach ($invoiceOptions ?? [] as $inv)
                        <option value="{{ $inv->id }}" @selected((int) old('invoice_id', $lineSource?->invoice_id) === $inv->id)>{{ $inv->invoice_no }} - {{ $inv->customer_name }} ({{ \App\Support\Money::format($inv->total) }})</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-foreground text-base" id="lines-title">Baris Jurnal (Double Entry)</h2>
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
            <div class="alert-danger text-sm text-destructive px-4 py-2 font-medium">{{ $message }}</div>
        @enderror

        <div class="-mx-1 overflow-x-auto md:mx-0 md:rounded-md md:border md:border-border">
            <table class="table-fin table-stack stack-fields md:min-w-[900px]" id="lines-table">
                <thead>
                    <tr>
                        <th class="w-8">#</th>
                        <th class="min-w-[180px] max-w-[300px]">Akun</th>
                        <th class="min-w-[140px]">Keterangan</th>
                        <th class="w-24">Ref</th>
                        <th class="min-w-[150px]" title="Wajib untuk akun Kas/Bank">Kode Arus Kas</th>
                        <th class="text-right w-40" data-col="debit">Debit (Rp)</th>
                        <th class="text-right w-40" data-col="credit">Kredit (Rp)</th>
                        <th class="w-12"></th>
                    </tr>
                </thead>
                <tbody id="lines-body"></tbody>
                <tfoot>
                    <tr class="font-semibold bg-surface-light/50 border-t-2 border-border">
                        <td colspan="5" class="stack-hide text-right font-semibold text-foreground">Total</td>
                        <td class="text-right font-mono font-semibold text-foreground" id="total-debit" data-col="debit" data-label="Total Debit">0,00</td>
                        <td class="text-right font-mono font-semibold text-foreground" id="total-credit" data-col="credit" data-label="Total Kredit">0,00</td>
                        <td class="stack-hide"></td>
                    </tr>
                    <tr id="balance-row" class="hidden">
                        <td colspan="8" class="text-center text-sm font-medium py-2.5 rounded-lg" id="balance-msg"></td>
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
    window.cashAccountIds = {!! json_encode($cashAccounts->pluck('id')->all()) !!};
    window.cashFlowCodeOptions = {!! json_encode($codeOptions) !!};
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
