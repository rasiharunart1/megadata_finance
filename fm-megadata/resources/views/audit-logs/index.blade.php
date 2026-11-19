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
            <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Log Aktivitas</h1>
            <p class="text-sm text-slate-500 mt-0.5">Semua perubahan data oleh semua role tercatat di sini.</p>
        </div>

        <div class="card p-4 sm:p-5">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap items-end gap-3">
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
                <div>
                    <label class="label" for="role">Role</label>
                    <select id="role" name="role" class="input w-36">
                        <option value="">Semua</option>
                        <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                        <option value="owner" @selected(request('role') === 'owner')>Owner</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="date_from">Dari Waktu</label>
                    <input id="date_from" name="date_from" type="datetime-local" value="{{ request('date_from') }}" class="input w-52">
                </div>
                <div>
                    <label class="label" for="date_to">Sampai Waktu</label>
                    <input id="date_to" name="date_to" type="datetime-local" value="{{ request('date_to') }}" class="input w-52">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary">Filter</button>
                </div>
            </form>
        </div>

        <div class="card overflow-hidden">
            <div class="sheet-scroll overflow-x-auto">
            <table class="table-fin min-w-[700px]">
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
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="rownum">{{ $activities->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap text-xs font-mono text-slate-600">{{ $activity->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="whitespace-nowrap font-medium text-slate-900">{{ $activity->causer?->name ?? 'Sistem' }}</td>
                            <td class="whitespace-nowrap"><span class="badge-draft">{{ $activity->log_name ?? '—' }}</span></td>
                            <td class="text-slate-700">{{ $activity->description }}</td>
                            <td class="whitespace-nowrap text-xs font-mono">
                                @if ($activity->subject_type)
                                    <a href="{{ route('audit-logs.show', $activity) }}" class="text-brand-700 hover:underline">
                                        {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                                    </a>
                                @else
                                    —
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
                <span><strong class="font-mono">{{ $activities->total() }}</strong> aktivitas</span>
                <span>Halaman <strong class="font-mono">{{ $activities->currentPage() }}</strong> dari <strong class="font-mono">{{ $activities->lastPage() }}</strong></span>
            </div>
            <div class="mt-4">{{ $activities->links() }}</div>
        </div>
    </div>
</x-app-layout>
