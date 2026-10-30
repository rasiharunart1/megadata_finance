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
    <div class="space-y-6 max-w-5xl">
        <div>
            <h1 class="text-2xl font-bold text-brand-950">{{ $editMode ? 'Edit Template: ' . $journalTemplate->name : 'Template Jurnal Baru' }}</h1>
            <p class="text-sm text-slate-500 mt-1">fixed = nominal tetap; ratio = persen dari total transaksi (misal PPN 11%).</p>
        </div>

        <form method="POST" action="{{ $editMode ? route('journal-templates.update', $journalTemplate) : route('journal-templates.store') }}">
            @csrf
            @if ($editMode)
                @method('PUT')
            @endif

            <div class="card space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="name">Nama Template</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $editMode ? $journalTemplate->name : '') }}" class="input" required placeholder="Contoh: Tagihan Upstream + PPN">
                        @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="description">Deskripsi</label>
                        <input id="description" name="description" type="text" value="{{ old('description', $editMode ? $journalTemplate->description : '') }}" class="input" placeholder="Kapan template ini dipakai">
                        @error('description') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="card space-y-4 mt-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-brand-950">Baris Template</h2>
                    <button type="button" id="add-line" class="btn-secondary text-sm">+ Baris</button>
                </div>

                @error('lines')
                    <div class="border-l-4 border-rose-500 bg-rose-50 text-sm text-rose-700 px-4 py-2">{{ $message }}</div>
                @enderror

                <div class="overflow-x-auto">
                    <table class="table-fin min-w-[560px]">
                        <thead>
                            <tr>
                                <th class="w-8">#</th>
                                <th>Akun</th>
                                <th>Sisi</th>
                                <th>Tipe Nilai</th>
                                <th class="text-right w-40">Nilai</th>
                                <th class="w-12"></th>
                            </tr>
                        </thead>
                        <tbody id="lines-body"></tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between">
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
