<x-guest-layout>
    <div class="card !p-6">
        <div class="mb-4 text-sm text-[#64748B]">
            Lupa password? Masukkan email Anda dan kami akan mengirimkan link reset password.
        </div>

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="input {{ $errors->has('email') ? 'border-[#BE123C]' : '' }}" placeholder="nama@megadata.id">
                @error('email') <p class="mt-1 text-sm text-[#BE123C]">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6">
                <button type="submit" class="btn-primary w-full justify-center">
                    Kirim Link Reset Password
                </button>
            </div>
        </form>
    </div>
</x-guest-layout>
