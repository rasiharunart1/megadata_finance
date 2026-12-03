@php
    $editing = isset($invoice);
    $initialItems = old('items', $editing
        ? $invoice->items->map(fn ($i) => ['description' => $i->description, 'quantity' => (string) $i->quantity, 'unit_price' => (string) $i->unit_price, 'account_id' => $i->account_id])->all()
        : [['description' => '', 'quantity' => '1', 'unit_price' => '', 'account_id' => '']]);
@endphp
<form method="POST" action="{{ $editing ? route('invoices.update', $invoice) : route('invoices.store') }}" class="space-y-6"
      x-data="invoiceForm(@js(array_values($initialItems)))"
      onsubmit="var b = this.querySelector('button[type=submit]'); if (b) { b.disabled = true; b.textContent = 'Menyimpan...'; }">
    @csrf
    @if ($editing)
        @method('PUT')
    @else
        {{-- FIN-012: token sekali pakai, kiriman ganda tidak membuat invoice kedua --}}
        <input type="hidden" name="submission_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    @endif

    @if ($errors->any())
        <div class="rounded-md border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/30 px-4 py-2 text-sm text-destructive" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="card p-5 sm:p-6 grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label" for="customer_name">Tagihan kepada <span class="text-rose-500">*</span></label>
            <input id="customer_name" name="customer_name" type="text" maxlength="150" required class="input" value="{{ old('customer_name', $invoice->customer_name ?? '') }}" placeholder="Nama pelanggan">
        </div>
        <div>
            <label class="label" for="invoice_date">Tanggal <span class="text-rose-500">*</span></label>
            <input id="invoice_date" name="invoice_date" type="date" required class="input" value="{{ old('invoice_date', $editing ? $invoice->invoice_date->format('Y-m-d') : now()->format('Y-m-d')) }}">
            <p class="text-xs text-muted-foreground mt-1">
                Bulan tanggal ini harus berupa periode terbuka.
                @if ($openPeriods->isNotEmpty())
                    Terbuka: {{ $openPeriods->map(fn ($p) => \App\Support\IndoDate::MONTHS[$p->month].' '.$p->year)->implode(', ') }}.
                @endif
            </p>
        </div>
        <div>
            <label class="label" for="customer_address">Alamat pelanggan</label>
            <textarea id="customer_address" name="customer_address" rows="2" class="input">{{ old('customer_address', $invoice->customer_address ?? '') }}</textarea>
        </div>
        <div class="grid gap-4">
            <div>
                <label class="label" for="order_no">Nomor Pesanan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                <input id="order_no" name="order_no" type="text" maxlength="60" class="input font-mono" value="{{ old('order_no', $invoice->order_no ?? '') }}" placeholder="mis. OI216867316280016896">
            </div>
            <div>
                <label class="label" for="receivable_account_id">Akun Piutang (Debit)</label>
                <select id="receivable_account_id" name="receivable_account_id" class="input" required>
                    @foreach ($receivableAccounts as $account)
                        <option value="{{ $account->id }}" @selected((int) old('receivable_account_id', $invoice->receivable_account_id ?? $defaultReceivableId) === $account->id)>{{ $account->code }} - {{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card p-5 sm:p-6 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-foreground text-base">Item</h2>
            <button type="button" class="btn-secondary text-sm" @click="add()">+ Item</button>
        </div>
        <p class="text-xs text-muted-foreground">Pilih akun kredit per item: jasa ke akun Pendapatan, uang jaminan/deposit ke akun Kewajiban (mis. Deposit Pelanggan), bukan pendapatan.</p>
        <div class="overflow-x-auto rounded-md border border-border">
            <table class="table-fin min-w-[860px]">
                <thead>
                    <tr>
                        <th class="w-8">No.</th>
                        <th>Deskripsi Produk / Jasa</th>
                        <th class="w-24 text-right">Qty</th>
                        <th class="w-40 text-right">Harga Satuan</th>
                        <th class="w-40 text-right">Total Harga</th>
                        <th class="min-w-[200px]">Akun (Kredit)</th>
                        <th class="w-10"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(item, index) in items" :key="index">
                        <tr>
                            <td class="text-muted-foreground" x-text="index + 1"></td>
                            <td><input type="text" class="input" maxlength="255" :name="'items[' + index + '][description]'" x-model="item.description" aria-label="Deskripsi item"></td>
                            <td><input type="number" step="0.01" min="0.01" class="input text-right font-mono" :name="'items[' + index + '][quantity]'" x-model="item.quantity" aria-label="Qty"></td>
                            <td><input type="number" step="0.01" min="0" class="input text-right font-mono" :name="'items[' + index + '][unit_price]'" x-model="item.unit_price" aria-label="Harga satuan"></td>
                            <td class="text-right font-mono" x-text="format(lineTotal(item))"></td>
                            <td>
                                <select class="input" :name="'items[' + index + '][account_id]'" x-model="item.account_id" aria-label="Akun kredit">
                                    <option value="">-- Pilih akun --</option>
                                    @foreach ($itemAccounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-center">
                                <button type="button" class="text-muted-foreground hover:text-destructive" @click="remove(index)" x-show="items.length > 1" aria-label="Hapus item">&times;</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t-2 border-border">
                        <td colspan="4" class="text-right">Total Akhir</td>
                        <td class="text-right font-mono" x-text="format(total())"></td>
                        <td colspan="2" class="text-xs text-muted-foreground font-normal">Jurnal: Debit Piutang sebesar total, Kredit akun tiap item.</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div>
            <label class="label" for="notes">Catatan</label>
            <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes', $invoice->notes ?? '') }}</textarea>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <a href="{{ $editing ? route('invoices.show', $invoice) : route('invoices.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Invoice' }}</button>
    </div>
</form>

<script>
    function invoiceForm(initial) {
        return {
            items: initial.map(function (i) {
                return { description: i.description || '', quantity: String(i.quantity || '1'), unit_price: String(i.unit_price || ''), account_id: String(i.account_id || '') };
            }),
            add: function () { this.items.push({ description: '', quantity: '1', unit_price: '', account_id: '' }); },
            remove: function (index) { this.items.splice(index, 1); },
            // Tampilan saja; angka resmi dihitung ulang di server dengan BCMath.
            lineTotal: function (item) { return Math.round((parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0) * 100) / 100; },
            total: function () { var self = this; return this.items.reduce(function (sum, item) { return sum + self.lineTotal(item); }, 0); },
            format: function (n) { return 'Rp ' + n.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }
        };
    }
</script>
