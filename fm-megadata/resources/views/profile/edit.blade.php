<x-app-layout :title="'Profil Saya'">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="card p-5 sm:p-6">
            <h2 class="text-base font-heading font-semibold text-slate-900">Informasi Akun</h2>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="label">Nama</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="input {{ $errors->has('name') ? '!border-rose-500' : '' }}">
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="input {{ $errors->has('email') ? '!border-rose-500' : '' }}">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Role</div>
                        <div class="mt-1"><span class="badge-approved">{{ $user->roleLabel() }}</span></div>
                    </div>
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Status</div>
                        <div class="mt-1">
                            @if ($user->is_active)
                                <span class="badge-approved">Aktif</span>
                            @else
                                <span class="badge-rejected">Nonaktif</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
                </div>
            </form>
        </div>

        <div class="card p-5 sm:p-6">
            <h2 class="text-base font-heading font-semibold text-slate-900">Ganti Password</h2>

            <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="current_password" class="label">Password Saat Ini</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                           class="input {{ $errors->updatePassword?->has('current_password') ? '!border-rose-500' : '' }}">
                    @error('updatePassword.current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="label">Password Baru</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           class="input {{ $errors->updatePassword?->has('password') ? '!border-rose-500' : '' }}">
                    @error('updatePassword.password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                           class="input {{ $errors->updatePassword?->has('password_confirmation') ? '!border-rose-500' : '' }}">
                    @error('updatePassword.password_confirmation') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary text-xs">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
