<x-app-layout>
    <div class="space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-brand-950">Manajemen Data</h2>
            <p class="text-[13px] text-[#6B7A90]">Reset data tenant dengan backup otomatis, dan unduh backup yang tersedia.</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            @foreach ($stats as $label => $count)
            <div class="card p-4">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">{{ $label }}</div>
                <div class="mt-1 text-lg font-semibold font-mono text-brand-950">{{ number_format($count) }}</div>
            </div>
            @endforeach
        </div>

        <div class="card p-4 sm:p-5">
            <h3 class="text-[15px] font-semibold text-brand-950 mb-3">Backup Tersedia</h3>
            @if (count($backups) === 0)
            <p class="text-[13px] text-[#8B99AC] py-6 text-center">Belum ada backup. Backup dibuat otomatis saat data tenant di-reset.</p>
            @else
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">File</th>
                            <th class="text-left">Waktu Dibuat</th>
                            <th class="text-right">Ukuran</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($backups as $backup)
                        <tr>
                            <td class="font-mono text-[12px]">{{ $backup['filename'] }}</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($backup['modified'])->timezone(config('app.timezone'))->format('d M Y H:i:s') }}</td>
                            <td class="text-right font-mono text-[12px]">{{ number_format($backup['size'] / 1024, 1) }} KB</td>
                            <td class="text-right">
                                <a href="{{ route('data-management.backups.download', $backup['filename']) }}" class="btn-secondary !py-1.5 !px-3 text-[12px]">Unduh</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        <div class="card p-5">
            <h3 class="text-[15px] font-semibold text-rose-600 mb-2">Zona Berbahaya: Reset Data</h3>
            <p class="text-[13px] text-[#6B7A90] mb-3">Reset menghapus SEMUA data tenant (jurnal, aset, akun, user) lalu mengisi ulang data default. Backup JSON otomatis dibuat sebelum reset dan bisa diunduh di atas. Anda akan logout otomatis dan login kembali dengan super admin baru.</p>
            <button type="button" x-data @click="$dispatch('open-modal', 'reset-data')" class="btn-secondary !py-2 !px-4 text-[13px] text-rose-600">Reset Data Tenant</button>
        </div>
    </div>

    <x-form-modal name="reset-data" title="Reset Data Tenant" maxWidth="2xl">
        <form method="POST" action="{{ route('data-management.reset') }}" class="space-y-4" onsubmit="return confirm('PERINGATAN: Semua data tenant akan dihapus dan di-reset ke kondisi awal. Backup JSON otomatis dibuat lebih dulu. Anda akan logout. Lanjutkan?')">
            @csrf

            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 p-3.5 text-[13px] text-rose-700 dark:text-rose-300 space-y-1.5">
                <p class="font-semibold">Tindakan ini menghapus SEMUA data tenant:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    <li>Seluruh jurnal, aset, vendor, rekonsiliasi, dan penyesuaian</li>
                    <li>Semua user tenant (termasuk akun Anda saat ini)</li>
                    <li>Chart of Accounts, tarif pajak, template jurnal, dan periode</li>
                </ul>
                <p class="pt-1">Backup JSON dibuat <span class="font-semibold">otomatis sebelum reset</span> dan bisa diunduh kapan saja. Data di-reset tidak bisa dikembalikan kecuali dari backup.</p>
            </div>

            <div>
                <label for="reset-confirm-name" class="form-label">Ketik nama tenant untuk konfirmasi</label>
                <input id="reset-confirm-name" name="confirm_name" type="text" placeholder="{{ $tenant->name }}" class="form-input @error('confirm_name') input-error @enderror" required autocomplete="off">
                @error('confirm_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="soft-divider"></div>

            <p class="text-[13px] text-[#6B7A90]">Karena semua user tenant ikut terhapus, tentukan kredensial <span class="font-semibold">super admin baru</span> untuk login setelah reset:</p>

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
                <button type="button" x-data @click="$dispatch('close-modal', 'reset-data')" class="btn-secondary !py-2 !px-4 text-[13px]">Batal</button>
                <button type="submit" class="btn-primary !py-2 !px-4 text-[13px] !bg-rose-600 hover:!bg-rose-700">Reset Sekarang</button>
            </div>
        </form>
    </x-form-modal>
</x-app-layout>
