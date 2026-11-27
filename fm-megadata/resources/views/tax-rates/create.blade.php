@php $editMode = isset($taxRate); @endphp
<x-app-layout title="{{ $editMode ? 'Edit Tarif Pajak' : 'Tarif Pajak Baru' }}">
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-foreground tracking-tight">{{ $editMode ? 'Edit Tarif: '.$taxRate->name : 'Tarif Pajak Baru' }}</h2>
                <p class="text-sm text-muted-foreground">Konfigurasi persentase tarif pajak dan tanggal berlaku.</p>
            </div>
            <div class="flex gap-2">
                @if (! $editMode)
                    <button type="button" id="bulk-toggle" class="btn-secondary text-xs">Bulk (Paste dari Excel)</button>
                @endif
                <a href="{{ route('tax-rates.index') }}" class="btn-secondary text-xs">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card p-5 sm:p-6">
            <form method="POST" action="{{ $editMode ? route('tax-rates.update', $taxRate) : route('tax-rates.store') }}" class="space-y-4">
                @csrf
                @if ($editMode) @method('PUT') @endif

                <div>
                    <label for="name" class="label">Nama Tarif</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $editMode ? $taxRate->name : '') }}" required placeholder="contoh: PPN 11%" class="input {{ $errors->has('name') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="rate" class="label">Tarif (%)</label>
                    <input id="rate" type="number" name="rate" value="{{ old('rate', $editMode ? $taxRate->rate_percent : '') }}" required step="0.01" min="0" max="100" class="input font-mono {{ $errors->has('rate') ? 'border-rose-500 focus:ring-rose-500' : '' }}" placeholder="11.00">
                    @error('rate') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="effective_from" class="label">Berlaku Dari</label>
                    <input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from', $editMode ? $taxRate->effective_from->format('Y-m-d') : date('Y-m-d')) }}" required class="input font-mono {{ $errors->has('effective_from') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('effective_from') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editMode ? $taxRate->is_active : true)) class="rounded border-slate-300 text-primary focus:ring-brand-500">
                        Tarif aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-border">
                    <a href="{{ route('tax-rates.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">{{ $editMode ? 'Simpan Perubahan' : 'Simpan' }}</button>
                </div>
            </form>
        </div>

        @if (! $editMode)
            @include('partials.bulk-panel', [
                'bulkColumns' => ['Nama', 'Tarif (%)', 'Berlaku Dari'],
                'bulkExample' => "PPN 11%\t11\t2025-01-01\nPPh 21\t2,5\t01/01/2025",
                'bulkHint' => 'Paste baris dari Excel: nama, tarif (angka 0-100, format ID atau US), tanggal berlaku (YYYY-MM-DD atau DD/MM/YYYY). Kolom dipisah TAB.',
            ])
        @endif
    </div>

    @if (! $editMode)
        <script>
            window.bulkConfig = {
                url: '{{ route('tax-rates.bulk') }}',
                example: "PPN 11%\t11\t2025-01-01\nPPh 21\t2,5\t01/01/2025",
                columns: [
                    { label: 'Nama', type: 'text', required: true },
                    { label: 'Tarif (%)', type: 'number', required: true, min: 0, max: 100 },
                    { label: 'Berlaku Dari', type: 'date', required: true }
                ]
            };
        </script>
        <script src="{{ asset('js/bulk-form.js') }}" defer></script>
    @endif
</x-app-layout>
