{{--
    Perusahaan yang belum disetujui super admin, ditolak, atau masa trial-nya habis: tampilan aplikasi terlihat samar di belakang,
    tertutup pop-up yang tidak bisa ditutup. Semua elemen lain dibuat `inert` (tidak bisa diklik / di-Tab);
    middleware EnsureTenantActive tetap menolak semua route fitur di sisi server.
--}}
@php $trialExpired = $tenant->isApproved() && $tenant->isTrialExpired(); @endphp
<x-app-layout :title="$tenant->isPendingApproval() ? 'Menunggu persetujuan' : ($trialExpired ? 'Masa coba gratis berakhir' : 'Pendaftaran ditolak')">
    {{-- Pratinjau samar (dekoratif, tanpa data). --}}
    <div class="pointer-events-none select-none space-y-5 opacity-60 blur-[2px]" aria-hidden="true">
        <div>
            <div class="h-7 w-40 rounded-lg bg-muted"></div>
            <div class="mt-2 h-4 w-72 rounded bg-muted/70"></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @for ($i = 0; $i < 4; $i++)
                <div class="card px-5 py-4">
                    <div class="h-3 w-24 rounded bg-muted"></div>
                    <div class="mt-3 h-7 w-36 rounded-lg bg-muted"></div>
                    <div class="mt-4 h-8 rounded bg-muted/60"></div>
                </div>
            @endfor
        </div>
        <div class="grid gap-4 lg:grid-cols-3">
            <div class="card h-72 lg:col-span-2"></div>
            <div class="card h-72"></div>
        </div>
    </div>

    <template x-data x-teleport="body">
        <div data-approval-modal
             x-data
             x-init="
                document.querySelectorAll('body > *').forEach((node) => { if (node !== $el && node.tagName !== 'SCRIPT') node.inert = true });
                document.documentElement.classList.add('overflow-hidden');
                $nextTick(() => $refs.primary?.focus());
             "
             class="fixed inset-0 z-[80] grid place-items-center overflow-y-auto bg-background/50 p-4 backdrop-blur-sm"
             role="dialog" aria-modal="true" aria-labelledby="approval-title" aria-describedby="approval-desc">
            <div class="card my-8 w-full max-w-lg space-y-5 p-6 shadow-2xl sm:p-7">
                @if ($tenant->isPendingApproval())
                    @include('auth.partials.register-steps', ['current' => 3])

                    <div class="text-center">
                        <span class="mx-auto mb-3 grid h-14 w-14 place-items-center rounded-2xl bg-warning/10 text-warning">
                            <x-icon name="shield-check" class="h-7 w-7" />
                        </span>
                        <h1 id="approval-title" class="text-xl font-semibold tracking-tight">Menunggu persetujuan administrator</h1>
                        <p id="approval-desc" class="mx-auto mt-1.5 max-w-sm text-sm text-muted-foreground">
                            Akun <strong class="text-foreground">{{ $tenant->name }}</strong> sudah terverifikasi, tetapi fitur aplikasi baru terbuka setelah
                            super admin menyetujui pendaftaran. Kami kirim email begitu disetujui ke
                            <strong class="block break-words text-foreground">{{ $user->email }}</strong>
                        </p>
                    </div>
                @elseif ($trialExpired)
                    <div class="text-center">
                        <span class="mx-auto mb-3 grid h-14 w-14 place-items-center rounded-2xl bg-warning/10 text-warning">
                            <x-icon name="circle-alert" class="h-7 w-7" />
                        </span>
                        <h1 id="approval-title" class="text-xl font-semibold tracking-tight">Masa coba gratis berakhir</h1>
                        <p id="approval-desc" class="mx-auto mt-1.5 max-w-sm text-sm text-muted-foreground">
                            Masa coba gratis <strong class="text-foreground">{{ $tenant->name }}</strong> berakhir pada
                            <strong class="text-foreground">{{ \App\Support\IndoDate::format($tenant->trial_ends_at) }}</strong>.
                            Data Anda tetap tersimpan. Selesaikan pembayaran paket <strong class="text-foreground">{{ $tenant->plan?->name }}</strong> ke administrator platform agar fitur aplikasi terbuka kembali.
                        </p>
                    </div>
                @else
                    <div class="text-center">
                        <span class="mx-auto mb-3 grid h-14 w-14 place-items-center rounded-2xl bg-destructive/10 text-destructive">
                            <x-icon name="circle-alert" class="h-7 w-7" />
                        </span>
                        <h1 id="approval-title" class="text-xl font-semibold tracking-tight">Pendaftaran belum dapat disetujui</h1>
                        <p id="approval-desc" class="mx-auto mt-1.5 max-w-sm text-sm text-muted-foreground">Administrator menolak pendaftaran <strong class="text-foreground">{{ $tenant->name }}</strong> dengan alasan:</p>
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
                        <button type="submit" class="btn-secondary w-full sm:w-auto" @if (! $tenant->isPendingApproval()) x-ref="primary" @endif><x-icon name="log-out" /> Keluar</button>
                    </form>
                    @if ($tenant->isPendingApproval())
                        <a href="{{ route('registration.status') }}" class="btn-primary" x-ref="primary">Periksa status lagi</a>
                    @endif
                </div>
            </div>
        </div>
    </template>
</x-app-layout>
