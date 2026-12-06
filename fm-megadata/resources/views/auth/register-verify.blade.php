<x-guest-layout title="Verifikasi email">
    <div class="card space-y-5 p-6">
        @include('auth.partials.register-steps', ['current' => 2])

        <div class="text-center">
            <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-primary/10 text-primary">
                <x-icon name="shield-check" class="h-6 w-6" />
            </span>
            <h1 class="text-xl font-semibold tracking-tight">Cek Gmail Anda</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Kami mengirim kode 6 angka ke<br><strong class="break-all text-foreground">{{ $email }}</strong>
            </p>
        </div>

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('register.verify.store') }}" class="space-y-4">
            @csrf
            @include('auth.partials.otp-input')
            <button type="submit" class="btn-primary w-full">Verifikasi &amp; daftar</button>
        </form>

        <div class="space-y-2 text-center text-sm text-muted-foreground">
            <p>Kode berlaku {{ $ttl }} menit. Tidak ada di kotak masuk? Periksa folder <strong>Spam</strong> atau <strong>Promosi</strong>.</p>
            <div class="flex items-center justify-center gap-3">
                @include('auth.partials.otp-resend', ['action' => route('register.resend'), 'resendIn' => $resendIn])
                <span aria-hidden="true">&middot;</span>
                <form method="POST" action="{{ route('register.restart') }}">
                    @csrf
                    <button type="submit" class="hover:text-foreground hover:underline underline-offset-4">Ganti email</button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
