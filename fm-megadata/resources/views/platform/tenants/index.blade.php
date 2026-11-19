<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-brand-950">Daftar Perusahaan</h2>
                <p class="text-[13px] text-[#6B7A90]">{{ $tenants->total() }} perusahaan terdaftar</p>
            </div>
            <a href="{{ route('platform.tenants.create') }}" class="btn-primary !py-2 !px-4 text-[13px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Perusahaan Baru
            </a>
        </div>

        <div class="card p-4 sm:p-5">
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="w-8"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua perusahaan"></th>
                            <th class="text-left">Perusahaan</th>
                            <th class="text-left">Paket</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">User</th>
                            <th class="text-right">Jurnal</th>
                            <th class="text-left">Trial s.d.</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $t)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $t->id }}" form="bulk-form"></td>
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
                            <td class="text-[12px] text-[#6B7A90]">{{ $t->trial_ends_at?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('platform.tenants.edit', $t) }}" class="btn-secondary !py-1 !px-2.5 text-[12px]">Edit</a>
                                    @if ($t->is_active)
                                    <form method="POST" action="{{ route('platform.tenants.suspend', $t) }}" onsubmit="return confirm('Suspend tenant {{ $t->name }}? User perusahaan tidak bisa login.')">
                                        @csrf
                                        <button type="submit" class="btn-secondary !py-1 !px-2.5 text-[12px] text-rose-600">Suspend</button>
                                    </form>
                                    @else
                                    <form method="POST" action="{{ route('platform.tenants.suspend', $t) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary !py-1 !px-2.5 text-[12px] text-emerald-600">Aktifkan</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-[#8B99AC] py-6">Belum ada perusahaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $tenants->links() }}
            </div>
        </div>
    </div>
    @include('partials.bulk-bar', [
        'slot' => new Illuminate\Support\HtmlString(
            '<button type="button" onclick="bulkSubmit(\''.route('platform.tenants.bulk-update').'?action=activate\', \'Aktifkan semua tenant yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
            .'<button type="button" onclick="bulkSubmit(\''.route('platform.tenants.bulk-update').'?action=suspend\', \'Suspend semua tenant yang dipilih? User tenant tidak bisa login.\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Suspend</button>'
        ),
    ])
</x-platform-layout>
