<x-platform-layout>
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground">Perusahaan Baru</h2>
                <p class="text-[13px] text-muted-foreground">Setelah disimpan, sistem otomatis membuat akun admin, akun Laba Ditahan, tarif PPN, dan periode berjalan.</p>
            </div>
            <a href="{{ route('platform.tenants.index') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Kembali</a>
        </div>

        @if ($errors->any())
            <div class="flash-error px-4 py-2.5 text-[13px] font-medium">Periksa kembali isian yang bertanda merah.</div>
        @endif

        <form method="POST" action="{{ route('platform.tenants.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            {{-- 1. Identitas --}}
            <section class="card p-5 sm:p-6 space-y-4">
                <header>
                    <h3 class="text-[15px] font-semibold text-foreground">1. Identitas Perusahaan</h3>
                    <p class="text-xs text-muted-foreground">Nama brand tampil di sidebar dan laporan perusahaan.</p>
                </header>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="label">Nama Perusahaan <span class="text-rose-500">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" class="input @error('name') input-error @enderror" required autofocus placeholder="PT Maju Bersama">
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="company_name" class="label">Nama Brand <span class="text-muted-foreground font-normal normal-case">(opsional)</span></label>
                        <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" class="input @error('company_name') input-error @enderror" placeholder="Kosong = memakai nama perusahaan">
                        @error('company_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="slug" class="label">Slug</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug') }}" class="input font-mono @error('slug') input-error @enderror" placeholder="otomatis dari nama">
                        @error('slug')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="logo" class="label">Logo <span class="text-muted-foreground font-normal normal-case">(JPG/PNG/WebP, maks 2 MB)</span></label>
                        <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="input !py-1.5 @error('logo') input-error @enderror">
                        @error('logo')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="contact_email" class="label">Email Kontak</label>
                        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email') }}" class="input @error('contact_email') input-error @enderror" placeholder="info@perusahaan.co.id">
                        @error('contact_email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="contact_phone" class="label">Telepon</label>
                        <input id="contact_phone" name="contact_phone" type="text" inputmode="tel" value="{{ old('contact_phone') }}" class="input @error('contact_phone') input-error @enderror" placeholder="0812xxxxxxx">
                        @error('contact_phone')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            {{-- 2. Lokasi --}}
            <section class="card p-5 sm:p-6 space-y-4">
                <header>
                    <h3 class="text-[15px] font-semibold text-foreground">2. Alamat &amp; Lokasi</h3>
                    <p class="text-xs text-muted-foreground">Cari alamat atau tandai titik di peta; kolom alamat terisi otomatis dan masih bisa diubah.</p>
                </header>
                @include('partials.company-location-fields', ['company' => null])
            </section>

            {{-- 3. Paket --}}
            <section class="card p-5 sm:p-6 space-y-4">
                <header>
                    <h3 class="text-[15px] font-semibold text-foreground">3. Paket Langganan</h3>
                    <p class="text-xs text-muted-foreground">Batas pengguna dan jurnal per bulan diberlakukan otomatis sesuai paket.</p>
                </header>

                @php $selectedPlan = old('plan_id', $plans->firstWhere('slug', 'trial')?->id ?? $plans->first()?->id); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($plans as $plan)
                        <label class="block cursor-pointer">
                            <input type="radio" name="plan_id" value="{{ $plan->id }}" class="peer sr-only" @checked($selectedPlan == $plan->id) required>
                            <div class="h-full rounded-md border p-3.5 transition peer-checked:border-brand-500 peer-checked:ring-2 peer-checked:ring-brand-400/40 peer-focus-visible:ring-2 hover:border-brand-300" style="border-color: var(--input-border);">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-semibold text-foreground">{{ $plan->name }}</span>
                                    <span class="font-mono text-[13px] text-primary">{{ $plan->price_monthly > 0 ? 'Rp '.number_format($plan->price_monthly, 0, ',', '.') : 'Gratis' }}</span>
                                </div>
                                <ul class="mt-2 space-y-0.5 text-xs text-muted-foreground">
                                    <li>{{ $plan->max_users ? $plan->max_users.' pengguna' : 'Pengguna tak terbatas' }}</li>
                                    <li>{{ $plan->max_journals_per_month ? number_format($plan->max_journals_per_month, 0, ',', '.').' jurnal/bulan' : 'Jurnal tak terbatas' }}</li>
                                </ul>
                                @if ($plan->description)
                                    <p class="mt-2 text-xs text-muted-foreground">{{ $plan->description }}</p>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('plan_id')<p class="form-error">{{ $message }}</p>@enderror

                <div class="max-w-xs">
                    <label for="trial_days" class="label">Masa Trial <span class="text-muted-foreground font-normal normal-case">(hari, 0 = tanpa trial)</span></label>
                    <input id="trial_days" name="trial_days" type="number" min="0" max="365" value="{{ old('trial_days', 14) }}" class="input font-mono @error('trial_days') input-error @enderror">
                    @error('trial_days')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </section>

            {{-- 4. Admin --}}
            <section class="card p-5 sm:p-6 space-y-4">
                <header>
                    <h3 class="text-[15px] font-semibold text-foreground">4. Akun Admin Perusahaan</h3>
                    <p class="text-xs text-muted-foreground">Admin pertama yang memegang input data dan approval. Owner bisa ditambahkan kemudian.</p>
                </header>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="admin_name" class="label">Nama Admin <span class="text-rose-500">*</span></label>
                        <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name') }}" class="input @error('admin_name') input-error @enderror" required>
                        @error('admin_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="admin_email" class="label">Email Admin <span class="text-rose-500">*</span></label>
                        <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" class="input @error('admin_email') input-error @enderror" required>
                        @error('admin_email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="admin_password" class="label">Password Awal <span class="text-rose-500">*</span> <span class="text-muted-foreground font-normal normal-case">(min. 8 karakter)</span></label>
                        <div class="flex gap-2">
                            <input id="admin_password" name="admin_password" type="text" value="{{ old('admin_password') }}" class="input font-mono @error('admin_password') input-error @enderror" autocomplete="new-password" required minlength="8">
                            <button type="button" id="generate-password" class="btn-secondary shrink-0">Buat acak</button>
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">Catat dan bagikan ke admin melalui jalur aman; password ini tidak ditampilkan lagi setelah disimpan.</p>
                        @error('admin_password')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <input type="hidden" name="coa_template" value="0">
                        <label class="flex items-start gap-2 text-sm text-foreground cursor-pointer">
                            <input type="checkbox" name="coa_template" value="1" @checked(old('coa_template', true)) class="mt-0.5 rounded border-slate-300 text-primary focus:ring-brand-500">
                            <span>Pasang <strong>COA template</strong> (39 akun UMKM jasa: Kas, Bank, Piutang, Hutang, Modal, Pendapatan, Beban). Bisa diubah setelahnya. Kosongkan bila perusahaan akan mengimpor COA sendiri.</span>
                        </label>
                    </div>
                </div>
            </section>

            {{-- 5. Catatan --}}
            <section class="card p-5 sm:p-6 space-y-3">
                <h3 class="text-[15px] font-semibold text-foreground">5. Catatan Internal <span class="text-muted-foreground font-normal text-xs">(opsional, hanya terlihat super admin)</span></h3>
                <textarea id="notes" name="notes" rows="2" class="input @error('notes') input-error @enderror" placeholder="Mis. sumber lead, kesepakatan harga, PIC">{{ old('notes') }}</textarea>
                @error('notes')<p class="form-error">{{ $message }}</p>@enderror
            </section>

            <div class="flex items-center justify-end gap-2">
                <a href="{{ route('platform.tenants.index') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-5 text-[13px]">Buat Perusahaan</button>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('generate-password')?.addEventListener('click', function () {
            var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
            var bytes = new Uint32Array(16);
            crypto.getRandomValues(bytes);
            document.getElementById('admin_password').value = Array.from(bytes, function (b) { return chars[b % chars.length]; }).join('');
        });
    </script>
</x-platform-layout>
