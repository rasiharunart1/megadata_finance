<x-app-layout title="Edit User">
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Edit User</h2>
                <p class="text-sm text-slate-500 font-mono">{{ $user->email }}</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card p-5 sm:p-6">
            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="input {{ $errors->has('name') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="input font-mono {{ $errors->has('email') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="label">Password Baru <span class="text-slate-400 font-normal text-xs">(kosongkan jika tidak diganti)</span></label>
                    <input id="password" type="password" name="password" class="input {{ $errors->has('password') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="input">
                </div>

                <div>
                    <label for="role" class="label">Role</label>
                    <select id="role" name="role" required class="input">
                        <option value="operator" @selected(old('role', $user->role) === 'operator')>Operator — input jurnal &amp; data</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin — approval &amp; laporan</option>
                        <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>Super Admin — akses penuh</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                @include('partials.tenant-select', ['selectedTenantId' => old('tenant_id', $user->tenant_id)])

                <div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Akun aktif (bisa login)
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
