<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground">Paket Langganan</h2>
                <p class="text-[13px] text-muted-foreground">Batas paket diterapkan otomatis saat user & jurnal dibuat. Harga hanya informasi (belum ada penagihan otomatis).</p>
            </div>
            <a href="{{ route('platform.plans.create') }}" class="btn-primary !py-2 !px-4 text-[13px]">
                <x-icon name="plus" />
                Paket Baru
            </a>
        </div>

        <div class="card p-4 sm:p-5">
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread table-stack w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">Paket</th>
                            <th class="text-right">Maks. user</th>
                            <th class="text-right">Maks. jurnal/bulan</th>
                            <th class="text-right">Harga/bulan</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Perusahaan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plans as $plan)
                        @php
                            $isPaid = bccomp((string) $plan->price_monthly, '0', 2) === 1;
                        @endphp
                        <tr>
                            <td class="stack-title">
                                <div class="font-medium text-foreground">{{ $plan->name }} <span class="ml-1 font-mono text-[11px] font-normal text-muted-foreground">{{ $plan->slug }}</span></div>
                                @if ($plan->description)
                                    <div class="mt-0.5 max-w-xs text-xs text-muted-foreground">{{ $plan->description }}</div>
                                @endif
                            </td>
                            <td class="text-right font-mono" data-label="Maks. user">{{ $plan->max_users ?? '∞' }}</td>
                            <td class="text-right font-mono" data-label="Maks. jurnal/bulan">{{ $plan->max_journals_per_month ?? '∞' }}</td>
                            <td class="text-right font-mono" data-label="Harga/bulan">{{ $isPaid ? \App\Support\Money::format($plan->price_monthly) : 'Gratis' }}</td>
                            <td data-label="Status">
                                <div class="flex flex-wrap gap-1">
                                    @if ($plan->isDefault())
                                        <span class="chip !text-xs text-muted-foreground" title="Dipakai otomatis untuk perusahaan yang dibuat manual">Bawaan</span>
                                    @endif
                                    @if ($plan->is_active)
                                        <span class="chip !text-xs text-success bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">Aktif</span>
                                        @if ($isPaid)
                                            <span class="chip !text-xs text-primary bg-primary/10" title="Bisa dipilih di halaman pendaftaran mandiri">Di pendaftaran</span>
                                        @endif
                                    @else
                                        <span class="chip !text-xs text-muted-foreground">Nonaktif</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-right font-mono" data-label="Perusahaan">{{ $plan->tenants_count ?? 0 }}</td>
                            <td class="stack-actions">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('platform.plans.edit', $plan) }}" class="btn-secondary !py-1 !px-2.5 text-[12px]">Edit</a>
                                    <form method="POST" action="{{ route('platform.plans.toggle', $plan) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary !py-1 !px-2.5 text-[12px]">{{ $plan->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    @if ($plan->isDefault())
                                        <button type="button" disabled class="btn-secondary !py-1 !px-2.5 text-[12px] opacity-50 cursor-not-allowed"
                                                title="Paket bawaan untuk perusahaan baru; tidak bisa dihapus.">Hapus</button>
                                    @elseif (($plan->tenants_count ?? 0) === 0)
                                        <form method="POST" action="{{ route('platform.plans.destroy', $plan) }}" onsubmit="return confirm('Hapus paket {{ e($plan->name) }}? Tindakan ini tidak bisa dibatalkan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger-soft !py-1 !px-2.5 text-[12px]">Hapus</button>
                                        </form>
                                    @else
                                        <button type="button" disabled class="btn-secondary !py-1 !px-2.5 text-[12px] opacity-50 cursor-not-allowed"
                                                title="Masih dipakai {{ $plan->tenants_count }} perusahaan. Pindahkan dulu atau nonaktifkan paket.">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="stack-empty text-center text-muted-foreground py-6">Belum ada paket.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-platform-layout>
