<x-platform-layout :title="'Detail Log Platform & Perusahaan'">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-lg font-semibold text-brand-950 dark:text-slate-100">Detail Log Aktivitas #{{ $activity->id }}</h2>
                <p class="text-[13px] text-[#6B7A90] dark:text-slate-400">Rincian parameter audit trail dan metadata pencatatan aktivitas.</p>
            </div>
            <a href="{{ route('platform.activity-logs.index') }}" class="btn-secondary !py-1.5 !px-3 text-[12px]">
                &larr; Kembali ke Daftar Log
            </a>
        </div>

        <div class="card p-5 sm:p-6">
            <dl class="divide-y divide-slate-100 dark:divide-slate-800 text-[13px]">
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">ID Log</dt>
                    <dd class="font-mono text-slate-900 dark:text-slate-100">#{{ $activity->id }}</dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">Waktu Pencatatan</dt>
                    <dd class="font-mono text-slate-900 dark:text-slate-100">
                        {{ $activity->created_at->format('d/m/Y H:i:s') }}
                        <span class="text-[#8B99AC] font-sans ml-1">({{ $activity->created_at->diffForHumans() }})</span>
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">Scope / Perusahaan</dt>
                    <dd>
                        @if (is_null($activity->tenant_id))
                            <span class="chip !text-[11px] text-blue-700 bg-blue-100/70 dark:text-blue-300 dark:bg-blue-900/30">
                                Platform SaaS (Sistem Global)
                            </span>
                        @else
                            <div class="flex items-center gap-2">
                                <span class="chip !text-[11px] text-emerald-700 bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">
                                    {{ $activity->tenant?->name ?? 'Tenant #'.$activity->tenant_id }}
                                </span>
                                @if ($activity->tenant)
                                    <a href="{{ route('platform.tenants.show', $activity->tenant) }}" class="text-[12px] text-brand-800 hover:underline">
                                        Lihat Perusahaan &rarr;
                                    </a>
                                @endif
                            </div>
                        @endif
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">Modul / Log Name</dt>
                    <dd>
                        <span class="chip !text-[11px] text-slate-700 bg-slate-100 dark:text-slate-300 dark:bg-slate-800 font-mono">
                            {{ $activity->log_name ?? '—' }}
                        </span>
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">Event / Tipe Aksi</dt>
                    <dd>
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
                        <span class="chip !text-[11px] {{ $eventColor }}">
                            {{ $activity->event ?? '—' }}
                        </span>
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">Pengguna / Aktor</dt>
                    <dd class="text-slate-900 dark:text-slate-100">
                        @if ($activity->causer)
                            <div class="font-medium">{{ $activity->causer->name }}</div>
                            <div class="text-[12px] text-[#8B99AC]">{{ $activity->causer->email }} &bull; {{ method_exists($activity->causer, 'roleLabel') ? $activity->causer->roleLabel() : $activity->causer->role }} (ID: {{ $activity->causer->id }})</div>
                        @else
                            <span class="italic text-slate-400">Sistem (Tanpa Aktor Pengguna)</span>
                        @endif
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">Deskripsi Aktivitas</dt>
                    <dd class="text-slate-900 dark:text-slate-100 font-medium">{{ $activity->description }}</dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-[#6B7A90] dark:text-slate-400">Objek Subjek Terkait</dt>
                    <dd class="font-mono text-xs text-brand-800 dark:text-brand-300">
                        @if ($activity->subject_type)
                            {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                            <span class="text-[#8B99AC] font-sans">({{ $activity->subject_type }})</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        @if ($activity->properties && $activity->properties->isNotEmpty())
            <div class="card p-5 sm:p-6 space-y-3">
                <h3 class="font-semibold text-slate-900 dark:text-slate-100 text-[14px]">Properti / Payload Perubahan</h3>
                <div class="overflow-x-auto">
                    <table class="table-spread w-full text-[13px]">
                        <thead>
                            <tr>
                                <th class="text-left w-64">Kunci Properti</th>
                                <th class="text-left">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activity->properties as $key => $value)
                                <tr>
                                    <td class="font-mono text-xs text-brand-900 dark:text-brand-200 align-top">{{ $key }}</td>
                                    <td class="font-mono text-xs text-slate-700 dark:text-slate-300 align-top break-all">
                                        @if (is_array($value) || is_object($value))
                                            <pre class="bg-slate-50 dark:bg-slate-900/50 p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 overflow-x-auto text-[11px] leading-relaxed">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @else
                                            <span>{{ var_export($value, true) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-platform-layout>
