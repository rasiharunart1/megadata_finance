{{-- Form paket (dipakai create & edit). Variabel: $plan (Plan|null). --}}
@php
    $plan ??= null;
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="form-label">Nama paket</label>
        <input id="name" name="name" type="text" value="{{ old('name', $plan?->name) }}" maxlength="255"
               class="form-input @error('name') input-error @enderror" required @if (! $plan) autofocus @endif>
        @error('name')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="slug" class="form-label">Kode (slug) <span class="font-normal text-muted-foreground">(opsional)</span></label>
        <input id="slug" name="slug" type="text" value="{{ old('slug', $plan?->slug) }}" maxlength="50" pattern="[a-z0-9\-]+" @if ($plan?->isDefault()) readonly @endif
               class="form-input font-mono @error('slug') input-error @enderror" placeholder="dibuat otomatis dari nama" aria-describedby="slug-hint">
        @error('slug')
            <p class="form-error">{{ $message }}</p>
        @else
            <p id="slug-hint" class="mt-1 text-xs text-muted-foreground">
                @if ($plan?->isDefault())
                    Paket bawaan untuk perusahaan yang dibuat manual; kodenya tidak bisa diubah.
                @else
                    Huruf kecil, angka, tanda minus. Contoh: <span class="font-mono">business</span>.
                @endif
            </p>
        @enderror
    </div>
</div>

<div>
    <label for="description" class="form-label">Deskripsi <span class="font-normal text-muted-foreground">(tampil di halaman pendaftaran)</span></label>
    <textarea id="description" name="description" rows="2" maxlength="2000"
              class="form-input @error('description') input-error @enderror" placeholder="Contoh: Paket standar untuk usaha kecil.">{{ old('description', $plan?->description) }}</textarea>
    @error('description')<p class="form-error">{{ $message }}</p>@enderror
</div>

<div>
    <label for="price_monthly" class="form-label">Harga / bulan (Rp)</label>
    <input id="price_monthly" name="price_monthly" type="text" data-money data-money-decimals="0" inputmode="numeric"
           value="{{ old('price_monthly', $plan?->price_monthly ?? 0) }}" class="form-input @error('price_monthly') input-error @enderror" required>
    @error('price_monthly')
        <p class="form-error">{{ $message }}</p>
    @else
        <p class="mt-1 text-xs text-muted-foreground">Rp 0 = paket gratis. Paket gratis tidak ditawarkan di pendaftaran mandiri.</p>
    @enderror
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="max_users" class="form-label">Maks. pengguna</label>
        <input id="max_users" name="max_users" type="number" min="1" value="{{ old('max_users', $plan?->max_users) }}"
               class="form-input @error('max_users') input-error @enderror" placeholder="Kosong = tanpa batas">
        @error('max_users')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="max_journals_per_month" class="form-label">Maks. jurnal / bulan</label>
        <input id="max_journals_per_month" name="max_journals_per_month" type="number" min="1" value="{{ old('max_journals_per_month', $plan?->max_journals_per_month) }}"
               class="form-input @error('max_journals_per_month') input-error @enderror" placeholder="Kosong = tanpa batas">
        @error('max_journals_per_month')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>

<label class="flex cursor-pointer items-start gap-2.5 text-[13px]">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="mt-0.5" @checked(old('is_active', $plan?->is_active ?? true))>
    <span>
        <span class="font-medium text-foreground">Aktif</span>
        <span class="block text-muted-foreground">Paket nonaktif tidak bisa dipilih untuk perusahaan baru. Perusahaan yang sudah memakainya tidak berubah.</span>
    </span>
</label>
