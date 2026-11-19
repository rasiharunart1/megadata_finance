<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground">Backup Perusahaan: {{ $tenant->name }}</h2>
                <p class="text-[13px] text-muted-foreground">Backup dibuat otomatis setiap kali data perusahaan di-reset. Semua backup disimpan (tidak dihapus otomatis).</p>
            </div>
            <a href="{{ route('platform.tenants.show', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Kembali</a>
        </div>

        <div class="card p-4 sm:p-5">
            @if (count($backups) === 0)
            <p class="text-[13px] text-muted-foreground py-6 text-center">Belum ada backup. Backup dibuat otomatis saat perusahaan di-reset.</p>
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
                                <a href="{{ route('platform.tenants.backups.download', [$tenant, $backup['filename']]) }}" class="btn-secondary !py-1.5 !px-3 text-[12px]">Unduh</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</x-platform-layout>
