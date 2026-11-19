<x-guest-layout>
    <div class="card">
        <div class="space-y-1.5 p-6 pb-4">
            <h1 class="text-xl font-semibold tracking-tight">Masuk ke akun</h1>
            <p class="text-sm text-muted-foreground">Masukkan email dan password untuk melanjutkan.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-4 p-6 pt-2">
            @csrf

            <x-auth-session-status :status="session('status')" />

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="input {{ $errors->has('email') ? 'input-error' : '' }}" placeholder="nama@perusahaan.id">
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <label for="password" class="label !mb-0">Password</label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline">Lupa password?</a>
                    @endif
                </div>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="input {{ $errors->has('password') ? 'input-error' : '' }}">
                @error('password') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <label class="flex cursor-pointer items-center gap-2 text-sm">
                <input type="checkbox" name="remember">
                Ingat saya
            </label>

            <button type="submit" class="btn-primary w-full">Masuk</button>
        </form>
    </div>
</x-guest-layout>
