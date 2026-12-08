<x-guest-layout width="lg" title="Daftar perusahaan">
    <div class="card">
        <div class="space-y-4 p-6 pb-2 sm:p-8 sm:pb-2">
            @include('auth.partials.register-steps', ['current' => 1])
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Daftarkan perusahaan Anda</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Isi data di bawah. Kami kirim kode verifikasi ke Gmail Anda, lalu administrator meninjau pendaftaran sebelum perusahaan aktif.
                </p>
            </div>
        </div>

        @if ($plans->isEmpty())
            <div class="p-6 sm:p-8">
                <div class="alert-warning text-sm">Pendaftaran belum dibuka karena belum ada paket berlangganan yang aktif. Silakan hubungi administrator platform.</div>
            </div>
        @else
            <form method="POST" action="{{ route('register.store') }}" class="space-y-6 p-6 pt-4 sm:p-8 sm:pt-4" x-data="{ showPassword: false }">
                @csrf

                {{-- Perusahaan --}}
                <fieldset class="space-y-4">
                    <legend class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Perusahaan</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="company_name" class="label">Nama perusahaan</label>
                            <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" required maxlength="255" autofocus autocomplete="organization"
                                   class="input {{ $errors->has('company_name') ? 'input-error' : '' }}" placeholder="CV Maju Jaya">
                            @error('company_name') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="label">Nomor WhatsApp <span class="font-normal normal-case text-muted-foreground">(opsional)</span></label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" inputmode="tel" autocomplete="tel"
                                   class="input {{ $errors->has('phone') ? 'input-error' : '' }}" placeholder="0812 3456 7890">
                            @error('phone') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </fieldset>

                {{-- Paket --}}
                <fieldset>
                    <legend class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Pilih paket</legend>
                    <div @class(['grid gap-3', 'sm:grid-cols-2' => $plans->count() === 2, 'sm:grid-cols-3' => $plans->count() >= 3])>
                        @foreach ($plans as $plan)
                            <label class="group relative cursor-pointer">
                                <input type="radio" name="plan_id" value="{{ $plan->id }}" class="peer sr-only" required
                                       @checked((string) old('plan_id', $loop->first ? $plan->id : '') === (string) $plan->id)>
                                <span class="neo-raised-sm flex h-full flex-col rounded-2xl border-2 border-transparent p-4 transition-colors peer-checked:border-primary peer-checked:bg-primary/5 peer-focus-visible:ring-2 peer-focus-visible:ring-ring">
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="font-semibold text-foreground">{{ $plan->name }}</span>
                                        <x-icon name="circle-check" class="h-5 w-5 shrink-0 text-primary opacity-0 transition-opacity group-has-[:checked]:opacity-100" />
                                    </span>
                                    @if ($plan->isDefault())
                                        <span class="mt-1 text-lg font-bold text-foreground">Gratis<span class="text-xs font-medium text-muted-foreground"> {{ \App\Services\TenantRegistrationService::SELF_SIGNUP_TRIAL_DAYS }} hari</span></span>
                                    @else
                                        <span class="mt-1 text-lg font-bold tabular-nums text-foreground">{{ \App\Support\Money::format($plan->price_monthly) }}<span class="text-xs font-medium text-muted-foreground"> / bulan</span></span>
                                    @endif
                                    <span class="mt-2 space-y-0.5 text-xs text-muted-foreground">
                                        <span class="block">{{ $plan->max_users === null ? 'Pengguna tanpa batas' : $plan->max_users.' pengguna' }}</span>
                                        <span class="block">{{ $plan->max_journals_per_month === null ? 'Jurnal tanpa batas' : number_format($plan->max_journals_per_month, 0, ',', '.').' jurnal / bulan' }}</span>
                                    </span>
                                    @if ($plan->description)
                                        <span class="mt-2 block text-xs text-muted-foreground">{{ $plan->description }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('plan_id') <p class="form-error mt-2">{{ $message }}</p> @enderror
                    <label class="mt-4 flex cursor-pointer items-start gap-2.5 rounded-xl border border-border p-3 text-sm">
                        <input type="hidden" name="free_trial" value="0">
                        <input type="checkbox" name="free_trial" value="1" class="mt-0.5" @checked(old('free_trial', ! session()->hasOldInput()))>
                        <span>
                            <span class="font-semibold text-foreground">Coba gratis {{ \App\Services\TenantRegistrationService::SELF_SIGNUP_TRIAL_DAYS }} hari</span>
                            <span class="block text-xs text-muted-foreground">Pakai semua fitur paket pilihan Anda tanpa bayar selama {{ \App\Services\TenantRegistrationService::SELF_SIGNUP_TRIAL_DAYS }} hari sejak disetujui. Setelah itu fitur dikunci (data tetap aman) sampai pembayaran paket diterima.</span>
                        </span>
                    </label>
                    @error('free_trial') <p class="form-error mt-2">{{ $message }}</p> @enderror
                    <p class="mt-2 text-xs text-muted-foreground">Paket bisa disesuaikan administrator saat menyetujui pendaftaran.</p>
                </fieldset>

                {{-- Akun admin --}}
                <fieldset class="space-y-4">
                    <legend class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Akun admin perusahaan</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="admin_name" class="label">Nama lengkap</label>
                            <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name') }}" required maxlength="255" autocomplete="name"
                                   class="input {{ $errors->has('admin_name') ? 'input-error' : '' }}" placeholder="Nama Anda">
                            @error('admin_name') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="label">Alamat Gmail</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" inputmode="email"
                                   class="input {{ $errors->has('email') ? 'input-error' : '' }}" placeholder="nama@gmail.com" aria-describedby="email-hint">
                            @error('email')
                                <p class="form-error">{{ $message }}</p>
                            @else
                                <p id="email-hint" class="mt-1 text-xs text-muted-foreground">Hanya alamat @gmail.com. Kode verifikasi dikirim ke sini.</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password" class="label">Password</label>
                            <input id="password" name="password" :type="showPassword ? 'text' : 'password'" type="password" required minlength="8" autocomplete="new-password"
                                   class="input {{ $errors->has('password') ? 'input-error' : '' }}" aria-describedby="password-hint">
                            @error('password')
                                <p class="form-error">{{ $message }}</p>
                            @else
                                <p id="password-hint" class="mt-1 text-xs text-muted-foreground">Minimal 8 karakter, berisi huruf dan angka.</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="label">Ulangi password</label>
                            <input id="password_confirmation" name="password_confirmation" :type="showPassword ? 'text' : 'password'" type="password" required minlength="8" autocomplete="new-password"
                                   class="input">
                            <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                                <input type="checkbox" x-model="showPassword"> Tampilkan password
                            </label>
                        </div>
                    </div>
                </fieldset>

                <div class="space-y-4 border-t border-border pt-5">
                    <label class="flex cursor-pointer items-start gap-2.5 text-sm">
                        <input type="checkbox" name="terms" value="1" class="mt-0.5" @checked(old('terms')) required>
                        <span>Saya menyatakan data di atas benar dan saya berwenang mendaftarkan perusahaan ini.</span>
                    </label>
                    @error('terms') <p class="form-error">{{ $message }}</p> @enderror

                    <div class="flex flex-col-reverse items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-center text-sm text-muted-foreground sm:text-left">
                            Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-primary underline-offset-4 hover:underline">Masuk</a>
                        </p>
                        <button type="submit" class="btn-primary sm:px-6">Kirim kode verifikasi</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</x-guest-layout>
