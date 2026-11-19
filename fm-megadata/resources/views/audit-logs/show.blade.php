<x-app-layout :title="'Detail Log'">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h1 class="page-title">Detail Log Aktivitas</h1>
            <a href="{{ route('audit-logs.index') }}" class="btn-secondary text-xs">Kembali</a>
        </div>

        <div class="card p-5 sm:p-6">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex py-2.5"><dt class="w-40 font-medium text-muted-foreground">Waktu</dt><dd class="font-mono text-foreground">{{ $activity->created_at->format('d/m/Y H:i:s') }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-muted-foreground">Pengguna</dt><dd class="text-foreground font-medium">{{ $activity->causer?->name ?? 'Sistem' }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-muted-foreground">Modul</dt><dd><span class="badge-draft">{{ $activity->log_name ?? '—' }}</span></dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-muted-foreground">Deskripsi</dt><dd class="text-foreground">{{ $activity->description }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-muted-foreground">Subjek</dt><dd class="font-mono text-xs text-primary">{{ $activity->subject_type ? class_basename($activity->subject_type) . ' #' . $activity->subject_id : '—' }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-muted-foreground">Event</dt><dd class="text-foreground">{{ $activity->event ?? '—' }}</dd></div>
            </dl>
        </div>

        @if ($activity->properties && $activity->properties->isNotEmpty())
            <div class="card p-5 sm:p-6 space-y-3">
                <h2 class="font-semibold text-foreground">Properti / Perubahan</h2>
                <div class="overflow-x-auto">
                    <table class="table-fin text-sm">
                        <thead>
                            <tr><th class="text-left">Atribut</th><th class="text-left">Nilai</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($activity->properties as $key => $value)
                                <tr>
                                    <td class="whitespace-nowrap font-mono text-xs">{{ $key }}</td>
                                    <td class="font-mono text-xs break-all">{{ json_encode($value, JSON_UNESCAPED_UNICODE) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
