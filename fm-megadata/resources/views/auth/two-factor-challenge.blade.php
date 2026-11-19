<x-guest-layout>
    <div class="card !p-6" x-data="{ recovery: false }">
        <h1 class="text-base font-heading font-semibold text-slate-900">Verifikasi dua langkah</h1>
        <p class="mt-1 text-sm text-slate-500" x-show="!recovery">Masukkan 6 digit kode dari aplikasi autentikator Anda.</p>
        <p class="mt-1 text-sm text-slate-500" x-show="recovery" x-cloak>Masukkan salah satu kode pemulihan. Setiap kode hanya bisa dipakai sekali.</p>

        <form method="POST" action="{{ route('two-factor.challenge') }}" class="mt-5 space-y-4">
            @csrf

            <div x-show="!recovery">
                <label for="code" class="label">Kode autentikator</label>
                <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" autofocus
                       class="input font-mono tracking-[0.4em] text-center text-lg {{ $errors->has('code') ? 'border-[#BE123C]' : '' }}" placeholder="000000">
            </div>

            <div x-show="recovery" x-cloak>
                <label for="recovery_code" class="label">Kode pemulihan</label>
                <input id="recovery_code" type="text" name="recovery_code" autocomplete="off" maxlength="30"
                       class="input font-mono text-center {{ $errors->has('code') ? 'border-[#BE123C]' : '' }}" placeholder="xxxxx-xxxxx" :disabled="!recovery">
            </div>

            @error('code') <p class="text-sm text-[#BE123C]">{{ $message }}</p> @enderror

            <button type="submit" class="btn-primary w-full justify-center">Verifikasi</button>
        </form>

        <div class="mt-4 flex items-center justify-between text-sm">
            <button type="button" class="text-brand-600 hover:text-brand-700 font-medium" @click="recovery = !recovery"
                    x-text="recovery ? 'Gunakan kode autentikator' : 'Gunakan kode pemulihan'"></button>
            <a href="{{ route('login') }}" class="text-slate-500 hover:text-slate-700">Kembali ke login</a>
        </div>
    </div>
</x-guest-layout>
