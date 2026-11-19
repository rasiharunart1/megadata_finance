@php
    $editMode = isset($journalTemplate);
    $accounts = $accounts ?? collect();
    $existingLines = $editMode ? $journalTemplate->lines->map(fn ($l) => [
        'account_id' => $l->account_id,
        'side' => $l->side,
        'amount_type' => $l->amount_type,
        'amount' => (float) $l->amount,
    ])->toArray() : [];
@endphp
<x-app-layout :title="$editMode ? 'Edit Template' : 'Template Baru'">
    <div class="space-y-6 max-w-6xl">
        <div>
            <h1 class="page-title">{{ $editMode ? 'Edit Template: ' . $journalTemplate->name : 'Template Jurnal Baru' }}</h1>
            <p class="text-sm text-muted-foreground mt-1">Konfigurasi pola jurnal transaksi berkala. Fixed = nominal tetap (Rp); Ratio = persen terhadap nilai transaksi pokok.</p>
        </div>

        <form method="POST" action="{{ $editMode ? route('journal-templates.update', $journalTemplate) : route('journal-templates.store') }}" class="space-y-5">
            @csrf
            @if ($editMode)
                @method('PUT')
            @endif

            <div class="card p-5 sm:p-6 space-y-4">
                <h2 class="text-sm font-semibold text-foreground">Informasi Template</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="name">Nama Template <span class="text-rose-500">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $editMode ? $journalTemplate->name : '') }}" class="input" required placeholder="Contoh: Tagihan Upstream + PPN">
                        @error('name') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="description">Deskripsi</label>
                        <input id="description" name="description" type="text" value="{{ old('description', $editMode ? $journalTemplate->description : '') }}" class="input" placeholder="Contoh: Digunakan setiap awal bulan untuk recurring upstream provider">
                        @error('description') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-border">
                    <div>
                        <h2 class="text-sm font-semibold text-foreground">Baris Template</h2>
                        <p class="text-xs text-muted-foreground mt-0.5">Tentukan akun dan proporsi debit/kredit dalam template ini.</p>
                    </div>
                    <button type="button" id="add-line" class="btn-secondary text-xs sm:text-sm font-medium">+ Tambah Baris</button>
                </div>

                @error('lines')
                    <div class="border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/30 text-sm text-destructive dark:text-rose-400 p-3 rounded-r-lg">{{ $message }}</div>
                @enderror

                <div class="overflow-x-auto rounded-md border border-border">
                    <table class="table-fin min-w-[640px]">
                        <thead>
                            <tr>
                                <th class="w-10 text-center">#</th>
                                <th class="min-w-[180px] max-w-[320px]">Akun</th>
                                <th class="w-28">Sisi</th>
                                <th class="w-32">Tipe Nilai</th>
                                <th class="text-right w-40">Nilai</th>
                                <th class="w-12 text-center"></th>
                            </tr>
                        </thead>
                        <tbody id="lines-body"></tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-border">
                    <a href="{{ route('journal-templates.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan Template' }}</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        window.templateAccounts = {!! json_encode($accounts->mapWithKeys(fn ($a) => [$a->id => $a->code . ' - ' . $a->name])) !!};
        window.templateExistingLines = {!! json_encode($existingLines) !!};
    </script>
    <script src="{{ asset('js/template-form.js') }}" defer></script>
</x-app-layout>
