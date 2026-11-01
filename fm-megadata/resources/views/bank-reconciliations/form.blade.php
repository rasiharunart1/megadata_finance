@php
    $editMode = isset($reconciliation) && $reconciliation !== null;
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $itemTypes = \App\Models\BankReconciliationItem::typeLabels();
    $itemSides = \App\Models\BankReconciliationItem::sideLabels();
    $existingItems = $editMode ? $reconciliation->items->map(fn ($i) => [
        'type' => $i->type,
        'description' => $i->description,
        'amount' => (float) $i->amount,
        'side' => $i->side,
    ])->values()->toArray() : [];
@endphp
<x-app-layout :title="$editMode ? 'Edit Rekonsiliasi' : 'Rekonsiliasi Bank Baru'">
    <div class="space-y-6 max-w-5xl">
        <div>
            <h1 class="text-2xl font-bold text-brand-950">{{ $editMode ? 'Edit Rekonsiliasi: ' . $reconciliation->account->code : 'Rekonsiliasi Bank Baru' }}</h1>
            <p class="text-sm text-slate-500 mt-1">Saldo buku diambil otomatis dari Buku Besar per akhir periode.</p>
        </div>

        <form method="POST" action="{{ $editMode ? route('bank-reconciliations.update', $reconciliation) : route('bank-reconciliations.store') }}" id="rec-form">
            @csrf
            @if ($editMode)
                @method('PUT')
            @endif

            <div class="card space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="label" for="account_id">Akun Bank</label>
                        <select id="account_id" name="account_id" class="input" required {{ $editMode ? 'disabled' : '' }}>
                            <option value="">-- Pilih akun --</option>
                            @foreach ($bankAccounts as $acc)
                                <option value="{{ $acc->id }}" @selected(old('account_id', $editMode ? $reconciliation->account_id : '') == $acc->id)>
                                    {{ $acc->code }} - {{ $acc->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($editMode)
                            <input type="hidden" name="account_id" value="{{ $reconciliation->account_id }}">
                        @endif
                        @error('account_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="month">Bulan</label>
                        <select id="month" name="month" class="input" required {{ $editMode ? 'disabled' : '' }}>
                            @foreach ($months as $num => $label)
                                <option value="{{ $num }}" @selected(old('month', $editMode ? $reconciliation->month : $defaultMonth) == $num)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('month') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="year">Tahun</label>
                        <input id="year" name="year" type="number" min="2020" max="2099" value="{{ old('year', $editMode ? $reconciliation->year : $defaultYear) }}" class="input" required {{ $editMode ? 'readonly' : '' }}>
                        @error('year') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="bank_balance">Saldo Bank (per statement)</label>
                        <input id="bank_balance" name="bank_balance" type="number" step="0.01" value="{{ old('bank_balance', $editMode ? $reconciliation->bank_balance : '') }}" class="input text-right font-mono" required>
                        @error('bank_balance') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="book_balance_view">Saldo Buku (otomatis)</label>
                        <input id="book_balance_view" type="text" value="{{ $editMode ? number_format($reconciliation->book_balance, 2, ',', '.') : '—' }}" class="input text-right font-mono bg-slate-50" disabled>
                        <p id="book-balance-hint" class="text-xs text-slate-400 mt-1">Dihitung dari Buku Besar.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="note">Catatan</label>
                        <input id="note" name="note" type="text" value="{{ old('note', $editMode ? $reconciliation->note : '') }}" class="input" placeholder="Opsional">
                        @error('note') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="card space-y-4 mt-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-brand-950">Item Rekonsiliasi</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Cek beredar, setoran dalam perjalanan, biaya/bunga bank, dan koreksi.</p>
                    </div>
                    <button type="button" id="add-item" class="btn-secondary text-sm">+ Item</button>
                </div>

                @error('items')
                    <div class="border-l-4 border-rose-500 bg-rose-50 text-sm text-rose-700 px-4 py-2">{{ $message }}</div>
                @enderror

                <div class="overflow-x-auto">
                    <table class="table-fin min-w-[720px]">
                        <thead>
                            <tr>
                                <th class="w-8">#</th>
                                <th>Jenis</th>
                                <th>Deskripsi</th>
                                <th class="text-right w-36">Nilai</th>
                                <th>Sisi Penyesuaian</th>
                                <th class="w-12"></th>
                            </tr>
                        </thead>
                        <tbody id="items-body"></tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="text-sm text-slate-500">
                        Saldo Buku: <span class="font-mono font-semibold">{{ $editMode ? number_format($reconciliation->book_balance, 2, ',', '.') : '—' }}</span>
                    </div>
                    <div class="text-sm text-slate-500">
                        Saldo Bank: <span class="font-mono font-semibold">{{ $editMode ? number_format($reconciliation->bank_balance, 2, ',', '.') : '—' }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between mt-4">
                <a href="{{ route('bank-reconciliations.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan Rekonsiliasi' }}</button>
            </div>
        </form>
    </div>

    <script>
        window.recItemTypes = {!! json_encode($itemTypes) !!};
        window.recItemSides = {!! json_encode($itemSides) !!};
        window.recExistingItems = {!! json_encode($existingItems) !!};
        window.recBookBalanceUrl = '{{ route('bank-reconciliations.book-balance') }}';
        window.recEditMode = {{ $editMode ? 'true' : 'false' }};
    </script>
    <script src="{{ asset('js/bank-reconciliation-form.js') }}" defer></script>
</x-app-layout>