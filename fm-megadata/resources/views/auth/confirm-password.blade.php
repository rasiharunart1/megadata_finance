<x-guest-layout>
    <div class="card !p-6">
        <div class="mb-4 text-sm text-[#64748B]">
            Ini adalah area aman. Konfirmasi password Anda sebelum melanjutkan.
        </div>

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <div>
                <label for="password" class="label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="input {{ $errors->has('password') ? 'border-[#BE123C]' : '' }}">
                @error('password') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6">
                <button type="submit" class="btn-primary w-full justify-center">
                    Konfirmasi
                </button>
            </div>
        </form>
    </div>
</x-guest-layout>
