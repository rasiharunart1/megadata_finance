<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-brand-950">{{ $tenant->name }}</h2>
                <p class="text-[13px] text-[#6B7A90] font-mono">{{ $tenant->slug }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('platform.tenants.edit', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Edit</a>
                <a href="{{ route('platform.tenants.backups', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Backup</a>
                <button type="button" x-data @click="$dispatch('open-modal', 'reset-tenant')" class="btn-secondary !py-2 !px-4 text-[13px] text-rose-600">Reset Data</button>
                <form method="POST" action="{{ route('platform.tenants.switch', $tenant) }}">
                    @csrf
                    <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Kelola Perusahaan Ini</button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="card p-4">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Paket</div>
                <div class="mt-1 text-lg font-semibold text-brand-950">{{ $tenant->plan?->name ?? '-' }}</div>
            </div>
            <div class="card p-4">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Status</div>
                <div class="mt-1 text-lg font-semibold {{ $tenant->is_active ? 'text-emerald-600' : 'text-rose-600' }}">{{ $tenant->is_active ? 'Aktif' : 'Suspended' }}</div>
            </div>
            <div class="card p-4">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">User</div>
                <div class="mt-1 text-lg font-semibold font-mono text-brand-950">{{ $usage['users']['current'] }}<span class="text-[13px] text-[#8B99AC]"> / {{ $usage['users']['max'] ?? '∞' }}</span></div>
            </div>
            <div class="card p-4">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Jurnal Bulan Ini</div>
                <div class="mt-1 text-lg font-semibold font-mono text-brand-950">{{ $usage['journals']['current'] }}<span class="text-[13px] text-[#8B99AC]"> / {{ $usage['journals']['max'] ?? '∞' }}</span></div>
            </div>
        </div>

        @if ($tenant->trial_ends_at)
        <div class="card p-4">
            <div class="text-[13px]"><span class="font-semibold">Masa trial berakhir:</span> {{ $tenant->trial_ends_at->format('d F Y') }}</div>
        </div>
        @endif

        <div class="card p-4 sm:p-5">
            <h3 class="text-[15px] font-semibold text-brand-950 mb-3">User Perusahaan</h3>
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
                            <td><span class="chip !text-[10px]">{{ $u->roleLabel() }}</span></td>
                            <td>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-[#8B99AC] py-6">Belum ada user.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <x-form-modal name="reset-tenant" title="Reset Data Perusahaan" maxWidth="2xl">
        <form method="POST" action="{{ route('platform.tenants.reset', $tenant) }}" class="space-y-4" onsubmit="return confirm('PERINGATAN: Semua data tenant akan dihapus dan di-reset ke kondisi awal. Backup JSON otomatis dibuat lebih dulu. Lanjutkan?')">
            @csrf

            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 p-3.5 text-[13px] text-rose-700 dark:text-rose-300 space-y-1.5">
                <p class="font-semibold">Tindakan ini menghapus SEMUA data perusahaan:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    <li>Seluruh jurnal, aset, rekonsiliasi, dan penyesuaian</li>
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

            <p class="text-[13px] text-[#6B7A90]">Karena semua user perusahaan ikut terhapus, tentukan kredensial <span class="font-semibold">super admin baru</span> untuk login setelah reset:</p>

            <div>
                <label for="reset-admin-name" class="form-label">Nama Super Admin Baru</label>
                <input id="reset-admin-name" name="admin_name" type="text" value="{{ old('admin_name') }}" class="form-input @error('admin_name') input-error @enderror" required>
                @error('admin_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="reset-admin-email" class="form-label">Email Super Admin Baru</label>
                <input id="reset-admin-email" name="admin_email" type="email" value="{{ old('admin_email') }}" class="form-input @error('admin_email') input-error @enderror" required autocomplete="off">
                @error('admin_email')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="reset-admin-password" class="form-label">Password Super Admin Baru</label>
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
