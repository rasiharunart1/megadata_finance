@if($tenants !== null && $tenants->isNotEmpty())
    <div>
        <label for="tenant_id" class="label">Perusahaan</label>
        <select id="tenant_id" name="tenant_id" required class="input {{ $errors->has('tenant_id') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
            @foreach($tenants as $tenant)
                <option value="{{ $tenant->id }}" @selected((string) old('tenant_id', $selectedTenantId ?? null) === (string) $tenant->id)>
                                {{ $tenant->name }}@if($tenant->slug) ({{ $tenant->slug }})@endif
                </option>
            @endforeach
        </select>
        @error('tenant_id') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
    </div>
@endif