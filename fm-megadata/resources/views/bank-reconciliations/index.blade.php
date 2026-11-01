@php
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp
<x-app-layout title="Rekonsiliasi Bank">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Rekonsiliasi Bank</h2>
                <p class="text-sm text-[#64748B]">Cocokkan saldo bank dengan saldo buku besar per akun & periode.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('bank-reconciliations.create') }}" class="btn-primary">+ Rekonsiliasi Baru</a>
            @endif
        </div>

        <div class="card">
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
                                $statusBadge = $rec->status === 'confirmed'
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700';
                            @endphp
                            <tr>
                                <td class="rownum">{{ $reconciliations->firstItem() + $loop->index }}</td>
                                <td class="text-left">
                                    <div class="font-medium">{{ $rec->account->code }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $rec->account->name }}</div>
                                </td>
                                <td class="text-center">{{ $rec->periodLabel() }}</td>
                                <td class="num font-mono text-xs">{{ number_format($rec->bank_balance, 2, ',', '.') }}</td>
                                <td class="num font-mono text-xs">{{ number_format($rec->book_balance, 2, ',', '.') }}</td>
                                <td class="num font-mono text-xs {{ abs($diff) < 0.005 ? 'text-emerald-600' : 'text-rose-600' }} font-semibold">
                                    {{ number_format($rec->difference, 2, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $statusBadge }}">
                                        {{ $rec->status === 'confirmed' ? 'Terkonfirmasi' : 'Draft' }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('bank-reconciliations.show', $rec) }}" class="btn-secondary text-xs">Lihat</a>
                                    @if ($rec->status === 'draft' && auth()->user()->isAdmin())
                                        <a href="{{ route('bank-reconciliations.edit', $rec) }}" class="btn-secondary text-xs">Edit</a>
                                        <form method="POST" action="{{ route('bank-reconciliations.destroy', $rec) }}" class="inline" onsubmit="return confirm('Hapus rekonsiliasi ini?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-600 hover:text-rose-800 font-medium px-2 py-1">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-sm text-[#94A3B8] py-10">Belum ada rekonsiliasi. Buat rekonsiliasi pertama untuk akun bank.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-[#E2E8F0]">
                {{ $reconciliations->links() }}
            </div>
        </div>
    </div>
</x-app-layout>