<x-app-layout :title="'Detail Log'">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Detail Log Aktivitas</h1>
            <a href="{{ route('audit-logs.index') }}" class="btn-secondary text-xs">Kembali</a>
        </div>

        <div class="card p-5 sm:p-6">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex py-2.5"><dt class="w-40 font-medium text-slate-500">Waktu</dt><dd class="font-mono text-slate-900">{{ $activity->created_at->format('d/m/Y H:i:s') }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-slate-500">Pengguna</dt><dd class="text-slate-900 font-medium">{{ $activity->causer?->name ?? 'Sistem' }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-slate-500">Modul</dt><dd><span class="badge-draft">{{ $activity->log_name ?? '—' }}</span></dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-slate-500">Deskripsi</dt><dd class="text-slate-900">{{ $activity->description }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-slate-500">Subjek</dt><dd class="font-mono text-xs text-brand-700">{{ $activity->subject_type ? class_basename($activity->subject_type) . ' #' . $activity->subject_id : '—' }}</dd></div>
                <div class="flex py-2.5"><dt class="w-40 font-medium text-slate-500">Event</dt><dd class="text-slate-700">{{ $activity->event ?? '—' }}</dd></div>
            </dl>
        </div>

        @if ($activity->properties && $activity->properties->isNotEmpty())
            <div class="card p-5 sm:p-6 space-y-3">
                <h2 class="font-heading font-semibold text-slate-900">Properti / Perubahan</h2>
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
