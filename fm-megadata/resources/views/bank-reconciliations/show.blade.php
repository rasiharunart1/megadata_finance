@php
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $itemTypes = \App\Models\BankReconciliationItem::typeLabels();
    $itemSides = \App\Models\BankReconciliationItem::sideLabels();
    $diff = (float) $reconciliation->difference;
@endphp
<x-app-layout title="Detail Rekonsiliasi Bank">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">
                    Rekonsiliasi {{ $reconciliation->account->code }} — {{ $reconciliation->periodLabel() }}
                </h2>
                <p class="text-sm text-[#64748B]">{{ $reconciliation->account->name }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('bank-reconciliations.index') }}" class="btn-secondary">Kembali</a>
                @if ($reconciliation->status === 'draft' && auth()->user()->isAdmin())
                    <a href="{{ route('bank-reconciliations.edit', $reconciliation) }}" class="btn-secondary">Edit</a>
                    <form method="POST" action="{{ route('bank-reconciliations.confirm', $reconciliation) }}" class="inline" onsubmit="return confirm('Kunci rekonsiliasi ini? Selisih {{ number_format($diff, 2, ',', '.') }} tidak akan lagi bisa diedit.');">
                        @csrf
                        <button type="submit" class="btn-primary">Konfirmasi & Kunci</button>
                    </form>
                @endif
            </div>
        </div>

        @if (abs($diff) >= 0.005)
            <div class="border-l-4 border-rose-500 bg-rose-50 text-sm text-rose-700 px-4 py-3">
                Masih ada selisih <strong>Rp {{ number_format($diff, 2, ',', '.') }}</strong>. Periksa kembali item rekonsiliasi.
            </div>
        @else
            <div class="border-l-4 border-emerald-500 bg-emerald-50 text-sm text-emerald-700 px-4 py-3">
                Rekonsiliasi <strong>balance</strong> — saldo bank dan buku sudah cocok.
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card">
                <div class="text-xs uppercase tracking-wide text-[#8B99AC] font-semibold">Saldo Bank</div>
                <div class="text-xl font-bold font-mono mt-1">{{ number_format($reconciliation->bank_balance, 2, ',', '.') }}</div>
            </div>
            <div class="card">
                <div class="text-xs uppercase tracking-wide text-[#8B99AC] font-semibold">Saldo Buku</div>
                <div class="text-xl font-bold font-mono mt-1">{{ number_format($reconciliation->book_balance, 2, ',', '.') }}</div>
            </div>
            <div class="card">
                <div class="text-xs uppercase tracking-wide text-[#8B99AC] font-semibold">Selisih</div>
                <div class="text-xl font-bold font-mono mt-1 {{ abs($diff) < 0.005 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ number_format($reconciliation->difference, 2, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="card">
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum">#</th>
                            <th class="text-left">Jenis</th>
                            <th class="text-left">Deskripsi</th>
                            <th class="num">Nilai</th>
                            <th class="text-left">Sisi Penyesuaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reconciliation->items as $item)
                            <tr>
                                <td class="rownum">{{ $loop->iteration }}</td>
                                <td class="text-left">{{ $itemTypes[$item->type] ?? $item->type }}</td>
                                <td class="text-left">{{ $item->description }}</td>
                                <td class="num font-mono text-xs">{{ number_format($item->amount, 2, ',', '.') }}</td>
                                <td class="text-left text-[#64748B]">{{ $itemSides[$item->side] ?? $item->side }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-sm text-[#94A3B8] py-6">Tidak ada item rekonsiliasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card text-sm text-[#64748B]">
                <span class="text-[#8B99AC]">Dibuat oleh</span>
                <div class="font-medium text-[#1E293B]">{{ $reconciliation->creator?->name ?? '—' }}</div>
            </div>
            <div class="card text-sm text-[#64748B]">
                <span class="text-[#8B99AC]">Status</span>
                <div class="font-medium text-[#1E293B]">{{ $reconciliation->status === 'confirmed' ? 'Terkonfirmasi' : 'Draft' }}</div>
            </div>
            <div class="card text-sm text-[#64748B]">
                <span class="text-[#8B99AC]">Dikonfirmasi oleh</span>
                <div class="font-medium text-[#1E293B]">
                    {{ $reconciliation->confirmer?->name ?? '—' }}
                    @if ($reconciliation->confirmed_at)
                        <span class="block text-xs text-[#8B99AC]">{{ $reconciliation->confirmed_at->format('d M Y H:i') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>