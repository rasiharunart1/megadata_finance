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
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">
                    Rekonsiliasi <span class="font-mono text-brand-950">{{ $reconciliation->account->code }}</span> — {{ $reconciliation->periodLabel() }}
                </h2>
                <p class="text-sm text-slate-500">{{ $reconciliation->account->name }}</p>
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
            <div class="rounded-xl border-l-4 border-rose-500 bg-rose-50 text-sm text-rose-800 px-4 py-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Masih ada selisih <strong class="font-mono">Rp {{ number_format($diff, 2, ',', '.') }}</strong>. Periksa kembali item rekonsiliasi.</span>
            </div>
        @else
            <div class="rounded-xl border-l-4 border-emerald-500 bg-emerald-50 text-sm text-emerald-800 px-4 py-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Rekonsiliasi <strong>balance</strong> — saldo bank dan buku sudah cocok sempurna.</span>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <div class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Saldo Bank</div>
                <div class="text-2xl font-bold font-mono text-slate-900 mt-1">{{ number_format($reconciliation->bank_balance, 2, ',', '.') }}</div>
            </div>
            <div class="card p-5">
                <div class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Saldo Buku</div>
                <div class="text-2xl font-bold font-mono text-slate-900 mt-1">{{ number_format($reconciliation->book_balance, 2, ',', '.') }}</div>
            </div>
            <div class="card p-5">
                <div class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Selisih</div>
                <div class="text-2xl font-bold font-mono mt-1 {{ abs($diff) < 0.005 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ number_format($reconciliation->difference, 2, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="card p-0 overflow-hidden">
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
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="rownum">{{ $loop->iteration }}</td>
                                <td class="text-left font-medium text-slate-900">{{ $itemTypes[$item->type] ?? $item->type }}</td>
                                <td class="text-left text-slate-700">{{ $item->description }}</td>
                                <td class="num font-mono text-sm text-slate-900">{{ number_format($item->amount, 2, ',', '.') }}</td>
                                <td class="text-left text-slate-500 text-xs">{{ $itemSides[$item->side] ?? $item->side }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-sm text-slate-400 py-8">Tidak ada item rekonsiliasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-4 sm:p-5 text-sm">
                <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Dibuat oleh</span>
                <div class="font-medium text-slate-800 mt-1">{{ $reconciliation->creator?->name ?? '—' }}</div>
            </div>
            <div class="card p-4 sm:p-5 text-sm">
                <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Status</span>
                <div class="font-medium mt-1">
                    @if ($reconciliation->status === 'confirmed')
                        <span class="inline-flex items-center gap-1 text-emerald-700 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Terkonfirmasi
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-amber-700 font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Draft
                        </span>
                    @endif
                </div>
            </div>
            <div class="card p-4 sm:p-5 text-sm">
                <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Dikonfirmasi oleh</span>
                <div class="font-medium text-slate-800 mt-1">
                    {{ $reconciliation->confirmer?->name ?? '—' }}
                    @if ($reconciliation->confirmed_at)
                        <span class="block text-xs font-mono text-slate-400 mt-0.5">{{ $reconciliation->confirmed_at->format('d M Y H:i') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>