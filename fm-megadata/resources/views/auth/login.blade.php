<x-guest-layout>
    <div class="card !p-6">
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="input {{ $errors->has('email') ? 'border-[#BE123C]' : '' }}" placeholder="nama@megadata.id">
                @error('email') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div class="mt-4">
                <label for="password" class="label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="input {{ $errors->has('password') ? 'border-[#BE123C]' : '' }}" placeholder="????????">
                @error('password') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div class="mt-4 flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-[#64748B] cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
                    Ingat saya
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm text-brand-600 hover:text-brand-700 font-medium">
                        Lupa password?
                    </a>
                @endif
            </div>

            <div class="mt-6">
                <button type="submit" class="btn-primary w-full justify-center">
                    Masuk
                </button>
            </div>
        </form>

        @if (filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
            <div class="mt-5 flex items-center gap-3 text-[11px] uppercase tracking-wider text-slate-400">
                <span class="h-px flex-1 bg-slate-200 dark:bg-white/10"></span>atau<span class="h-px flex-1 bg-slate-200 dark:bg-white/10"></span>
            </div>
            <a href="{{ route('google.redirect') }}" class="btn-secondary w-full justify-center mt-4" data-testid="google-login">
                <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.5 12.2c0-.8-.1-1.5-.2-2.2H12v4.2h5.9c-.3 1.4-1 2.5-2.2 3.3v2.7h3.6c2.1-1.9 3.2-4.8 3.2-8z"/><path fill="#34A853" d="M12 23c3 0 5.5-1 7.3-2.7l-3.6-2.7c-1 .7-2.3 1.1-3.7 1.1-2.9 0-5.3-1.9-6.2-4.5H2.1v2.8C3.9 20.5 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.8 14.2c-.2-.7-.4-1.4-.4-2.2s.1-1.5.4-2.2V7H2.1C1.4 8.5 1 10.2 1 12s.4 3.5 1.1 5l3.7-2.8z"/><path fill="#EA4335" d="M12 5.4c1.6 0 3.1.6 4.2 1.7l3.2-3.2C17.5 2.1 15 1 12 1 7.7 1 3.9 3.5 2.1 7l3.7 2.8C6.7 7.3 9.1 5.4 12 5.4z"/></svg>
                Masuk dengan Google
            </a>
            <p class="mt-2 text-center text-[11px] text-slate-400">Hanya untuk akun yang sudah terdaftar. Email Google harus sama dengan email akun Anda.</p>
        @endif
    </div>
</x-guest-layout>
