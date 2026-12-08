<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground">{{ $tenant->name }}</h2>
                <p class="text-[13px] text-muted-foreground font-mono">{{ $tenant->slug }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('platform.tenants.edit', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Edit</a>
                <a href="{{ route('platform.tenants.backups', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Backup</a>
                <button type="button" x-data @click="$dispatch('open-modal', 'reset-tenant')" class="btn-secondary !py-2 !px-4 text-[13px] text-destructive">Reset Data</button>
                <form method="POST" action="{{ route('platform.tenants.switch', $tenant) }}">
                    @csrf
                    <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Kelola Perusahaan Ini</button>
                </form>
            </div>
        </div>

        @if ($tenant->isPendingApproval())
        <section class="card space-y-4 border-warning/40 p-4 sm:p-5" aria-labelledby="approval-heading">
            <div class="flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-warning/10 text-warning"><x-icon name="history" class="h-5 w-5" /></span>
                <div>
                    <h3 id="approval-heading" class="text-[15px] font-semibold text-foreground">Pendaftaran menunggu persetujuan</h3>
                    <p class="text-[13px] text-muted-foreground">
                        Didaftarkan sendiri {{ \App\Support\IndoDate::format($tenant->created_at) }}. Email admin sudah terverifikasi lewat kode OTP.
                        Admin perusahaan belum bisa memakai fitur apa pun sampai Anda menyetujui.
                    </p>
                    <p class="mt-1 text-[13px] text-foreground">
                        @if ($tenant->trial_ends_at)
                            <span class="font-semibold">Minta coba gratis {{ \App\Services\TenantRegistrationService::SELF_SIGNUP_TRIAL_DAYS }} hari.</span> Masa coba mulai dihitung saat disetujui.
                        @else
                            <span class="font-semibold">Tanpa coba gratis:</span> langsung aktif penuh saat disetujui. Pastikan pembayaran sudah diterima.
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-col gap-3 border-t border-border pt-4 sm:flex-row sm:items-end sm:justify-between">
                <form method="POST" action="{{ route('platform.tenants.approve', $tenant) }}" class="flex flex-col gap-2 sm:flex-row sm:items-end"
                      onsubmit="return confirm('Setujui {{ e($tenant->name) }}? Admin perusahaan akan menerima email dan bisa langsung memakai aplikasi.')">
                    @csrf
                    <div>
                        <label for="approve-plan" class="form-label">Paket</label>
                        <select id="approve-plan" name="plan_id" class="form-input">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected($plan->id === $tenant->plan_id)>
                                    {{ $plan->name }} — {{ \App\Support\Money::format($plan->price_monthly) }}/bln{{ $plan->id === $tenant->plan_id ? ' (dipilih pendaftar)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-success !py-2 !px-4 text-[13px]"><x-icon name="circle-check" /> Setujui</button>
                </form>
                <button type="button" x-data @click="$dispatch('open-modal', 'reject-tenant')" class="btn-danger-soft !py-2 !px-4 text-[13px]">Tolak pendaftaran</button>
            </div>
        </section>
        @elseif ($tenant->isRejected())
        <div class="alert-danger text-[13px]">
            <p class="font-semibold">Pendaftaran ditolak {{ $tenant->rejected_at ? \App\Support\IndoDate::format($tenant->rejected_at) : '' }}</p>
            <p class="mt-1 whitespace-pre-line">{{ $tenant->rejection_reason }}</p>
        </div>
        @elseif ($tenant->self_registered && $tenant->approved_at)
        <p class="text-[12px] text-muted-foreground">
            Mendaftar sendiri · disetujui {{ \App\Support\IndoDate::format($tenant->approved_at) }}{{ $tenant->approver ? ' oleh '.$tenant->approver->name : '' }}
        </p>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="card p-4">
                <div class="text-xs text-muted-foreground font-semibold">Paket</div>
                <div class="mt-1 text-lg font-semibold text-foreground">{{ $tenant->plan?->name ?? '-' }}</div>
            </div>
            <div class="card p-4">
                <div class="text-xs text-muted-foreground font-semibold">Status</div>
                @if (! $tenant->isApproved())
                    <div class="mt-1 text-lg font-semibold {{ $tenant->isRejected() ? 'text-muted-foreground' : 'text-warning' }}">{{ $tenant->approvalLabel() }}</div>
                @else
                    <div class="mt-1 text-lg font-semibold {{ $tenant->is_active ? 'text-success' : 'text-destructive' }}">{{ $tenant->is_active ? 'Aktif' : 'Suspended' }}</div>
                @endif
            </div>
            <div class="card p-4">
                <div class="text-xs text-muted-foreground font-semibold">User</div>
                <div class="mt-1 text-lg font-semibold font-mono text-foreground">{{ $usage['users']['current'] }}<span class="text-[13px] text-muted-foreground"> / {{ $usage['users']['max'] ?? '∞' }}</span></div>
            </div>
            <div class="card p-4">
                <div class="text-xs text-muted-foreground font-semibold">Jurnal Bulan Ini</div>
                <div class="mt-1 text-lg font-semibold font-mono text-foreground">{{ $usage['journals']['current'] }}<span class="text-[13px] text-muted-foreground"> / {{ $usage['journals']['max'] ?? '∞' }}</span></div>
            </div>
        </div>

        @if ($tenant->trial_ends_at && ! $tenant->isPendingApproval())
        <div @class(['card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between', 'border-warning/40' => $tenant->isTrialExpired()])>
            <div class="text-[13px]">
                @if ($tenant->isTrialExpired())
                    <span class="font-semibold text-warning">Masa coba gratis berakhir {{ \App\Support\IndoDate::format($tenant->trial_ends_at) }}.</span>
                    Fitur perusahaan dikunci sampai pembayaran dikonfirmasi.
                @else
                    <span class="font-semibold">Masa coba gratis sampai:</span> {{ \App\Support\IndoDate::format($tenant->trial_ends_at) }}
                @endif
            </div>
            <form method="POST" action="{{ route('platform.tenants.confirm-payment', $tenant) }}"
                  onsubmit="return confirm('Tandai pembayaran {{ e($tenant->name) }} sudah diterima? Masa coba selesai dan fitur terbuka penuh.')">
                @csrf
                <button type="submit" class="btn-success !py-2 !px-4 text-[13px]"><x-icon name="circle-check" /> Tandai sudah bayar</button>
            </form>
        </div>
        @endif

        <div class="card p-4 sm:p-5">
            <h3 class="text-[15px] font-semibold text-foreground mb-3">User Perusahaan</h3>
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">Nama</th>
                            <th class="text-left">Email</th>
                            <th class="text-left">Role</th>
                            <th class="text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenant->users as $u)
                        <tr>
                            <td class="font-medium">{{ $u->name }}</td>
                            <td class="font-mono text-[12px]">{{ $u->email }}</td>
                            <td><span class="chip !text-xs">{{ $u->roleLabel() }}</span></td>
                            <td>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted-foreground py-6">Belum ada user.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($tenant->isPendingApproval())
    <x-form-modal name="reject-tenant" title="Tolak Pendaftaran" maxWidth="lg" :show="$errors->has('reason')">
        <form method="POST" action="{{ route('platform.tenants.reject', $tenant) }}" class="space-y-4">
            @csrf
            <p class="text-[13px] text-muted-foreground">
                Alasan penolakan dikirim ke email admin <strong class="text-foreground">{{ $tenant->name }}</strong> dan tampil di halaman status pendaftaran mereka.
            </p>
            <div>
                <label for="reject-reason" class="form-label">Alasan penolakan</label>
                <textarea id="reject-reason" name="reason" rows="4" required minlength="5" maxlength="1000"
                          class="form-input @error('reason') input-error @enderror"
                          placeholder="Contoh: Data perusahaan tidak dapat kami verifikasi. Silakan hubungi kami lewat WhatsApp.">{{ old('reason') }}</textarea>
                @error('reason')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" x-data @click="$dispatch('close-modal', 'reject-tenant')" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</button>
                <button type="submit" class="btn-danger !py-2 !px-4 text-[13px]">Tolak &amp; kirim email</button>
            </div>
        </form>
    </x-form-modal>
    @endif

    <x-form-modal name="reset-tenant" title="Reset Data Perusahaan" maxWidth="2xl">
        <form method="POST" action="{{ route('platform.tenants.reset', $tenant) }}" class="space-y-4" onsubmit="return confirm('PERINGATAN: Semua data tenant akan dihapus dan di-reset ke kondisi awal. Backup JSON otomatis dibuat lebih dulu. Lanjutkan?')">
            @csrf

            <div class="rounded-md bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 p-3.5 text-[13px] text-destructive dark:text-rose-300 space-y-1.5">
                <p class="font-semibold">Tindakan ini menghapus SEMUA data perusahaan:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    <li>Seluruh jurnal, aset, dan penyesuaian</li>
                    <li>Semua user perusahaan (termasuk super admin saat ini)</li>
                    <li>Chart of Accounts, tarif pajak, template jurnal, dan periode</li>
                </ul>
                <p class="pt-1">Backup JSON dibuat <span class="font-semibold">otomatis sebelum reset</span> dan bisa diunduh kapan saja. Data di-reset tidak bisa dikembalikan kecuali dari backup.</p>
            </div>

            <div>
                <label for="reset-confirm-name" class="form-label">Ketik nama perusahaan untuk konfirmasi</label>
                <input id="reset-confirm-name" name="confirm_name" type="text" placeholder="{{ $tenant->name }}" class="form-input @error('confirm_name') input-error @enderror" required autocomplete="off">
                @error('confirm_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="soft-divider"></div>

            <p class="text-[13px] text-muted-foreground">Karena semua user perusahaan ikut terhapus, tentukan kredensial <span class="font-semibold">super admin baru</span> untuk login setelah reset:</p>

            <div>
                <label for="reset-admin-name" class="form-label">Nama Admin Perusahaan Baru</label>
                <input id="reset-admin-name" name="admin_name" type="text" value="{{ old('admin_name') }}" class="form-input @error('admin_name') input-error @enderror" required>
                @error('admin_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="reset-admin-email" class="form-label">Email Admin Perusahaan Baru</label>
                <input id="reset-admin-email" name="admin_email" type="email" value="{{ old('admin_email') }}" class="form-input @error('admin_email') input-error @enderror" required autocomplete="off">
                @error('admin_email')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="reset-admin-password" class="form-label">Password Admin Perusahaan Baru</label>
                <input id="reset-admin-password" name="admin_password" type="password" class="form-input @error('admin_password') input-error @enderror" required autocomplete="new-password">
                @error('admin_password')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" x-data @click="$dispatch('close-modal', 'reset-tenant')" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</button>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px] !bg-rose-600 hover:!bg-rose-700">Reset Sekarang</button>
            </div>
        </form>
    </x-form-modal>
</x-platform-layout>
