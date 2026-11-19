@php
    /** @var \App\Models\Tenant|null $company */
    $company = $company ?? null;
    $errorClass = 'form-error';
@endphp
@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
    <script src="{{ asset('js/location-picker.js') }}" defer></script>
@endonce

<div class="space-y-4" data-location-picker>
    <div>
        <label for="lp-search" class="label">Cari lokasi di peta</label>
        <div class="flex gap-2">
            <input id="lp-search" type="text" data-lp-search class="input" placeholder="Nama tempat, jalan, atau desa. Contoh: Purwokerto Banyumas" autocomplete="off">
            <button type="button" data-lp-search-btn class="btn-secondary shrink-0">Cari</button>
        </div>
        <div data-lp-results hidden class="mt-1 rounded-md border overflow-hidden bg-card" style="border-color: var(--input-border);"></div>
    </div>

    <div>
        <div data-lp-map class="w-full rounded-md border overflow-hidden z-0" style="height: 300px; border-color: var(--input-border);"></div>
        <p class="mt-1.5 text-xs text-muted-foreground" data-lp-status aria-live="polite">Klik peta atau seret pin untuk menentukan titik lokasi.</p>
    </div>

    <div>
        <label for="address" class="label">Alamat Lengkap</label>
        <textarea id="address" name="address" rows="2" data-lp-field="address" class="input @error('address') input-error @enderror" placeholder="Jalan, nomor, RT/RW, desa/kelurahan, kecamatan">{{ old('address', $company?->address) }}</textarea>
        @error('address')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="city" class="label">Kota / Kabupaten</label>
            <input id="city" name="city" type="text" data-lp-field="city" value="{{ old('city', $company?->city) }}" class="input @error('city') input-error @enderror">
            @error('city')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="province" class="label">Provinsi</label>
            <input id="province" name="province" type="text" data-lp-field="province" value="{{ old('province', $company?->province) }}" class="input @error('province') input-error @enderror">
            @error('province')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="postal_code" class="label">Kode Pos</label>
            <input id="postal_code" name="postal_code" type="text" inputmode="numeric" maxlength="10" data-lp-field="postal_code" value="{{ old('postal_code', $company?->postal_code) }}" class="input font-mono @error('postal_code') input-error @enderror">
            @error('postal_code')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="latitude" class="label">Latitude</label>
            <input id="latitude" name="latitude" type="text" inputmode="decimal" data-lp-lat value="{{ old('latitude', $company?->latitude) }}" class="input font-mono @error('latitude') input-error @enderror" placeholder="-7.4243">
            @error('latitude')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="longitude" class="label">Longitude</label>
            <input id="longitude" name="longitude" type="text" inputmode="decimal" data-lp-lng value="{{ old('longitude', $company?->longitude) }}" class="input font-mono @error('longitude') input-error @enderror" placeholder="109.2394">
            @error('longitude')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-lp-fill class="btn-secondary !py-1.5 text-xs">Isi alamat dari titik peta</button>
        <button type="button" data-lp-clear class="btn-secondary !py-1.5 text-xs">Hapus lokasi</button>
        <span class="text-xs text-muted-foreground">Koordinat boleh diketik manual.</span>
    </div>
</div>
