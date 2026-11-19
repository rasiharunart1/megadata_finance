<x-platform-layout>
    <div class="max-w-2xl mx-auto space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-brand-950">Perusahaan Baru</h2>
            <p class="text-[13px] text-[#6B7A90]">Onboarding otomatis: super admin, CoA, PPN, template jurnal, dan periode berjalan akan dibuat.</p>
        </div>

        <form method="POST" action="{{ route('platform.tenants.store') }}" enctype="multipart/form-data" class="card p-5 space-y-4">
            @csrf
            <div>
                <label for="name" class="form-label">Nama Perusahaan</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" class="form-input @error('name') input-error @enderror" required autofocus>
                @error('name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                        <label for="company_name" class="form-label">Nama Perusahaan (opsional)</label>
                        <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" class="form-input @error('company_name') input-error @enderror" placeholder="Nama brand yang tampil di UI perusahaan">
                        @error('company_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    @include('partials.company-location-fields', ['company' => null, 'variant' => 'platform'])

                    <div>
                        <label for="logo" class="form-label">Logo Perusahaan (opsional)</label>
                        <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp,image/svg+xml" class="form-input @error('logo') input-error @enderror">
                        <p class="text-[12px] text-[#6B7A90] mt-1">JPG/PNG/WebP/SVG, maks 2 MB.</p>
                        @error('logo')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="slug" class="form-label">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug') }}" class="form-input @error('slug') input-error @enderror" placeholder="otomatis dari nama" >
                @error('slug')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="plan_id" class="form-label">Paket</label>
                <select id="plan_id" name="plan_id" class="form-input @error('plan_id') input-error @enderror" required>
                    @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>
                @error('plan_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="trial_days" class="form-label">Masa Trial (hari, opsional)</label>
                <input id="trial_days" name="trial_days" type="number" min="0" max="90" value="{{ old('trial_days', 14) }}" class="form-input @error('trial_days') input-error @enderror">
                @error('trial_days')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="soft-divider"></div>

            <div>
                <label for="admin_name" class="form-label">Nama Super Admin</label>
                <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name') }}" class="form-input @error('admin_name') input-error @enderror" required>
                @error('admin_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="admin_email" class="form-label">Email Super Admin</label>
                <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" class="form-input @error('admin_email') input-error @enderror" required>
                @error('admin_email')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="admin_password" class="form-label">Password Super Admin</label>
                <input id="admin_password" name="admin_password" type="text" value="{{ old('admin_password') }}" class="form-input font-mono @error('admin_password') input-error @enderror" placeholder="kosongkan = acak 16 karakter" autocomplete="new-password">
                @error('admin_password')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('platform.tenants.index') }}" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</a>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Buat Perusahaan</button>
            </div>
        </form>
    </div>
</x-platform-layout>
