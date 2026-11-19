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
    <div class="space-y-6 max-w-6xl">
        <div>
            <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">{{ $editMode ? 'Edit Rekonsiliasi: ' . $reconciliation->account->code : 'Rekonsiliasi Bank Baru' }}</h1>
            <p class="text-sm text-slate-500 mt-1">Saldo buku diambil otomatis dari Buku Besar per akhir periode.</p>
        </div>

        <form method="POST" action="{{ $editMode ? route('bank-reconciliations.update', $reconciliation) : route('bank-reconciliations.store') }}" id="rec-form" class="space-y-6">
            @csrf
            @if ($editMode)
                @method('PUT')
            @endif

            <div class="card p-5 sm:p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="label" for="account_id">Akun Bank</label>
                        <select id="account_id" name="account_id" class="input font-mono font-medium" required {{ $editMode ? 'disabled' : '' }}>
                            <option value="">-- Pilih akun bank --</option>
                            @foreach ($bankAccounts as $acc)
                                <option value="{{ $acc->id }}" @selected(old('account_id', $editMode ? $reconciliation->account_id : '') == $acc->id)>
                                    {{ $acc->code }} — {{ $acc->name }}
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
                        <input id="year" name="year" type="number" min="2020" max="2099" value="{{ old('year', $editMode ? $reconciliation->year : $defaultYear) }}" class="input font-mono" required {{ $editMode ? 'readonly' : '' }}>
                        @error('year') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="bank_balance">Saldo Bank (Statement)</label>
                        <input id="bank_balance" name="bank_balance" type="text" data-money data-money-negative value="{{ old('bank_balance', $editMode ? $reconciliation->bank_balance : '') }}" class="input text-right font-mono" required placeholder="0.00">
                        @error('bank_balance') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="book_balance_view">Saldo Buku (Otomatis)</label>
                        <input id="book_balance_view" type="text" value="{{ $editMode ? number_format($reconciliation->book_balance, 2, ',', '.') : '—' }}" class="input text-right font-mono bg-slate-50 text-slate-700" disabled>
                        <p id="book-balance-hint" class="text-xs text-slate-400 mt-1">Dihitung otomatis dari Buku Besar.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="note">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <input id="note" name="note" type="text" value="{{ old('note', $editMode ? $reconciliation->note : '') }}" class="input" placeholder="Keterangan tambahan rekonsiliasi...">
                        @error('note') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-heading font-semibold text-slate-900">Item Rekonsiliasi</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Cek beredar, setoran dalam perjalanan, biaya/bunga bank, dan koreksi selisih.</p>
                    </div>
                    <button type="button" id="add-item" class="btn-secondary text-xs">
                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Tambah Item
                    </button>
                </div>

                @error('items')
                    <div class="rounded-lg border-l-4 border-rose-500 bg-rose-50 text-xs text-rose-700 px-4 py-2.5">{{ $message }}</div>
                @enderror

                <div class="overflow-x-auto rounded-xl border border-card-border">
                    <table class="table-fin min-w-[720px]">
                        <thead>
                            <tr>
                                <th class="w-8">#</th>
                                <th class="min-w-[140px] max-w-[200px]">Jenis</th>
                                <th class="min-w-[160px]">Deskripsi</th>
                                <th class="text-right w-36">Nilai</th>
                                <th class="min-w-[120px] max-w-[160px]">Sisi Penyesuaian</th>
                                <th class="w-12"></th>
                            </tr>
                        </thead>
                        <tbody id="items-body"></tbody>
                    </table>
                </div>
            </div>

            <div class="card p-4 sm:p-5 bg-slate-50/50 border-slate-200">
                <div class="flex items-center justify-between flex-wrap gap-4">
                    <div class="text-sm text-slate-600">
                        Saldo Buku: <span class="font-mono font-semibold text-slate-900 ml-1">{{ $editMode ? number_format($reconciliation->book_balance, 2, ',', '.') : '—' }}</span>
                    </div>
                    <div class="text-sm text-slate-600">
                        Saldo Bank: <span class="font-mono font-semibold text-slate-900 ml-1">{{ $editMode ? number_format($reconciliation->bank_balance, 2, ',', '.') : '—' }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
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