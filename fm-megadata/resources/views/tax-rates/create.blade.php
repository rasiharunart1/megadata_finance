@php $editMode = isset($taxRate); @endphp
<x-app-layout title="{{ $editMode ? 'Edit Tarif Pajak' : 'Tarif Pajak Baru' }}">
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#1E293B]">{{ $editMode ? 'Edit Tarif: '.$taxRate->name : 'Tarif Pajak Baru' }}</h2>
            <div class="flex gap-2">
                @if (! $editMode)
                    <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
                @endif
                <a href="{{ route('tax-rates.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card">
            <form method="POST" action="{{ $editMode ? route('tax-rates.update', $taxRate) : route('tax-rates.store') }}" class="space-y-4">
                @csrf
                @if ($editMode) @method('PUT') @endif

                <div>
                    <label for="name" class="label">Nama Tarif</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $editMode ? $taxRate->name : '') }}" required placeholder="contoh: PPN 11%" class="input {{ $errors->has('name') ? 'border-[#BE123C]' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="rate" class="label">Tarif (%)</label>
                    <input id="rate" type="number" name="rate" value="{{ old('rate', $editMode ? $taxRate->rate : '') }}" required step="0.01" min="0" max="100" class="input font-mono {{ $errors->has('rate') ? 'border-[#BE123C]' : '' }}">
                    @error('rate') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="effective_from" class="label">Berlaku Dari</label>
                    <input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from', $editMode ? $taxRate->effective_from->format('Y-m-d') : '') }}" required class="input {{ $errors->has('effective_from') ? 'border-[#BE123C]' : '' }}">
                    @error('effective_from') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editMode ? $taxRate->is_active : true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Tarif aktif
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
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
