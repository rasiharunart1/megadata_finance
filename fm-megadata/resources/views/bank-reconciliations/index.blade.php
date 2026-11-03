@php
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp
<x-app-layout title="Rekonsiliasi Bank">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Rekonsiliasi Bank</h2>
                <p class="text-sm text-slate-500">Cocokkan saldo rekening koran bank dengan saldo buku besar per akun & periode.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('bank-reconciliations.create') }}" class="btn-primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Rekonsiliasi Baru
                </a>
            @endif
        </div>

        <div class="card p-0 overflow-hidden">
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum">#</th>
                            <th class="text-left">Akun Bank</th>
                            <th class="text-center">Periode</th>
                            <th class="num">Saldo Bank</th>
                            <th class="num">Saldo Buku</th>
                            <th class="num">Selisih</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reconciliations as $rec)
                            @php
                                $diff = (float) $rec->difference;
                                $isBalanced = abs($diff) < 0.005;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="rownum">{{ $reconciliations->firstItem() + $loop->index }}</td>
                                <td class="text-left">
                                    <div class="font-mono font-semibold text-brand-950">{{ $rec->account->code }}</div>
                                    <div class="text-xs text-slate-500">{{ $rec->account->name }}</div>
                                </td>
                                <td class="text-center font-medium text-slate-700">{{ $rec->periodLabel() }}</td>
                                <td class="num font-mono text-sm text-slate-700">{{ number_format($rec->bank_balance, 2, ',', '.') }}</td>
                                <td class="num font-mono text-sm text-slate-700">{{ number_format($rec->book_balance, 2, ',', '.') }}</td>
                                <td class="num font-mono text-sm font-semibold {{ $isBalanced ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ number_format($rec->difference, 2, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @if ($rec->status === 'confirmed')
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Terkonfirmasi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Draft
                                        </span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('bank-reconciliations.show', $rec) }}" class="btn-secondary text-xs py-1 px-2.5">Lihat</a>
                                        @if ($rec->status === 'draft' && auth()->user()->isAdmin())
                                            <a href="{{ route('bank-reconciliations.edit', $rec) }}" class="btn-secondary text-xs py-1 px-2.5">Edit</a>
                                            <form method="POST" action="{{ route('bank-reconciliations.destroy', $rec) }}" class="inline" onsubmit="return confirm('Hapus rekonsiliasi ini?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-xs text-rose-600 hover:text-rose-800 font-medium px-2 py-1">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-sm text-slate-400 py-12">Belum ada rekonsiliasi. Buat rekonsiliasi pertama untuk akun bank.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $reconciliations->links() }}
            </div>
        </div>
    </div>
</x-app-layout>