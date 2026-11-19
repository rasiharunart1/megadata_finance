<x-platform-layout>
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground">Edit Perusahaan</h2>
                <p class="text-[13px] text-muted-foreground">{{ $tenant->name }} <span class="font-mono text-xs text-muted-foreground">&middot; {{ $tenant->slug }}</span></p>
            </div>
            <a href="{{ route('platform.tenants.show', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Kembali</a>
        </div>

        @if ($errors->any())
            <div class="flash-error px-4 py-2.5 text-[13px] font-medium">Periksa kembali isian yang bertanda merah.</div>
        @endif

        <form method="POST" action="{{ route('platform.tenants.update', $tenant) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <section class="card p-5 sm:p-6 space-y-4">
                <header>
                    <h3 class="text-[15px] font-semibold text-foreground">1. Identitas Perusahaan</h3>
                </header>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="label">Nama Perusahaan <span class="text-rose-500">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $tenant->name) }}" class="input @error('name') input-error @enderror" required>
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="company_name" class="label">Nama Brand</label>
                        <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $tenant->company_name) }}" class="input @error('company_name') input-error @enderror" placeholder="Kosong = memakai nama perusahaan">
                        @error('company_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="slug" class="label">Slug</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug', $tenant->slug) }}" class="input font-mono @error('slug') input-error @enderror">
                        @error('slug')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div></div>
                    <div>
                        <label for="contact_email" class="label">Email Kontak</label>
                        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $tenant->contact_email) }}" class="input @error('contact_email') input-error @enderror">
                        @error('contact_email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="contact_phone" class="label">Telepon</label>
                        <input id="contact_phone" name="contact_phone" type="text" inputmode="tel" value="{{ old('contact_phone', $tenant->contact_phone) }}" class="input @error('contact_phone') input-error @enderror">
                        @error('contact_phone')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="card p-5 sm:p-6 space-y-4">
                <header>
                    <h3 class="text-[15px] font-semibold text-foreground">2. Alamat &amp; Lokasi</h3>
                    <p class="text-xs text-muted-foreground">Seret pin atau klik peta untuk memindahkan lokasi.</p>
                </header>
                @include('partials.company-location-fields', ['company' => $tenant])
            </section>

            <section class="card p-5 sm:p-6 space-y-4">
                <header>
                    <h3 class="text-[15px] font-semibold text-foreground">3. Paket Langganan</h3>
                </header>

                @php $selectedPlan = old('plan_id', $tenant->plan_id); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($plans as $plan)
                        <label class="block cursor-pointer">
                            <input type="radio" name="plan_id" value="{{ $plan->id }}" class="peer sr-only" @checked($selectedPlan == $plan->id)>
                            <div class="h-full rounded-md border p-3.5 transition peer-checked:border-brand-500 peer-checked:ring-2 peer-checked:ring-brand-400/40 peer-focus-visible:ring-2 hover:border-brand-300" style="border-color: var(--input-border);">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-semibold text-foreground">{{ $plan->name }}</span>
                                    <span class="font-mono text-[13px] text-primary">{{ $plan->price_monthly > 0 ? 'Rp '.number_format($plan->price_monthly, 0, ',', '.') : 'Gratis' }}</span>
                                </div>
                                <ul class="mt-2 space-y-0.5 text-xs text-muted-foreground">
                                    <li>{{ $plan->max_users ? $plan->max_users.' pengguna' : 'Pengguna tak terbatas' }}</li>
                                    <li>{{ $plan->max_journals_per_month ? number_format($plan->max_journals_per_month, 0, ',', '.').' jurnal/bulan' : 'Jurnal tak terbatas' }}</li>
                                </ul>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('plan_id')<p class="form-error">{{ $message }}</p>@enderror

                <div class="max-w-xs">
                    <label for="trial_ends_at" class="label">Trial Berakhir <span class="text-muted-foreground font-normal normal-case">(opsional)</span></label>
                    <input id="trial_ends_at" name="trial_ends_at" type="date" value="{{ old('trial_ends_at', $tenant->trial_ends_at?->format('Y-m-d')) }}" class="input @error('trial_ends_at') input-error @enderror">
                    @error('trial_ends_at')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </section>

            <section class="card p-5 sm:p-6 space-y-3">
                <h3 class="text-[15px] font-semibold text-foreground">4. Catatan Internal <span class="text-muted-foreground font-normal text-xs">(hanya terlihat super admin)</span></h3>
                <textarea id="notes" name="notes" rows="2" class="input @error('notes') input-error @enderror">{{ old('notes', $tenant->notes) }}</textarea>
                @error('notes')<p class="form-error">{{ $message }}</p>@enderror
            </section>

            <div class="flex items-center justify-end gap-2">
                <a href="{{ route('platform.tenants.show', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-5 text-[13px]">Simpan Perubahan</button>
            </div>
        </form>

        <section class="card p-5 sm:p-6 border border-rose-200">
            <h3 class="text-[15px] font-semibold text-destructive mb-1">Zona Berbahaya</h3>
            <p class="text-[13px] text-muted-foreground mb-3">Menghapus perusahaan akan menghapus seluruh data terkait (user, jurnal, akun, laporan). Tindakan ini tidak bisa dibatalkan.</p>
            <form method="POST" action="{{ route('platform.tenants.destroy', $tenant) }}" onsubmit="return confirm('Hapus perusahaan {{ addslashes($tenant->name) }}? SEMUA data akan hilang permanen.')" class="space-y-3 max-w-md">
                @csrf
                @method('DELETE')
                <div>
                    <input type="text" name="confirm_name" placeholder="Ketik nama perusahaan untuk konfirmasi" class="input" required>
                    @error('confirm_name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-danger !py-2 !px-4 text-[13px]">Hapus Perusahaan</button>
            </form>
        </section>
    </div>
</x-platform-layout>
