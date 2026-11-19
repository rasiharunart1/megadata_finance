<x-app-layout>
    <div class="max-w-2xl mx-auto space-y-4">
        <div>
            <h2 class="text-xl font-semibold text-foreground tracking-tight">Profil Perusahaan</h2>
            <p class="text-sm text-muted-foreground">Atur nama, alamat, lokasi peta, kontak, dan logo perusahaan Anda.</p>
        </div>

        <form method="POST" action="{{ route('settings.branding') }}" enctype="multipart/form-data" class="card p-5 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="company_name" class="label">Nama Perusahaan</label>
                                <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $tenant->company_name) }}" class="input @error('company_name') border-rose-500 @enderror" placeholder="Contoh: PT Maju Bersama Finance">
                <p class="text-xs text-muted-foreground mt-1">Kosongkan untuk memakai nama bawaan "{{ config('brand.name') }}".</p>
                                @error('company_name')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
            </div>

            @include('partials.company-location-fields', ['company' => $tenant, 'variant' => 'app'])

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="contact_email" class="label">Email Perusahaan</label>
                    <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $tenant->contact_email) }}" class="input @error('contact_email') border-rose-500 @enderror">
                    @error('contact_email')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="contact_phone" class="label">Telepon</label>
                    <input id="contact_phone" name="contact_phone" type="text" value="{{ old('contact_phone', $tenant->contact_phone) }}" class="input @error('contact_phone') border-rose-500 @enderror">
                    @error('contact_phone')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="logo" class="label">Logo Perusahaan</label>

                @if ($tenant->hasCustomLogo())
                <div class="flex items-center gap-4 mb-3">
                    <img src="{{ $tenant->brandLogoUrl() }}" alt="{{ $tenant->brandName() }}" class="h-14 w-14 object-contain border border-border rounded-md bg-white p-1.5">
                    <span class="text-xs text-muted-foreground">Logo saat ini.</span>
                </div>
                @endif

                <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp,image/svg+xml" class="input @error('logo') border-rose-500 @enderror">
                <p class="text-xs text-muted-foreground mt-1">Format JPG, PNG, WebP, atau SVG. Maksimal 2 MB.</p>
                                @error('logo')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
            </div>

            @if ($tenant->hasCustomLogo())
            <label class="flex items-center gap-2 text-sm text-muted-foreground">
                <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-primary focus:ring-brand-500">
                Hapus logo dan kembali ke logo bawaan
            </label>
            @endif

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-border">
                <a href="{{ route('dashboard') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-app-layout>