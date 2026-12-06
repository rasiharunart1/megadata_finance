<x-guest-layout title="Buat password baru">
    <div class="card space-y-5 p-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Buat password baru</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Masukkan kode yang dikirim ke <strong class="break-all text-foreground">{{ $email }}</strong>, lalu buat password baru.
            </p>
        </div>

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.otp.update') }}" class="space-y-4" x-data="{ showPassword: false }">
            @csrf
            @include('auth.partials.otp-input', ['autoSubmit' => false])

            <div>
                <label for="password" class="label">Password baru</label>
                <input id="password" name="password" :type="showPassword ? 'text' : 'password'" type="password" required minlength="8" autocomplete="new-password"
                       class="input {{ $errors->has('password') ? 'input-error' : '' }}" aria-describedby="password-hint">
                @error('password')
                    <p class="form-error">{{ $message }}</p>
                @else
                    <p id="password-hint" class="mt-1 text-xs text-muted-foreground">Minimal 8 karakter, berisi huruf dan angka.</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" :type="showPassword ? 'text' : 'password'" type="password" required minlength="8" autocomplete="new-password" class="input">
                <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                    <input type="checkbox" x-model="showPassword"> Tampilkan password
                </label>
            </div>

            <button type="submit" class="btn-primary w-full">Simpan password baru</button>
        </form>

        <div class="space-y-2 text-center text-sm text-muted-foreground">
            <p>Kode berlaku {{ $ttl }} menit. Periksa juga folder Spam.</p>
            <div class="flex items-center justify-center gap-3">
                @include('auth.partials.otp-resend', ['action' => route('password.otp.resend'), 'resendIn' => $resendIn])
                <span aria-hidden="true">&middot;</span>
                <a href="{{ route('password.otp') }}" class="hover:text-foreground hover:underline underline-offset-4">Ganti email</a>
            </div>
        </div>
    </div>
</x-guest-layout>
