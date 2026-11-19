<x-app-layout>
    <div class="space-y-4">
        <div>
            <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Manajemen Data</h2>
            <p class="text-sm text-slate-500">Reset data perusahaan dengan backup otomatis, dan unduh arsip backup yang tersedia.</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            @foreach ($stats as $label => $count)
            <div class="card p-4">
                <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">{{ $label }}</div>
                <div class="mt-1 text-2xl font-bold font-mono text-slate-900">{{ number_format($count) }}</div>
            </div>
            @endforeach
        </div>

        <div class="card p-4 sm:p-5">
            <h3 class="text-base font-heading font-bold text-slate-900 mb-3">Backup Tersedia</h3>
            @if (count($backups) === 0)
            <p class="text-sm text-slate-400 py-8 text-center">Belum ada backup. Backup dibuat otomatis saat data perusahaan di-reset.</p>
            @else
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-fin w-full">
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
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="font-mono text-xs font-medium text-slate-900">{{ $backup['filename'] }}</td>
                            <td class="font-mono text-xs text-slate-600">{{ \Illuminate\Support\Carbon::createFromTimestamp($backup['modified'])->timezone(config('app.timezone'))->format('d M Y H:i:s') }}</td>
                            <td class="text-right font-mono text-xs text-slate-700">{{ number_format($backup['size'] / 1024, 1) }} KB</td>
                            <td class="text-right">
                                <a href="{{ route('data-management.backups.download', $backup['filename']) }}" class="btn-secondary !py-1 !px-2.5 text-xs">Unduh</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        <div class="card p-5 border-rose-200 bg-rose-50/30">
            <div class="flex items-start justify-between flex-wrap gap-4">
                <div>
                    <h3 class="text-base font-heading font-bold text-rose-600 mb-1">Zona Berbahaya: Reset Data</h3>
                    <p class="text-sm text-slate-600 max-w-2xl">Reset menghapus seluruh data perusahaan (jurnal, aset, rekonsiliasi, akun, dan user) lalu mengisi ulang data default awal. Backup JSON otomatis dibuat sebelum proses penghapusan.</p>
                </div>
                <button type="button" x-data @click="$dispatch('open-modal', 'reset-data')" class="btn-danger">Reset Data Perusahaan</button>
            </div>
        </div>
    </div>

    <x-form-modal name="reset-data" title="Reset Data Perusahaan" maxWidth="2xl">
        <form method="POST" action="{{ route('data-management.reset') }}" class="space-y-4" onsubmit="return confirm('PERINGATAN: Semua data tenant akan dihapus dan di-reset ke kondisi awal. Backup JSON otomatis dibuat lebih dulu. Anda akan logout. Lanjutkan?')">
            @csrf

            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 space-y-1.5">
                <p class="font-semibold text-rose-900 text-sm">Tindakan ini menghapus SEMUA data operasional perusahaan:</p>
                <ul class="list-disc pl-5 space-y-1 text-rose-700">
                    <li>Seluruh jurnal, aset, rekonsiliasi, dan penyesuaian</li>
                    <li>Semua user perusahaan (termasuk akun Anda saat ini)</li>
                    <li>Chart of Accounts, tarif pajak, template jurnal, dan periode</li>
                </ul>
                <p class="pt-1.5 text-rose-900 font-medium">Backup JSON dibuat <span class="underline">otomatis sebelum reset</span> dan dapat diunduh kapan saja.</p>
            </div>

            <div>
                <label for="reset-confirm-name" class="label">Ketik nama perusahaan untuk konfirmasi: <span class="font-mono font-bold text-slate-900">{{ $tenant->name }}</span></label>
                <input id="reset-confirm-name" name="confirm_name" type="text" placeholder="{{ $tenant->name }}" class="input @error('confirm_name') border-rose-500 @enderror" required autocomplete="off">
                @error('confirm_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-3">
                <p class="text-xs text-slate-600">Tentukan kredensial <span class="font-semibold text-slate-800">Super Admin Baru</span> untuk login pasca-reset:</p>

                <div>
                    <label for="reset-admin-name" class="label">Nama Super Admin Baru</label>
                    <input id="reset-admin-name" name="admin_name" type="text" value="{{ old('admin_name') }}" class="input @error('admin_name') border-rose-500 @enderror" required placeholder="Administrator Baru">
                    @error('admin_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="reset-admin-email" class="label">Email Super Admin</label>
                        <input id="reset-admin-email" name="admin_email" type="email" value="{{ old('admin_email') }}" class="input font-mono @error('admin_email') border-rose-500 @enderror" required autocomplete="off" placeholder="admin@megadata.net.id">
                        @error('admin_email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="reset-admin-password" class="label">Password Super Admin</label>
                        <input id="reset-admin-password" name="admin_password" type="password" class="input @error('admin_password') border-rose-500 @enderror" required autocomplete="new-password">
                        @error('admin_password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                <button type="button" x-data @click="$dispatch('close-modal', 'reset-data')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-danger">Reset Sekarang</button>
            </div>
        </form>
    </x-form-modal>
</x-app-layout>
