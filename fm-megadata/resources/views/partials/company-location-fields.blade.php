@php
    /** @var \App\Models\Tenant|null $company */
    $company = $company ?? null;
    $inputClass = ($variant ?? 'app') === 'platform' ? 'form-input' : 'input';
    $labelClass = ($variant ?? 'app') === 'platform' ? 'form-label' : 'label';
    $errorClass = ($variant ?? 'app') === 'platform' ? 'form-error' : 'mt-1 text-xs text-rose-600';
@endphp
<div class="space-y-4">
    <div>
        <label for="address" class="{{ $labelClass }}">Alamat Perusahaan</label>
        <textarea id="address" name="address" rows="2" class="{{ $inputClass }} @error('address') border-rose-500 @enderror" placeholder="Jalan, desa/kelurahan, kecamatan">{{ old('address', $company?->address) }}</textarea>
        @error('address')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="city" class="{{ $labelClass }}">Kota / Kabupaten</label>
            <input id="city" name="city" type="text" value="{{ old('city', $company?->city) }}" class="{{ $inputClass }} @error('city') border-rose-500 @enderror">
            @error('city')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="latitude" class="{{ $labelClass }}">Latitude</label>
            <input id="latitude" name="latitude" type="text" inputmode="decimal" value="{{ old('latitude', $company?->latitude) }}" class="{{ $inputClass }} font-mono @error('latitude') border-rose-500 @enderror" placeholder="-6.200000">
            @error('latitude')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="longitude" class="{{ $labelClass }}">Longitude</label>
            <input id="longitude" name="longitude" type="text" inputmode="decimal" value="{{ old('longitude', $company?->longitude) }}" class="{{ $inputClass }} font-mono @error('longitude') border-rose-500 @enderror" placeholder="106.816666">
            @error('longitude')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="text-xs text-slate-400">Koordinat dipakai untuk menampilkan lokasi perusahaan pada peta dashboard platform. Klik kanan lokasi di peta (mis. Google Maps) lalu salin angka koordinatnya.</p>
</div>
