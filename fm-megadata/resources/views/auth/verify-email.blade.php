<x-guest-layout>
    <div class="card !p-6">
        <div class="mb-4 text-sm text-muted-foreground">
            Terima kasih telah mendaftar! Sebelum mulai, mohon verifikasi email Anda dengan mengklik link yang baru saja kami kirim ke alamat email Anda. Jika tidak menerima email tersebut, kami dengan senang hati mengirimkannya kembali.
        </div>

        @if (session('status') == 'verification-link-sent')
            <div class="mb-4 p-3 rounded-md bg-[#D1FAE5] text-success text-sm font-medium">
                Link verifikasi baru telah dikirim ke email Anda.
            </div>
        @endif

        <div class="mt-6 flex items-center justify-between">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf

                <button type="submit" class="btn-primary">
                    Kirim Ulang Email Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="btn-secondary">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
