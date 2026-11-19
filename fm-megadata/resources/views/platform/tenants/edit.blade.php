<x-platform-layout>
    <div class="max-w-2xl mx-auto space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-brand-950">Edit Perusahaan: {{ $tenant->name }}</h2>
        </div>

        <form method="POST" action="{{ route('platform.tenants.update', $tenant) }}" class="card p-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="form-label">Nama Perusahaan</label>
                <input id="name" name="name" type="text" value="{{ old('name', $tenant->name) }}" class="form-input @error('name') input-error @enderror" required>
                @error('name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            @include('partials.company-location-fields', ['company' => $tenant, 'variant' => 'platform'])

            <div>
                <label for="plan_id" class="form-label">Paket</label>
                <select id="plan_id" name="plan_id" class="form-input @error('plan_id') input-error @enderror" required>
                    @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected(old('plan_id', $tenant->plan_id) == $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>
                @error('plan_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="trial_ends_at" class="form-label">Trial Berakhir (opsional)</label>
                <input id="trial_ends_at" name="trial_ends_at" type="date" value="{{ old('trial_ends_at', $tenant->trial_ends_at?->format('Y-m-d')) }}" class="form-input @error('trial_ends_at') input-error @enderror">
                @error('trial_ends_at')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('platform.tenants.show', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Simpan</button>
            </div>
        </form>

        <div class="card p-5">
            <h3 class="text-[15px] font-semibold text-rose-600 mb-2">Zona Berbahaya</h3>
            <p class="text-[13px] text-[#6B7A90] mb-3">Menghapus perusahaan akan menghapus seluruh data terkait (user, jurnal, akun, laporan). Tindakan ini tidak bisa dibatalkan.</p>
            <form method="POST" action="{{ route('platform.tenants.destroy', $tenant) }}" onsubmit="return confirm('Hapus tenant {{ $tenant->name }}? SEMUA data akan hilang permanen.')">
                @csrf
                @method('DELETE')
                <div class="space-y-2">
                    <input type="text" name="confirm_name" placeholder="Ketik nama perusahaan untuk konfirmasi" class="form-input" required>
                    @error('confirm_name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-secondary !py-2 !px-4 text-[13px] text-rose-600 mt-3">Hapus Perusahaan</button>
            </form>
        </div>
    </div>
</x-platform-layout>
