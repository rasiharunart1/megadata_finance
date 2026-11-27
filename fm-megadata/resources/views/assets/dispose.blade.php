<x-app-layout title="Lepas Aset">
    @php
        $accumulated = $asset->accumulatedDepreciation();
        $bookValue = $asset->bookValue();
    @endphp
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-foreground tracking-tight">Lepas Aset: {{ $asset->code }}</h2>
            <a href="{{ route('assets.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card p-5 sm:p-6 space-y-4">
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div><dt class="text-xs text-muted-foreground">Biaya perolehan</dt><dd class="font-mono font-medium">{{ number_format($asset->acquisition_cost, 2, ',', '.') }}</dd></div>
                <div><dt class="text-xs text-muted-foreground">Akumulasi (approved)</dt><dd class="font-mono font-medium">{{ number_format($accumulated, 2, ',', '.') }}</dd></div>
                <div><dt class="text-xs text-muted-foreground">Nilai buku</dt><dd class="font-mono font-semibold">{{ number_format($bookValue, 2, ',', '.') }}</dd></div>
            </dl>
            <p class="text-xs text-muted-foreground">Selisih antara hasil penjualan dan nilai buku dicatat sebagai laba atau rugi pelepasan. Isi hasil 0 bila aset dihapus tanpa dijual. Jurnal dibuat sebagai draft dan perlu di-approve.</p>

            <form method="POST" action="{{ route('assets.dispose', $asset) }}" class="space-y-4">
                @csrf

                @error('asset') <p class="text-sm text-destructive">{{ $message }}</p> @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="disposal_date" class="label">Tanggal Pelepasan</label>
                        <input id="disposal_date" type="date" name="disposal_date" value="{{ old('disposal_date', now()->toDateString()) }}" required class="input">
                        @error('disposal_date') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="proceeds" class="label">Hasil Penjualan</label>
                        <input id="proceeds" type="number" step="0.01" min="0" name="proceeds" value="{{ old('proceeds', 0) }}" class="input font-mono">
                        @error('proceeds') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="cash_account_id" class="label">Akun Kas / Bank Penerima <span class="text-muted-foreground font-normal">(bila ada hasil penjualan)</span></label>
                    <select id="cash_account_id" name="cash_account_id" class="input">
                        <option value="">— Pilih —</option>
                        @foreach ($cashAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('cash_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('cash_account_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cash_flow_code_id" class="label">Kode Arus Kas <span class="text-muted-foreground font-normal">(bila ada hasil penjualan; kosong = kode Investasi pertama)</span></label>
                    <select id="cash_flow_code_id" name="cash_flow_code_id" class="input">
                        <option value="">— Otomatis (Investasi) —</option>
                        @foreach ($cashFlowCodes as $code)
                            <option value="{{ $code->id }}" @selected(old('cash_flow_code_id') == $code->id)>{{ $code->code }} — {{ $code->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="gain_loss_account_id" class="label">Akun Laba / Rugi Pelepasan <span class="text-muted-foreground font-normal">(bila ada selisih)</span></label>
                    <select id="gain_loss_account_id" name="gain_loss_account_id" class="input">
                        <option value="">— Pilih —</option>
                        @foreach ($gainLossAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('gain_loss_account_id') == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('gain_loss_account_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-muted-foreground">Pilih akun Pendapatan Lain atau Beban Lain.</p>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-border">
                    <a href="{{ route('assets.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary" onclick="return confirm('Lepas aset {{ $asset->code }}? Aset akan dinonaktifkan dan tidak disusutkan lagi.');">Lepas Aset</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
