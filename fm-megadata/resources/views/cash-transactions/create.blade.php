@php
    $counterOptions = [];
    foreach ($counterAccounts as $account) {
        $group = \App\Models\Account::CATEGORY_LABEL[$account->category] ?? $account->category;
        $counterOptions[$group][] = $account;
    }
    $direction = old('direction', 'in');
@endphp
<x-app-layout title="Uang Masuk / Keluar">
    <div class="max-w-2xl mx-auto space-y-5" x-data="{ direction: '{{ $direction }}' }">
        <div>
            <h1 class="page-title">Uang Masuk / Keluar</h1>
            <p class="text-sm text-muted-foreground mt-1">Catat transaksi kas atau bank tanpa perlu menentukan debit dan kredit. Jurnalnya disusun otomatis dan tersimpan sebagai draft menunggu approval.</p>
        </div>

        @if ($cashAccounts->isEmpty())
            <div class="rounded-md border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-foreground" role="status">
                Belum ada akun kas/bank. Tandai akun kas atau bank di
                <a href="{{ route('accounts.index') }}" class="underline">Chart of Accounts</a>
                (centang "Akun kas / bank") agar form ini bisa dipakai.
            </div>
        @endif

        <div class="card p-5 sm:p-6">
            <form method="POST" action="{{ route('cash-transactions.store') }}" class="space-y-5">
                @csrf

                <div>
                    <span class="label">Jenis transaksi</span>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border p-3 transition-colors"
                               :class="direction === 'in' ? 'border-primary bg-primary/5' : 'border-input'">
                            <input type="radio" name="direction" value="in" x-model="direction" class="text-primary focus:ring-brand-500">
                            <span>
                                <span class="block text-sm font-medium">Uang masuk</span>
                                <span class="block text-xs text-muted-foreground">Kas atau bank bertambah</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border p-3 transition-colors"
                               :class="direction === 'out' ? 'border-primary bg-primary/5' : 'border-input'">
                            <input type="radio" name="direction" value="out" x-model="direction" class="text-primary focus:ring-brand-500">
                            <span>
                                <span class="block text-sm font-medium">Uang keluar</span>
                                <span class="block text-xs text-muted-foreground">Kas atau bank berkurang</span>
                            </span>
                        </label>
                    </div>
                    @error('direction') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="transaction_date" class="label">Tanggal</label>
                        <input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required class="input">
                        @error('transaction_date') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="amount" class="label">Jumlah (Rp)</label>
                        <input id="amount" type="text" data-money name="amount" value="{{ old('amount') }}" required class="input font-mono text-right" placeholder="0">
                        @error('amount') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="cash_account_id" class="label">Akun kas / bank</label>
                    <select id="cash_account_id" name="cash_account_id" required class="input">
                        <option value="">&mdash; Pilih &mdash;</option>
                        @foreach ($cashAccounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('cash_account_id') === (string) $account->id)>{{ $account->code }} &mdash; {{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('cash_account_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="counter_account_id" class="label">
                        <span x-show="direction === 'in'">Uang masuk dari mana? <span class="font-normal text-muted-foreground">(mis. pendapatan, pinjaman, setoran modal)</span></span>
                        <span x-show="direction === 'out'" x-cloak>Uang keluar untuk apa? <span class="font-normal text-muted-foreground">(mis. beban, bayar hutang, beli aset)</span></span>
                    </label>
                    <select id="counter_account_id" name="counter_account_id" required class="input">
                        <option value="">&mdash; Pilih &mdash;</option>
                        @foreach ($counterOptions as $group => $accounts)
                            <optgroup label="{{ $group }}">
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}" @selected((string) old('counter_account_id') === (string) $account->id)>{{ $account->code }} &mdash; {{ $account->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('counter_account_id') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="description" class="label">Keterangan</label>
                    <input id="description" type="text" name="description" value="{{ old('description') }}" required maxlength="1000" class="input" placeholder="Contoh: Pembayaran tagihan internet pelanggan">
                    @error('description') <p class="mt-1 text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div class="rounded-md bg-muted/50 p-3 text-xs text-muted-foreground">
                    <p class="font-medium text-foreground">Jurnal yang akan dibuat</p>
                    <p x-show="direction === 'in'">Debit <strong>akun kas/bank</strong>, Kredit <strong>akun lawan</strong>.</p>
                    <p x-show="direction === 'out'" x-cloak>Debit <strong>akun lawan</strong>, Kredit <strong>akun kas/bank</strong>.</p>
                </div>

                <div class="flex justify-end gap-2 border-t border-border pt-4">
                    <a href="{{ route('journals.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary" @disabled($cashAccounts->isEmpty())>Simpan sebagai Draft</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
