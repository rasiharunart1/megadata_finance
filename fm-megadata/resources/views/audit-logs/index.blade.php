@php
    $eventLabels = [
        'created' => 'Dibuat', 'updated' => 'Diubah', 'deleted' => 'Dihapus',
        'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'reversed' => 'Dibalik',
        'login' => 'Login', 'logout' => 'Logout',
    ];
@endphp
<x-app-layout :title="'Log Aktivitas'">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-brand-950">Log Aktivitas</h1>
            <p class="text-sm text-slate-500 mt-1">Semua perubahan data oleh semua role tercatat di sini.</p>
        </div>

        <div class="card">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="sheet-toolbar">
                <div>
                    <label class="label" for="search">Cari</label>
                    <input id="search" name="search" type="text" value="{{ request('search') }}" class="input w-64" placeholder="Deskripsi...">
                </div>
                <div>
                    <label class="label" for="log_name">Modul</label>
                    <select id="log_name" name="log_name" class="input w-44">
                        <option value="">Semua</option>
                        @foreach ($logNames as $name)
                            <option value="{{ $name }}" @selected(request('log_name') == $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="causer">Pengguna</label>
                    <select id="causer" name="causer" class="input w-44">
                        <option value="">Semua</option>
                        @foreach ($causers as $user)
                            <option value="{{ $user->id }}" @selected(request('causer') == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary">Filter</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="sheet-scroll">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="rownum">#</th>
                        <th class="text-left">Waktu</th>
                        <th class="text-left">Pengguna</th>
                        <th class="text-left">Modul</th>
                        <th class="text-left">Aktivitas</th>
                        <th class="text-left">Subjek</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td class="rownum">{{ $activities->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $activity->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="whitespace-nowrap">{{ $activity->causer?->name ?? 'Sistem' }}</td>
                            <td class="whitespace-nowrap"><span class="badge-draft">{{ $activity->log_name ?? '-' }}</span></td>
                            <td>{{ $activity->description }}</td>
                            <td class="whitespace-nowrap text-xs">
                                @if ($activity->subject_type)
                                    <a href="{{ route('audit-logs.show', $activity) }}" class="text-brand-700 hover:underline">
                                        {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-slate-400 py-8">Belum ada aktivitas tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $activities->total() }} aktivitas</span>
                <span>Halaman {{ $activities->currentPage() }} dari {{ $activities->lastPage() }}</span>
            </div>
            <div class="mt-4">{{ $activities->links() }}</div>
        </div>
    </div>
</x-app-layout>
