<x-app-layout>
    <div class="max-w-2xl mx-auto space-y-4">
        <div>
            <h2 class="text-xl font-semibold text-foreground tracking-tight">Branding Platform</h2>
            <p class="text-sm text-muted-foreground">Atur nama dan logo platform SaaS yang tampil sebagai default di seluruh halaman.</p>
        </div>

        <form method="POST" action="{{ route('settings.platform-branding.update') }}" enctype="multipart/form-data" class="card p-5 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="platform_name" class="label">Nama Platform</label>
                <input id="platform_name" name="platform_name" type="text" value="{{ old('platform_name', $platformName) }}" class="input @error('platform_name') border-rose-500 @enderror" placeholder="Contoh: NHMedia Finance">
                <p class="text-xs text-muted-foreground mt-1">Kosongkan untuk memakai nama bawaan "{{ config('brand.name') }}".</p>
                @error('platform_name')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="logo" class="label">Logo Platform</label>

                @if ($hasCustomLogo)
                <div class="flex items-center gap-4 mb-3">
                    <img src="{{ $logoUrl }}" alt="Logo Platform" class="h-14 w-14 object-contain border border-border rounded-md bg-white p-1.5">
                    <span class="text-xs text-muted-foreground">Logo saat ini.</span>
                </div>
                @endif

                <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp,image/svg+xml" class="input @error('logo') border-rose-500 @enderror">
                <p class="text-xs text-muted-foreground mt-1">Format JPG, PNG, WebP, atau SVG. Maksimal 2 MB.</p>
                @error('logo')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
            </div>

            @if ($hasCustomLogo)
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
