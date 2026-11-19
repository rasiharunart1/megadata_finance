<x-guest-layout>
    <div class="card !p-6">
        <h1 class="text-xl font-semibold tracking-tight">Ganti password</h1>
        <p class="mt-1 text-sm text-muted-foreground">Password Anda diatur oleh administrator. Buat password baru yang hanya Anda ketahui sebelum melanjutkan.</p>

        @if (session('error'))
            <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('password.force.update') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="current_password" class="label">Password saat ini (sementara)</label>
                <input id="current_password" type="password" name="current_password" required autofocus autocomplete="current-password"
                       class="input {{ $errors->has('current_password') ? 'border-destructive' : '' }}">
                @error('current_password') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="label">Password baru</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                       class="input {{ $errors->has('password') ? 'border-destructive' : '' }}">
                <p class="mt-1 text-xs text-muted-foreground">Minimal 8 karakter dan harus berbeda dari password sementara.</p>
                @error('password') <p class="mt-1 text-sm text-destructive">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="label">Ulangi password baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
            </div>

            <button type="submit" class="btn-primary w-full">Simpan password</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-sm text-muted-foreground hover:text-foreground">Keluar</button>
        </form>
    </div>
</x-guest-layout>
