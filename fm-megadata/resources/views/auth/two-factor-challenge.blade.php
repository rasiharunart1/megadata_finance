<x-guest-layout>
    <div class="card !p-6" x-data="{ recovery: false }">
        <h1 class="text-xl font-semibold tracking-tight">Verifikasi dua langkah</h1>
        <p class="mt-1 text-sm text-muted-foreground" x-show="!recovery">Masukkan 6 digit kode dari aplikasi autentikator Anda.</p>
        <p class="mt-1 text-sm text-muted-foreground" x-show="recovery" x-cloak>Masukkan salah satu kode pemulihan. Setiap kode hanya bisa dipakai sekali.</p>

        <form method="POST" action="{{ route('two-factor.challenge') }}" class="mt-5 space-y-4">
            @csrf

            <div x-show="!recovery">
                <label for="code" class="label">Kode autentikator</label>
                <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" autofocus
                       class="input font-mono tracking-[0.4em] text-center text-lg {{ $errors->has('code') ? 'border-destructive' : '' }}" placeholder="000000">
            </div>

            <div x-show="recovery" x-cloak>
                <label for="recovery_code" class="label">Kode pemulihan</label>
                <input id="recovery_code" type="text" name="recovery_code" autocomplete="off" maxlength="30"
                       class="input font-mono text-center {{ $errors->has('code') ? 'border-destructive' : '' }}" placeholder="xxxxx-xxxxx" :disabled="!recovery">
            </div>

            @error('code') <p class="text-sm text-destructive">{{ $message }}</p> @enderror

            <button type="submit" class="btn-primary w-full">Verifikasi</button>
        </form>

        <div class="mt-4 flex items-center justify-between text-sm">
            <button type="button" class="text-primary underline-offset-4 hover:underline font-medium" @click="recovery = !recovery"
                    x-text="recovery ? 'Gunakan kode autentikator' : 'Gunakan kode pemulihan'"></button>
            <a href="{{ route('login') }}" class="text-muted-foreground hover:text-foreground">Kembali ke login</a>
        </div>
    </div>
</x-guest-layout>
