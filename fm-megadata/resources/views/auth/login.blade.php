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

    </div>
</x-guest-layout>
