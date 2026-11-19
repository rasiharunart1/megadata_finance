<x-app-layout title="Edit Akun">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Edit Akun</h1>
                <p class="text-sm text-slate-500 mt-1">Perbarui data akun <span class="font-mono font-semibold text-brand-700">{{ $account->code }}</span> — {{ $account->name }}.</p>
            </div>
            <a href="{{ route('accounts.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card p-5 sm:p-6">
            <form method="POST" action="{{ route('accounts.update', $account) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="code" class="label">Kode Akun <span class="text-rose-500">*</span></label>
                    <input id="code" type="text" name="code" value="{{ old('code', $account->code) }}" required class="input font-mono {{ $errors->has('code') ? '!border-rose-500' : '' }}">
                    @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="name" class="label">Nama Akun <span class="text-rose-500">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name', $account->name) }}" required class="input {{ $errors->has('name') ? '!border-rose-500' : '' }}">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="category" class="label">Kategori <span class="text-rose-500">*</span></label>
                    <select id="category" name="category" required class="input">
                        @foreach (\App\Models\Account::CATEGORY_LABEL as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', $account->category) === $value)>{{ $label }} (awalan {{ \App\Models\Account::CATEGORY_PREFIX[$value] }})</option>
                        @endforeach
                    </select>
                    @error('category') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="normal_balance" class="label">Saldo Normal <span class="text-rose-500">*</span></label>
                    <select id="normal_balance" name="normal_balance" required class="input">
                        <option value="D" @selected(old('normal_balance', $account->normal_balance) === 'D')>D — Debit</option>
                        <option value="K" @selected(old('normal_balance', $account->normal_balance) === 'K')>K — Kredit</option>
                    </select>
                    @error('normal_balance') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="opening_balance" class="label">Saldo Awal <span class="text-slate-500 font-normal">(neraca saldo)</span></label>
                    @if ($account->is_retained_earnings)
                        <input id="opening_balance" type="text" value="{{ number_format((float) $account->opening_balance, 2, ',', '.') }}" class="input font-mono text-right" disabled>
                        <p class="mt-1 text-xs text-slate-500">Akun sistem Laba Ditahan: saldo awal dihitung otomatis untuk menyeimbangkan debit dan kredit saldo awal.</p>
                    @else
                        <input id="opening_balance" type="text" name="opening_balance" value="{{ old('opening_balance', (float) $account->opening_balance) }}" data-money data-money-negative class="input font-mono">
                        @error('opening_balance') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    @endif
                </div>

                <div>
                    <label for="report_note" class="label">Catatan Laporan <span class="text-slate-500 font-normal">(tampil di Neraca/Laba Rugi)</span></label>
                    <input id="report_note" type="text" name="report_note" value="{{ old('report_note', $account->report_note) }}" class="input" placeholder="mis. Termasuk saldo belum dikonfirmasi">
                    @error('report_note') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-1">
                    <label class="flex items-center gap-2 text-sm text-brand-950 cursor-pointer">
                    <input type="checkbox" name="is_cash" value="1" @checked(old('is_cash', $account->is_cash)) class="rounded border-card-border text-brand-600 focus:ring-brand-500">
                    Akun kas / bank (dipakai Laporan Arus Kas)
                </label>
                <label class="flex items-center gap-2 text-sm text-brand-950 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active)) class="rounded border-card-border text-brand-600 focus:ring-brand-500">
                        Akun aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-card-border">
                    <a href="{{ route('accounts.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
