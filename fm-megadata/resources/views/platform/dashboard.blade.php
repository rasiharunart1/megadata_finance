<x-platform-layout>
    <div class="space-y-6">
        <!-- KPI cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Total Tenant</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950">{{ number_format($stats['total_tenants'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">{{ $stats['active_tenants'] }} aktif &middot; {{ $stats['suspended_tenants'] }} suspended</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Total User</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950">{{ number_format($stats['total_users'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">di {{ $stats['total_tenants'] }} tenant</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Total Jurnal</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950">{{ number_format($stats['total_journals'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">semua tenant</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">MRR</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950">Rp {{ number_format($stats['mrr'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">{{ $stats['trial_tenants'] }} tenant trial</div>
            </div>
        </div>

        <!-- Tenant terbaru -->
        <div class="card p-4 sm:p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-[15px] font-semibold text-brand-950">Tenant Terbaru</h2>
                <a href="{{ route('platform.tenants.index') }}" class="btn-secondary !py-1.5 !px-3 text-[12px]">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">Tenant</th>
                            <th class="text-left">Paket</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">User</th>
                            <th class="text-right">Jurnal</th>
                            <th class="text-left">Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTenants as $t)
                        <tr>
                            <td>
                                <a href="{{ route('platform.tenants.show', $t) }}" class="font-medium text-brand-800 hover:underline">{{ $t->name }}</a>
                                <div class="text-[11px] text-[#8B99AC] font-mono">{{ $t->slug }}</div>
                            </td>
                            <td>{{ $t->plan?->name ?? '-' }}</td>
                            <td>
                                @if ($t->is_active)
                                    <span class="chip !text-[10px] text-emerald-700 bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">Aktif</span>
                                @else
                                    <span class="chip !text-[10px] text-rose-700 bg-rose-100/70 dark:text-rose-300 dark:bg-rose-900/30">Suspended</span>
                                @endif
                            </td>
                            <td class="text-right font-mono">{{ $t->users_count ?? 0 }}</td>
                            <td class="text-right font-mono">{{ $t->journals_count ?? 0 }}</td>
                            <td class="text-[12px] text-[#6B7A90]">{{ $t->created_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-[#8B99AC] py-6">Belum ada tenant.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-platform-layout>
