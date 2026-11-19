<x-platform-layout :title="'Detail Log Platform & Perusahaan'">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-lg font-semibold text-foreground dark:text-slate-100">Detail Log Aktivitas #{{ $activity->id }}</h2>
                <p class="text-[13px] text-muted-foreground dark:text-muted-foreground">Rincian parameter audit trail dan metadata pencatatan aktivitas.</p>
            </div>
            <a href="{{ route('platform.activity-logs.index') }}" class="btn-secondary !py-1.5 !px-3 text-[12px]">
                &larr; Kembali ke Daftar Log
            </a>
        </div>

        <div class="card p-5 sm:p-6">
            <dl class="divide-y divide-slate-100 dark:divide-slate-800 text-[13px]">
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">ID Log</dt>
                    <dd class="font-mono text-foreground dark:text-slate-100">#{{ $activity->id }}</dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">Waktu Pencatatan</dt>
                    <dd class="font-mono text-foreground dark:text-slate-100">
                        {{ $activity->created_at->format('d/m/Y H:i:s') }}
                        <span class="text-muted-foreground font-sans ml-1">({{ $activity->created_at->diffForHumans() }})</span>
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">Scope / Perusahaan</dt>
                    <dd>
                        @if (is_null($activity->tenant_id))
                            <span class="chip !text-xs text-blue-700 bg-blue-100/70 dark:text-blue-300 dark:bg-blue-900/30">
                                Platform SaaS (Sistem Global)
                            </span>
                        @else
                            <div class="flex items-center gap-2">
                                <span class="chip !text-xs text-success bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">
                                    {{ $activity->tenant?->name ?? 'Tenant #'.$activity->tenant_id }}
                                </span>
                                @if ($activity->tenant)
                                    <a href="{{ route('platform.tenants.show', $activity->tenant) }}" class="text-[12px] text-primary hover:underline">
                                        Lihat Perusahaan &rarr;
                                    </a>
                                @endif
                            </div>
                        @endif
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">Modul / Log Name</dt>
                    <dd>
                        <span class="chip !text-xs text-foreground bg-muted dark:text-slate-300 dark:bg-slate-800 font-mono">
                            {{ $activity->log_name ?? '—' }}
                        </span>
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">Event / Tipe Aksi</dt>
                    <dd>
                        @php
                            $eventColor = match($activity->event) {
                                'created' => 'text-success bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30',
                                'updated' => 'text-amber-700 bg-amber-100/70 dark:text-amber-300 dark:bg-amber-900/30',
                                'deleted' => 'text-destructive bg-rose-100/70 dark:text-rose-300 dark:bg-rose-900/30',
                                'login' => 'text-blue-700 bg-blue-100/70 dark:text-blue-300 dark:bg-blue-900/30',
                                'logout' => 'text-muted-foreground bg-muted dark:text-slate-300 dark:bg-slate-800',
                                default => 'text-purple-700 bg-purple-100/70 dark:text-purple-300 dark:bg-purple-900/30'
                            };
                        @endphp
                        <span class="chip !text-[11px] {{ $eventColor }}">
                            {{ $activity->event ?? '—' }}
                        </span>
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">Pengguna / Aktor</dt>
                    <dd class="text-foreground dark:text-slate-100">
                        @if ($activity->causer)
                            <div class="font-medium">{{ $activity->causer->name }}</div>
                            <div class="text-[12px] text-muted-foreground">{{ $activity->causer->email }} &bull; {{ method_exists($activity->causer, 'roleLabel') ? $activity->causer->roleLabel() : $activity->causer->role }} (ID: {{ $activity->causer->id }})</div>
                        @else
                            <span class="italic text-muted-foreground">Sistem (Tanpa Aktor Pengguna)</span>
                        @endif
                    </dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">Deskripsi Aktivitas</dt>
                    <dd class="text-foreground dark:text-slate-100 font-medium">{{ $activity->description }}</dd>
                </div>
                <div class="flex flex-col sm:flex-row py-3">
                    <dt class="w-48 font-medium text-muted-foreground dark:text-muted-foreground">Objek Subjek Terkait</dt>
                    <dd class="font-mono text-xs text-primary dark:text-brand-300">
                        @if ($activity->subject_type)
                            {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                            <span class="text-muted-foreground font-sans">({{ $activity->subject_type }})</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        @if ($activity->properties && $activity->properties->isNotEmpty())
            <div class="card p-5 sm:p-6 space-y-3">
                <h3 class="font-semibold text-foreground dark:text-slate-100 text-[14px]">Properti / Payload Perubahan</h3>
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
                                    <td class="font-mono text-xs text-foreground dark:text-brand-200 align-top">{{ $key }}</td>
                                    <td class="font-mono text-xs text-foreground dark:text-slate-300 align-top break-all">
                                        @if (is_array($value) || is_object($value))
                                            <pre class="bg-muted dark:bg-slate-900/50 p-2.5 rounded-lg border border-border dark:border-slate-800 overflow-x-auto text-xs leading-relaxed">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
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
