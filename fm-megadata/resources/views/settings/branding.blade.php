<x-app-layout>
    <div class="max-w-2xl mx-auto space-y-4">
        <div>
            <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Branding Tenant</h2>
            <p class="text-sm text-slate-500">Atur nama perusahaan dan logo yang tampil di seluruh halaman tenant Anda.</p>
        </div>

        <form method="POST" action="{{ route('settings.branding') }}" enctype="multipart/form-data" class="card p-5 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="company_name" class="label">Nama Perusahaan</label>
                                <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $tenant->company_name) }}" class="input @error('company_name') border-rose-500 @enderror" placeholder="Contoh: PT Maju Bersama Finance">
                <p class="text-xs text-slate-400 mt-1">Kosongkan untuk memakai nama bawaan "MEGADATA".</p>
                                @error('company_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="logo" class="label">Logo Perusahaan</label>

                @if ($tenant->hasCustomLogo())
                <div class="flex items-center gap-4 mb-3">
                    <img src="{{ $tenant->brandLogoUrl() }}" alt="{{ $tenant->brandName() }}" class="h-14 w-14 object-contain border border-slate-200 rounded-xl bg-white p-1.5">
                    <span class="text-xs text-slate-500">Logo saat ini.</span>
                </div>
                @endif

                <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp,image/svg+xml" class="input @error('logo') border-rose-500 @enderror">
                <p class="text-xs text-slate-400 mt-1">Format JPG, PNG, WebP, atau SVG. Maksimal 2 MB.</p>
                                @error('logo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            @if ($tenant->hasCustomLogo())
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                Hapus logo dan kembali ke logo bawaan
            </label>
            @endif

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                <a href="{{ route('dashboard') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-app-layout>