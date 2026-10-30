<x-app-layout title="User Baru">
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#1E293B]">User Baru</h2>
            <div class="flex gap-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
                <a href="{{ route('users.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </div>

        <div id="single-form" class="card">
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input {{ $errors->has('name') ? 'border-[#BE123C]' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input {{ $errors->has('email') ? 'border-[#BE123C]' : '' }}">
                    @error('email') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" type="password" name="password" required class="input {{ $errors->has('password') ? 'border-[#BE123C]' : '' }}">
                    @error('password') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required class="input">
                </div>

                <div>
                    <label for="role" class="label">Role</label>
                    <select id="role" name="role" required class="input">
                        <option value="operator" @selected(old('role') === 'operator')>Operator ? input jurnal & data</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin ? approval & laporan</option>
                        <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin ? akses penuh</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Akun aktif (bisa login)
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>

        @include('partials.bulk-panel', [
            'bulkColumns' => ['Nama', 'Email', 'Role', 'Password (ops.)'],
            'bulkExample' => "Budi Santoso\tbudi@megadata.local\toperator\nSari Dewi\tsari@megadata.local\tadmin\tSariKuat#2025",
            'bulkHint' => 'Paste baris dari Excel: nama, email, role (super_admin/admin/operator), password opsional (min 8 karakter; default Megadata#2025 — wajib diganti user saat login pertama). Kolom dipisah TAB.',
        ])
    </div>

    <script>
        window.bulkConfig = {
            url: '{{ route('users.bulk') }}',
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
