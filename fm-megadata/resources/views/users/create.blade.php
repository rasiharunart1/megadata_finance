<x-app-layout title="User Baru">
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">User Baru</h2>
                <p class="text-sm text-slate-500">Tambah akun karyawan baru dan tetapkan hak aksesnya.</p>
            </div>
            <div class="flex gap-2">
                <button type="button" id="bulk-toggle" class="btn-secondary text-xs">Bulk (Paste dari Excel)</button>
                <a href="{{ route('users.index') }}" class="btn-secondary text-xs">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card p-5 sm:p-6">
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input {{ $errors->has('name') ? 'border-rose-500 focus:ring-rose-500' : '' }}" placeholder="mis. Budi Santoso">
                    @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input font-mono {{ $errors->has('email') ? 'border-rose-500 focus:ring-rose-500' : '' }}" placeholder="user@megadata.net.id">
                    @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="label">Password</label>
                        <input id="password" type="password" name="password" required class="input {{ $errors->has('password') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                        @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="label">Konfirmasi Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required class="input">
                    </div>
                </div>

                <div>
                    <label for="role" class="label">Role</label>
                    <select id="role" name="role" required class="input">
                        <option value="operator" @selected(old('role') === 'operator')>Operator — input jurnal &amp; data</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin — approval &amp; laporan</option>
                        <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin — akses penuh</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                @include('partials.tenant-select', ['selectedTenantId' => old('tenant_id')])

                <div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Akun aktif (bisa login)
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>

        @include('partials.bulk-panel', [
            'bulkColumns' => ['Nama', 'Email', 'Role', 'Password (ops.)'],
            'bulkExample' => "Budi Santoso\tbudi@megadata.local\toperator\nSari Dewi\tsari@megadata.local\tadmin\tSariKuat#2025",
            'bulkHint' => 'Paste baris dari Excel: nama, email, role (super_admin/admin/operator), password opsional (min 8 karakter; default Megadata#2025 — wajib diganti user saat login pertama). Kolom dipisah TAB.',
            'bulkTenants' => $tenants,
            'bulkSelectedTenantId' => old('tenant_id'),
        ])
    </div>

    <script>
        window.bulkConfig = {
            url: '{{ route('users.bulk') }}',
            tenantSelectId: 'bulk_tenant_id',
            example: "Budi Santoso\tbudi@megadata.local\toperator\nSari Dewi\tsari@megadata.local\tadmin\tSariKuat#2025",
            columns: [
                { label: 'Nama', type: 'text', required: true },
                { label: 'Email', type: 'text', required: true },
                { label: 'Role', type: 'select', required: true, options: ['super_admin', 'admin', 'operator'] },
                { label: 'Password', type: 'text', required: false }
            ]
        };
    </script>
    <script src="{{ asset('js/bulk-form.js') }}" defer></script>
</x-app-layout>
