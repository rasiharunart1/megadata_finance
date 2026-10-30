<x-guest-layout>
    <div class="card !p-6">
        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required autofocus
                       class="input {{ $errors->has('email') ? 'border-[#BE123C]' : '' }}">
                @error('email') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div class="mt-4">
                <label for="password" class="label">Password Baru</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                       class="input {{ $errors->has('password') ? 'border-[#BE123C]' : '' }}">
                @error('password') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div class="mt-4">
                <label for="password_confirmation" class="label">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                       class="input {{ $errors->has('password_confirmation') ? 'border-[#BE123C]' : '' }}">
                @error('password_confirmation') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6">
                <button type="submit" class="btn-primary w-full justify-center">
                    Reset Password
                </button>
            </div>
        </form>
    </div>
</x-guest-layout>
