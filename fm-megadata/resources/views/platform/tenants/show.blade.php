<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-brand-950">{{ $tenant->name }}</h2>
                <p class="text-[13px] text-[#6B7A90] font-mono">{{ $tenant->slug }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('platform.tenants.edit', $tenant) }}" class="btn-secondary !py-2 !px-4 text-[13px]">Edit</a>
                <form method="POST" action="{{ route('platform.tenants.switch', $tenant) }}">
                    @csrf
                    <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">Kelola Tenant Ini</button>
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
            <h3 class="text-[15px] font-semibold text-brand-950 mb-3">User Tenant</h3>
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
</x-platform-layout>
