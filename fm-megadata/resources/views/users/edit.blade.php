<x-app-layout title="Edit User">
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#1E293B]">Edit User: {{ $user->name }}</h2>
            <a href="{{ route('users.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="input {{ $errors->has('name') ? 'border-[#BE123C]' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="input {{ $errors->has('email') ? 'border-[#BE123C]' : '' }}">
                    @error('email') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="label">Password Baru <span class="text-[#64748B] font-normal">(kosongkan jika tidak diganti)</span></label>
                    <input id="password" type="password" name="password" class="input {{ $errors->has('password') ? 'border-[#BE123C]' : '' }}">
                    @error('password') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="input">
                </div>

                <div>
                    <label for="role" class="label">Role</label>
                    <select id="role" name="role" required class="input">
                        <option value="operator" @selected(old('role', $user->role) === 'operator')>Operator ? input jurnal & data</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin ? approval & laporan</option>
                        <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>Super Admin ? akses penuh</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                        Akun aktif (bisa login)
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
