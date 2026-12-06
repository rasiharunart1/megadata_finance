<x-platform-layout>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground">Daftar Perusahaan</h2>
                <p class="text-[13px] text-muted-foreground">{{ $tenants->total() }} perusahaan terdaftar</p>
            </div>
            <a href="{{ route('platform.tenants.create') }}" class="btn-primary !py-2 !px-4 text-[13px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Perusahaan Baru
            </a>
        </div>

        @php
            $approvalFilter = request('approval');
            $approvalTabs = ['' => 'Semua'] + \App\Models\Tenant::APPROVAL_LABELS;
        @endphp
        <nav class="flex flex-wrap items-center gap-2" aria-label="Filter status persetujuan">
            @foreach ($approvalTabs as $key => $label)
                <a href="{{ route('platform.tenants.index', array_filter(['approval' => $key ?: null, 'search' => request('search'), 'status' => request('status')])) }}"
                   class="chip !text-xs {{ (string) $approvalFilter === (string) $key ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground' }}"
                   @if ((string) $approvalFilter === (string) $key) aria-current="page" @endif>
                    {{ $label }}
                    @if ($key === \App\Models\Tenant::APPROVAL_PENDING && $pendingCount > 0)
                        <span class="ml-1 rounded-full bg-warning px-1.5 font-mono text-[10px] text-white">{{ $pendingCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        @if ($pendingCount > 0 && $approvalFilter !== \App\Models\Tenant::APPROVAL_PENDING)
            <div class="alert-warning text-sm">
                {{ $pendingCount }} pendaftaran perusahaan menunggu persetujuan Anda.
                <a href="{{ route('platform.tenants.index', ['approval' => \App\Models\Tenant::APPROVAL_PENDING]) }}" class="font-medium underline underline-offset-4">Tinjau sekarang</a>
            </div>
        @endif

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
                                <a href="{{ route('platform.tenants.show', $t) }}" class="font-medium text-primary hover:underline">{{ $t->name }}</a>
                                <div class="text-xs text-muted-foreground font-mono">{{ $t->slug }}</div>
                            </td>
                            <td>{{ $t->plan?->name ?? '-' }}</td>
                            <td>
                                @if ($t->isPendingApproval())
                                    <span class="chip !text-xs text-amber-700 bg-amber-100/70 dark:text-amber-300 dark:bg-amber-900/30">Menunggu persetujuan</span>
                                @elseif ($t->isRejected())
                                    <span class="chip !text-xs text-muted-foreground bg-muted">Ditolak</span>
                                @elseif ($t->is_active)
                                    <span class="chip !text-xs text-success bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">Aktif</span>
                                @else
                                    <span class="chip !text-xs text-destructive bg-rose-100/70 dark:text-rose-300 dark:bg-rose-900/30">Suspended</span>
                                @endif
                            </td>
                            <td class="text-right font-mono">{{ $t->users_count ?? 0 }}</td>
                            <td class="text-right font-mono">{{ $t->journals_count ?? 0 }}</td>
                            <td class="text-[12px] text-muted-foreground">{{ $t->trial_ends_at?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    @if ($t->isPendingApproval())
                                    <a href="{{ route('platform.tenants.show', $t) }}" class="btn-primary !py-1 !px-2.5 text-[12px]">Tinjau</a>
                                    @endif
                                    <a href="{{ route('platform.tenants.edit', $t) }}" class="btn-secondary !py-1 !px-2.5 text-[12px]">Edit</a>
                                    @if (! $t->isApproved())
                                    {{-- Pendaftaran belum disetujui: setujui/tolak dari halaman detail. --}}
                                    @elseif ($t->is_active)
                                    <form method="POST" action="{{ route('platform.tenants.suspend', $t) }}" onsubmit="return confirm('Suspend tenant {{ $t->name }}? User perusahaan tidak bisa login.')">
                                        @csrf
                                        <button type="submit" class="btn-secondary !py-1 !px-2.5 text-[12px] text-destructive">Suspend</button>
                                    </form>
                                    @else
                                    <form method="POST" action="{{ route('platform.tenants.suspend', $t) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary !py-1 !px-2.5 text-[12px] text-success">Aktifkan</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted-foreground py-6">Belum ada perusahaan.</td></tr>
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
