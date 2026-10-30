<x-platform-layout>
    <div class="max-w-xl mx-auto space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-brand-950">Edit Paket: {{ $plan->name }}</h2>
        </div>

        <form method="POST" action="{{ route('platform.plans.update', $plan) }}" class="card p-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="form-label">Nama Paket</label>
                <input id="name" name="name" type="text" value="{{ old('name', $plan->name) }}" class="form-input @error('name') input-error @enderror" required>
                @error('name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="max_users" class="form-label">Maks User (kosong = unlimited)</label>
                <input id="max_users" name="max_users" type="number" min="1" value="{{ old('max_users', $plan->max_users) }}" class="form-input @error('max_users') input-error @enderror">
                @error('max_users')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="max_journals_per_month" class="form-label">Maks Jurnal / Bulan (kosong = unlimited)</label>
                <input id="max_journals_per_month" name="max_journals_per_month" type="number" min="1" value="{{ old('max_journals_per_month', $plan->max_journals_per_month) }}" class="form-input @error('max_journals_per_month') input-error @enderror">
                @error('max_journals_per_month')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="price_monthly" class="form-label">Harga / Bulan (Rp)</label>
                <input id="price_monthly" name="price_monthly" type="number" min="0" step="0.01" value="{{ old('price_monthly', $plan->price_monthly) }}" class="form-input @error('price_monthly') input-error @enderror">
                @error('price_monthly')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('platform.plans.index') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Simpan</button>
            </div>
        </form>
    </div>
</x-platform-layout>
