<x-app-layout :title="'Keamanan Akun'">
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Autentikasi Dua Faktor (2FA)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Lapisan keamanan kedua saat login memakai kode dari aplikasi autentikator (Google Authenticator, Microsoft Authenticator, Authy, 1Password, dan sejenisnya).</p>
        </div>

        @if ($required && ! $enabled)
            <div class="card p-4 border-l-4 border-amber-500 text-sm text-amber-800">
                Role <strong>{{ $user->roleLabel() }}</strong> wajib memakai 2FA. Selesaikan pengaturan di bawah untuk melanjutkan memakai aplikasi.
            </div>
        @endif

        @if ($recoveryCodes)
            <div class="card p-5 sm:p-6 border-l-4 border-emerald-500 space-y-3" data-testid="recovery-codes">
                <h2 class="text-base font-heading font-semibold text-slate-900">Kode pemulihan</h2>
                <p class="text-sm text-slate-600">Simpan kode ini di tempat aman (mis. password manager). Kode ini <strong>hanya tampil sekali</strong> dan dipakai bila ponsel Anda hilang. Setiap kode berlaku satu kali.</p>
                <div class="grid grid-cols-2 gap-2 font-mono text-sm">
                    @foreach ($recoveryCodes as $code)
                        <div class="rounded-lg border px-3 py-1.5 bg-surface-light" style="border-color: var(--input-border);">{{ $code }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($enabled)
            <div class="card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-heading font-semibold text-slate-900">Status</h2>
                        <p class="text-sm text-slate-500">Aktif sejak {{ $user->two_factor_confirmed_at?->format('d/m/Y H:i') }}. Sisa kode pemulihan: <strong>{{ count($user->two_factor_recovery_codes ?? []) }}</strong>.</p>
                    </div>
                    <span class="badge-approved">Aktif</span>
                </div>

                <form method="POST" action="{{ route('two-factor.recovery') }}" class="flex flex-wrap items-end gap-2 border-t pt-4" style="border-color: var(--divider);">
                    @csrf
                    <div class="grow max-w-xs">
                        <label for="password_regen" class="label">Password (untuk membuat kode pemulihan baru)</label>
                        <input id="password_regen" type="password" name="password" class="input" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn-secondary">Buat ulang kode pemulihan</button>
                </form>

                @unless ($required)
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="flex flex-wrap items-end gap-2 border-t pt-4" style="border-color: var(--divider);" onsubmit="return confirm('Nonaktifkan 2FA?')">
                        @csrf
                        @method('DELETE')
                        <div class="grow max-w-xs">
                            <label for="password_off" class="label">Password (untuk menonaktifkan)</label>
                            <input id="password_off" type="password" name="password" class="input" autocomplete="current-password" required>
                        </div>
                        <button type="submit" class="btn-danger">Nonaktifkan 2FA</button>
                    </form>
                @endunless
                @error('password') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        @elseif ($pendingSecret)
            <div class="card p-5 sm:p-6 space-y-4">
                <h2 class="text-base font-heading font-semibold text-slate-900">1. Pindai kode QR</h2>
                <p class="text-sm text-slate-600">Buka aplikasi autentikator, pilih tambah akun, lalu pindai kode berikut.</p>

                <div class="flex flex-wrap items-center gap-5">
                    <div id="qr" class="bg-white p-3 rounded-xl border" style="border-color: var(--input-border);" data-uri="{{ $otpAuthUri }}"></div>
                    <div class="space-y-1 min-w-0">
                        <div class="text-xs text-slate-500">Atau masukkan kunci ini secara manual:</div>
                        <div class="font-mono text-sm break-all select-all" data-testid="setup-key">{{ $pendingSecret }}</div>
                        <div class="text-xs text-slate-400">Jenis: berbasis waktu · 6 digit · 30 detik</div>
                    </div>
                </div>

                <h2 class="text-base font-heading font-semibold text-slate-900 pt-2">2. Masukkan kode untuk konfirmasi</h2>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <div>
                        <label for="code" class="label">Kode 6 digit</label>
                        <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus
                               class="input font-mono tracking-[0.3em] text-center w-40 {{ $errors->has('code') ? '!border-rose-500' : '' }}" placeholder="000000">
                    </div>
                    <button type="submit" class="btn-primary">Aktifkan</button>
                </form>
                @error('code') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <script src="{{ asset('js/vendor/qrcode.js') }}"></script>
            <script>
                (function () {
                    var el = document.getElementById('qr');
                    if (!el || typeof qrcode === 'undefined') { return; }
                    var qr = qrcode(0, 'M');
                    qr.addData(el.getAttribute('data-uri'));
                    qr.make();
                    el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
                    var svg = el.querySelector('svg');
                    if (svg) { svg.style.width = '168px'; svg.style.height = '168px'; }
                })();
            </script>
        @else
            <div class="card p-5 sm:p-6 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-heading font-semibold text-slate-900">Belum aktif</h2>
                        <p class="text-sm text-slate-500">Akun Anda hanya dilindungi password. Aktifkan 2FA agar akun tetap aman walau password bocor.</p>
                    </div>
                    <span class="badge-rejected">Nonaktif</span>
                </div>
                <form method="POST" action="{{ route('two-factor.start') }}">
                    @csrf
                    <button type="submit" class="btn-primary">Mulai pengaturan</button>
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
