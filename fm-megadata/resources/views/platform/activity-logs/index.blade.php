<x-platform-layout :title="'Log Aktivitas Platform & Perusahaan'">
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-brand-950 dark:text-slate-100">Log Aktivitas Platform &amp; Perusahaan</h2>
                <p class="text-[13px] text-[#6B7A90] dark:text-slate-400">Pusat monitoring dan audit trail untuk seluruh aktivitas di tingkat SaaS Platform dan seluruh Perusahaan.</p>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Total Semua Log</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950 dark:text-slate-100">{{ number_format($stats['total'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">Riwayat lengkap audit trail</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Log Platform SaaS</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950 dark:text-slate-100">{{ number_format($stats['platform'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">Aktivitas sistem &amp; superadmin</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Log Perusahaan</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950 dark:text-slate-100">{{ number_format($stats['tenant'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">Aktivitas admin &amp; owner perusahaan</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-[11px] uppercase tracking-wider text-[#8B99AC] font-semibold">Log Hari Ini</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-bold font-mono text-brand-950 dark:text-slate-100">{{ number_format($stats['today'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-[#6B7A90]">Aktivitas hari ini</div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('platform.activity-logs.index') }}" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-3">
                    <!-- Scope / Tenant -->
                    <div>
                        <label class="label text-[12px]" for="tenant_filter">Scope / Perusahaan</label>
                        <select id="tenant_filter" name="tenant_filter" class="input text-[13px] w-full">
                            <option value="">Semua Scope</option>
                            <option value="platform" @selected(request('tenant_filter') === 'platform')>&bull; Platform SaaS Saja</option>
                            <option value="all_tenants" @selected(request('tenant_filter') === 'all_tenants')>&bull; Semua Perusahaan Saja</option>
                            @if ($tenants->isNotEmpty())
                            <optgroup label="Tenant Tertentu">
                                @foreach ($tenants as $t)
                                    <option value="{{ $t->id }}" @selected(request('tenant_filter') == $t->id)>
                                        {{ $t->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                            @endif
                        </select>
                    </div>

                    <!-- Modul / Log Name -->
                    <div>
                        <label class="label text-[12px]" for="log_name">Modul / Log</label>
                        <select id="log_name" name="log_name" class="input text-[13px] w-full">
                            <option value="">Semua Modul</option>
                            @foreach ($logNames as $name)
                                <option value="{{ $name }}" @selected(request('log_name') === $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Event -->
                    <div>
                        <label class="label text-[12px]" for="event">Event / Aksi</label>
                        <select id="event" name="event" class="input text-[13px] w-full">
                            <option value="">Semua Event</option>
                            @foreach ($events as $ev)
                                <option value="{{ $ev }}" @selected(request('event') === $ev)>{{ ucfirst($ev) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Causer -->
                    <div>
                        <label class="label text-[12px]" for="causer_id">Pengguna (Aktor)</label>
                        <select id="causer_id" name="causer_id" class="input text-[13px] w-full">
                            <option value="">Semua Pengguna</option>
                            @foreach ($causers as $u)
                                <option value="{{ $u->id }}" @selected(request('causer_id') == $u->id)>
                                    {{ $u->name }} ({{ $u->roleLabel() }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Role -->
                    <div>
                        <label class="label text-[12px]" for="role">Role Pengguna</label>
                        <select id="role" name="role" class="input text-[13px] w-full">
                            <option value="">Semua Role</option>
                            <option value="super_admin" @selected(request('role') === 'super_admin')>Super Admin SaaS</option>
                            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                            <option value="owner" @selected(request('role') === 'owner')>Owner</option>
                        </select>
                    </div>

                    <!-- Dari Tanggal -->
                    <div>
                        <label class="label text-[12px]" for="date_from">Dari Waktu</label>
                        <input type="datetime-local" id="date_from" name="date_from" value="{{ request('date_from') }}" class="input text-[13px] w-full">
                    </div>

                    <!-- Sampai Tanggal -->
                    <div>
                        <label class="label text-[12px]" for="date_to">Sampai Waktu</label>
                        <input type="datetime-local" id="date_to" name="date_to" value="{{ request('date_to') }}" class="input text-[13px] w-full">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div class="flex-1 max-w-md">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari dalam deskripsi atau modul..." class="input text-[13px] w-full">
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('platform.activity-logs.index') }}" class="btn-secondary !py-2 !px-3 text-[13px]">Reset</a>
                        <button type="submit" class="btn-primary !py-2 !px-4 text-[13px]">
                            <svg class="w-4 h-4 mr-1 inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            Filter Log
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Table Card -->
        <div class="card p-4 sm:p-5">
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="w-12 text-left">#</th>
                            <th class="text-left">Waktu</th>
                            <th class="text-left">Scope / Perusahaan</th>
                            <th class="text-left">Modul</th>
                            <th class="text-left">Event</th>
                            <th class="text-left">Aktor / Pengguna</th>
                            <th class="text-left">Deskripsi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($activities as $activity)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="font-mono text-xs text-[#8B99AC]">{{ $activities->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap font-mono text-xs">
                                <div>{{ $activity->created_at->format('d/m/Y H:i:s') }}</div>
                                <div class="text-[11px] text-[#8B99AC]">{{ $activity->created_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                @if (is_null($activity->tenant_id))
                                    <span class="chip !text-[10px] text-blue-700 bg-blue-100/70 dark:text-blue-300 dark:bg-blue-900/30">
                                        Platform SaaS
                                    </span>
                                @else
                                    <span class="chip !text-[10px] text-emerald-700 bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">
                                        {{ $activity->tenant?->name ?? 'Tenant #'.$activity->tenant_id }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="chip !text-[10px] text-slate-700 bg-slate-100 dark:text-slate-300 dark:bg-slate-800 font-mono">
                                    {{ $activity->log_name ?? '—' }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $eventColor = match($activity->event) {
                                        'created' => 'text-emerald-700 bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30',
                                        'updated' => 'text-amber-700 bg-amber-100/70 dark:text-amber-300 dark:bg-amber-900/30',
                                        'deleted' => 'text-rose-700 bg-rose-100/70 dark:text-rose-300 dark:bg-rose-900/30',
                                        'login' => 'text-blue-700 bg-blue-100/70 dark:text-blue-300 dark:bg-blue-900/30',
                                        'logout' => 'text-slate-600 bg-slate-100 dark:text-slate-300 dark:bg-slate-800',
                                        default => 'text-purple-700 bg-purple-100/70 dark:text-purple-300 dark:bg-purple-900/30'
                                    };
                                @endphp
                                <span class="chip !text-[10px] {{ $eventColor }}">
                                    {{ $activity->event ?? '—' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($activity->causer)
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $activity->causer->name }}</div>
                                    <div class="text-[11px] text-[#8B99AC]">{{ method_exists($activity->causer, 'roleLabel') ? $activity->causer->roleLabel() : '' }}</div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Sistem</span>
                                @endif
                            </td>
                            <td class="text-slate-700 dark:text-slate-300 max-w-xs truncate" title="{{ $activity->description }}">
                                {{ $activity->description }}
                            </td>
                            <td class="text-right">
                                <a href="{{ route('platform.activity-logs.show', $activity->id) }}" class="btn-secondary !py-1 !px-2.5 text-[12px]">
                                    Detail
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400">
                                Tidak ada log aktivitas yang cocok dengan kriteria filter.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($activities->hasPages())
                <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $activities->links() }}
                </div>
            @endif
        </div>
    </div>
</x-platform-layout>
