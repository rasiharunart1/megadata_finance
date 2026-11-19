<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground">Paket Langganan</h2>
                <p class="text-[13px] text-muted-foreground">Batas paket diterapkan otomatis saat user & jurnal dibuat.</p>
            </div>
            <a href="{{ route('platform.plans.create') }}" class="btn-primary !py-2 !px-4 text-[13px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Paket Baru
            </a>
        </div>

        <div class="card p-4 sm:p-5">
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">Nama</th>
                            <th class="text-right">Maks User</th>
                            <th class="text-right">Maks Jurnal/Bulan</th>
                            <th class="text-right">Harga/Bulan</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Perusahaan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plans as $plan)
                        <tr>
                            <td class="font-medium">{{ $plan->name }}</td>
                            <td class="text-right font-mono">{{ $plan->max_users ?? '∞' }}</td>
                            <td class="text-right font-mono">{{ $plan->max_journals_per_month ?? '∞' }}</td>
                            <td class="text-right font-mono">Rp {{ number_format($plan->price_monthly, 0, ',', '.') }}</td>
                            <td>
                                @if ($plan->is_active)
                                    <span class="chip !text-xs text-success bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">Aktif</span>
                                @else
                                    <span class="chip !text-xs text-muted-foreground">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-right font-mono">{{ $plan->tenants_count ?? 0 }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('platform.plans.edit', $plan) }}" class="btn-secondary !py-1 !px-2.5 text-[12px]">Edit</a>
                                    <form method="POST" action="{{ route('platform.plans.toggle', $plan) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary !py-1 !px-2.5 text-[12px]">{{ $plan->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted-foreground py-6">Belum ada paket.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-platform-layout>
