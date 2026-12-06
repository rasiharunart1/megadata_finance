<x-guest-layout width="lg" title="Status pendaftaran">
    <div class="card space-y-6 p-6 sm:p-8">
        @if ($tenant->isPendingApproval())
            @include('auth.partials.register-steps', ['current' => 3])

            <div class="text-center">
                <span class="mx-auto mb-3 grid h-14 w-14 place-items-center rounded-2xl bg-warning/10 text-warning">
                    <x-icon name="history" class="h-7 w-7" />
                </span>
                <h1 class="text-xl font-semibold tracking-tight">Pendaftaran sedang ditinjau</h1>
                <p class="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                    Email Anda sudah terverifikasi. Administrator platform sedang meninjau pendaftaran <strong class="text-foreground">{{ $tenant->name }}</strong>.
                    Anda akan menerima email di <strong class="text-foreground">{{ $user->email }}</strong> begitu perusahaan disetujui.
                </p>
            </div>
        @else
            <div class="text-center">
                <span class="mx-auto mb-3 grid h-14 w-14 place-items-center rounded-2xl bg-destructive/10 text-destructive">
                    <x-icon name="circle-alert" class="h-7 w-7" />
                </span>
                <h1 class="text-xl font-semibold tracking-tight">Pendaftaran belum dapat disetujui</h1>
                <p class="mx-auto mt-1 max-w-md text-sm text-muted-foreground">Pendaftaran <strong class="text-foreground">{{ $tenant->name }}</strong> ditolak administrator dengan alasan:</p>
            </div>
            <div class="alert-danger whitespace-pre-line text-sm">{{ $tenant->rejection_reason }}</div>
        @endif

        <dl class="neo-inset grid gap-x-6 gap-y-3 rounded-2xl p-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-muted-foreground">Perusahaan</dt><dd class="font-medium text-foreground">{{ $tenant->name }}</dd></div>
            <div><dt class="text-xs text-muted-foreground">Paket dipilih</dt><dd class="font-medium text-foreground">{{ $tenant->plan?->name ?? '-' }}</dd></div>
            <div><dt class="text-xs text-muted-foreground">Admin</dt><dd class="font-medium text-foreground">{{ $user->name }}</dd></div>
            <div><dt class="text-xs text-muted-foreground">Didaftarkan</dt><dd class="font-medium text-foreground">{{ \App\Support\IndoDate::format($tenant->created_at) }}</dd></div>
        </dl>

        <div class="flex flex-col-reverse items-stretch gap-3 border-t border-border pt-5 sm:flex-row sm:items-center sm:justify-between">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondary w-full sm:w-auto"><x-icon name="log-out" /> Keluar</button>
            </form>
            @if ($tenant->isPendingApproval())
                <a href="{{ route('registration.status') }}" class="btn-primary">Periksa lagi</a>
            @endif
        </div>
    </div>
</x-guest-layout>
