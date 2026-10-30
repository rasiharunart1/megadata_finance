<x-app-layout :title="'Detail Log'">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-brand-950">Detail Log Aktivitas</h1>
            <a href="{{ route('audit-logs.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card">
            <dl class="space-y-3">
                <div class="flex"><dt class="w-40 text-slate-500">Waktu</dt><dd>{{ $activity->created_at->format('d/m/Y H:i:s') }}</dd></div>
                <div class="flex"><dt class="w-40 text-slate-500">Pengguna</dt><dd>{{ $activity->causer?->name ?? 'Sistem' }}</dd></div>
                <div class="flex"><dt class="w-40 text-slate-500">Modul</dt><dd>{{ $activity->log_name ?? '-' }}</dd></div>
                <div class="flex"><dt class="w-40 text-slate-500">Deskripsi</dt><dd>{{ $activity->description }}</dd></div>
                <div class="flex"><dt class="w-40 text-slate-500">Subjek</dt><dd>{{ $activity->subject_type ? class_basename($activity->subject_type) . ' #' . $activity->subject_id : '-' }}</dd></div>
                <div class="flex"><dt class="w-40 text-slate-500">Event</dt><dd>{{ $activity->event ?? '-' }}</dd></div>
            </dl>
        </div>

        @if ($activity->properties && $activity->properties->isNotEmpty())
            <div class="card">
                <h2 class="font-bold text-brand-950 mb-3">Properti / Perubahan</h2>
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
