<x-guest-layout title="Lupa password">
    <div class="card p-6">
        <h1 class="text-xl font-semibold tracking-tight">Lupa password</h1>
        <p class="mt-1 text-sm text-muted-foreground">Masukkan email akun Anda. Kami kirim kode untuk membuat password baru.</p>

        <form method="POST" action="{{ route('password.otp.store') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email akun</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
                       class="input {{ $errors->has('email') ? 'input-error' : '' }}" placeholder="nama@gmail.com">
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn-primary w-full">Kirim kode</button>
        </form>

        <div class="mt-5 space-y-2 border-t border-border pt-4 text-center text-sm">
            <p class="text-muted-foreground">
                Tidak bisa membuka email?
                <a href="{{ route('password.request') }}" class="font-medium text-primary underline-offset-4 hover:underline">Minta reset ke administrator</a>
            </p>
            <p><a href="{{ route('login') }}" class="text-muted-foreground hover:text-foreground">Kembali ke login</a></p>
        </div>
    </div>
</x-guest-layout>
