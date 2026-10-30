<x-app-layout :title="'Profil Saya'">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="card">
            <h2 class="text-lg font-bold text-[#1E293B]">Informasi Akun</h2>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="label">Nama</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="input {{ $errors->has('name') ? 'border-[#BE123C]' : '' }}">
                        @error('name') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="input {{ $errors->has('email') ? 'border-[#BE123C]' : '' }}">
                        @error('email') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wider text-[#64748B]">Role</div>
                        <div class="mt-1"><span class="badge-approved">{{ $user->roleLabel() }}</span></div>
                    </div>
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wider text-[#64748B]">Status</div>
                        <div class="mt-1">
                            @if ($user->is_active)
                                <span class="badge-approved">Aktif</span>
                            @else
                                <span class="badge-rejected">Nonaktif</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2 class="text-lg font-bold text-[#1E293B]">Ganti Password</h2>

            <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="current_password" class="label">Password Saat Ini</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                           class="input {{ $errors->updatePassword?->has('current_password') ? 'border-[#BE123C]' : '' }}">
                    @error('updatePassword.current_password') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="label">Password Baru</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           class="input {{ $errors->updatePassword?->has('password') ? 'border-[#BE123C]' : '' }}">
                    @error('updatePassword.password') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                           class="input {{ $errors->updatePassword?->has('password_confirmation') ? 'border-[#BE123C]' : '' }}">
                    @error('updatePassword.password_confirmation') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
