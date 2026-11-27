@php
    $statusMeta = [
        'draft' => ['label' => 'Draft', 'class' => 'badge-draft'],
        'approved' => ['label' => 'Approved', 'class' => 'badge-approved'],
        'rejected' => ['label' => 'Rejected', 'class' => 'badge-rejected'],
        'reversed' => ['label' => 'Reversed', 'class' => 'badge-adjustment'],
    ];
    $typeLabels = ['opening' => 'Saldo Awal', 'transaction' => 'Transaksi', 'adjustment' => 'Adjustment', 'closing' => 'Penutup', 'depreciation' => 'Penyusutan'];
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Jurnal ' . $journal->journal_no">
    <div class="space-y-6 max-w-6xl">
        <div class="flex items-start justify-between flex-wrap gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="page-title">{{ $journal->journal_no }}</h1>
                    <span class="{{ $statusMeta[$journal->status]['class'] }}">{{ $statusMeta[$journal->status]['label'] }}</span>
                </div>
                <p class="text-sm text-muted-foreground mt-1">
                    <span class="font-medium text-foreground">{{ $journal->voucherLabel() }}</span> ({{ $typeLabels[$journal->type] }}) &middot; <span class="font-mono text-xs">{{ $journal->transaction_date->format('d/m/Y') }}</span> &middot; Periode {{ $months[$journal->period->month] }} {{ $journal->period->year }}
                </p>
                <p class="text-xs text-muted-foreground mt-1">
                    Dibuat oleh <span class="font-semibold text-foreground">{{ $journal->creator?->name ?? '-' }}</span> ({{ $journal->creator?->roleLabel() ?? '-' }})
                    @if ($journal->editor)
                        &middot; Terakhir diubah oleh <span class="font-semibold text-foreground">{{ $journal->editor->name }}</span> ({{ $journal->editor->roleLabel() }})
                    @endif
                </p>
            </div>
            @php($sourceInvoice = $journal->sourceInvoice)
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('journals.voucher-pdf', $journal) }}" class="btn-secondary text-xs">Cetak Voucher</a>
                @if ($sourceInvoice)
                    <a href="{{ route('invoices.show', $sourceInvoice) }}" class="btn-secondary text-xs">Invoice {{ $sourceInvoice->invoice_no }}</a>
                @endif
                @if ($sourceInvoice)
                    {{-- Jurnal INV: ubah/hapus/batalkan lewat halaman Invoice. --}}
                @elseif ($journal->status === 'draft')
                    <a href="{{ route('journals.edit', $journal) }}" class="btn-secondary text-xs">Edit</a>
                    <form method="POST" action="{{ route('journals.destroy', $journal) }}" onsubmit="return confirm('Hapus jurnal ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger text-xs">Hapus</button>
                    </form>
                @elseif ($journal->status === 'approved' && auth()->user()->isAdmin() && in_array($journal->period->status, ['open', 'adjustment'], true) && ! $journal->activeReversal())
                    <a href="{{ route('journals.edit', $journal) }}" class="btn-secondary text-xs">Edit</a>
                @elseif ($journal->status === 'rejected')
                    <form method="POST" action="{{ route('journals.revise', $journal) }}">
                        @csrf
                        <button type="submit" class="btn-primary text-xs">Revisi ke Draft</button>
                    </form>
                @endif
                @if (! $sourceInvoice && $journal->status === 'approved' && auth()->user()->isAdmin() && $journal->reversed_journal_id === null && ! $journal->activeReversal())
                    <form method="POST" action="{{ route('journals.reverse', $journal) }}" onsubmit="return confirm('Buat jurnal pembalik untuk jurnal ini?')">
                        @csrf
                        <input type="hidden" name="reason" value="">
                        <button type="submit" class="btn-secondary text-xs">Buat Reversal</button>
                    </form>
                @endif
                @php($correctionSource = $journal->activeReversal() ? $journal : $journal->reversedJournal)
                @if ($correctionSource && auth()->user()->isAdmin() && Route::has('journals.create'))
                    <a href="{{ route('journals.create', ['correct' => $correctionSource->id]) }}" class="btn-primary text-xs" title="Form jurnal baru berisi salinan {{ $correctionSource->journal_no }}">Buat Jurnal Koreksi</a>
                @endif
                <a href="{{ route('journals.index') }}" class="btn-secondary text-xs">Kembali</a>
            </div>
        </div>

        @if ($journal->status === 'rejected' && $journal->rejection_reason)
            <div class="card p-4 sm:p-5 border-l-4 border-rose-500">
                <p class="text-xs text-destructive font-semibold">Alasan Penolakan</p>
                <p class="text-sm text-rose-800 mt-1">{{ $journal->rejection_reason }}</p>
            </div>
        @endif

        @if ($journal->status === 'draft' && auth()->user()->isAdmin())
            <div class="card p-4 sm:p-5 border-l-4 border-brand-600">
                <p class="text-sm font-semibold text-foreground">Aksi Approval</p>
                <div class="flex flex-wrap gap-3 mt-3">
                    <form method="POST" action="{{ route('journals.approve', $journal) }}">
                        @csrf
                        <button type="submit" class="btn-success">Setujui</button>
                    </form>
                    <button type="button" id="toggle-reject" class="btn-danger">Tolak</button>
                </div>
                <form method="POST" action="{{ route('journals.reject', $journal) }}" id="reject-form" class="hidden mt-3">
                    @csrf
                    <label class="label" for="rejection_reason">Alasan penolakan (wajib)</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="2" class="input" required placeholder="Jelaskan apa yang harus direvisi"></textarea>
                    @error('rejection_reason') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                    <button type="submit" class="btn-danger mt-2">Konfirmasi Tolak</button>
                </form>
            </div>
        @endif

        <div class="card p-5 sm:p-6">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-muted-foreground">Keterangan</dt>
                    <dd class="mt-1">{{ $journal->description ?? '-' }}</dd>
                </div>
                @if ($journal->invoice)
                    <div>
                        <dt class="text-xs text-muted-foreground">Nomor Invoice</dt>
                        <dd class="mt-1"><a href="{{ route('invoices.show', $journal->invoice) }}" class="font-mono text-primary hover:underline">{{ $journal->invoice->invoice_no }}</a></dd>
                    </div>
                @endif
                @if ($journal->counterparty)
                    <div>
                        <dt class="text-xs text-muted-foreground">{{ $journal->voucherType() === 'BKK' ? 'Dibayarkan kepada' : ($journal->voucherType() === 'INV' ? 'Tagihan kepada' : 'Pembayaran dari') }}</dt>
                        <dd class="mt-1">{{ $journal->counterparty }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-xs text-muted-foreground">Dibuat oleh</dt>
                    <dd class="mt-1">{{ $journal->creator?->name ?? '-' }} &middot; {{ $journal->created_at->format('d/m/Y H:i') }}</dd>
                </div>
                @if ($journal->approved_by)
                    <div>
                        <dt class="text-xs text-muted-foreground">Disetujui oleh</dt>
                        <dd class="mt-1">{{ $journal->approver?->name ?? '-' }} &middot; {{ $journal->approved_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                    </div>
                @endif
                @if ($journal->reversedJournal)
                    <div>
                        <dt class="text-xs text-muted-foreground">Reversal dari</dt>
                        <dd class="mt-1"><a href="{{ route('journals.show', $journal->reversedJournal) }}" class="text-primary hover:underline font-mono">{{ $journal->reversedJournal->journal_no }}</a></dd>
                    </div>
                @endif
                @if ($journal->reversals->count())
                    <div>
                        <dt class="text-xs text-muted-foreground">Dibalik oleh</dt>
                        <dd class="mt-1">
                            @foreach ($journal->reversals as $rev)
                                <a href="{{ route('journals.show', $rev) }}" class="text-primary hover:underline font-mono">{{ $rev->journal_no }}</a>
                                <span class="text-xs text-muted-foreground">({{ $statusMeta[$rev->status]['label'] ?? $rev->status }}{{ $rev->status === 'approved' ? ', saldo jurnal ini sudah dinolkan' : ($rev->status === 'draft' ? ', menunggu approval' : '') }})</span>@if (! $loop->last)<br>@endif
                            @endforeach
                        </dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="card overflow-x-auto">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="w-8">#</th>
                        <th class="whitespace-nowrap">Kode Akun</th>
                        <th>Nama Akun</th>
                        <th>Tipe Akun</th>
                        <th>Ref</th>
                        <th>Kode Arus Kas</th>
                        <th class="text-right">Debit</th>
                        <th class="text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($journal->lines as $line)
                        <tr class="hover:bg-muted/70 transition-colors">
                            <td class="font-mono text-xs text-muted-foreground">{{ $line->line_order }}</td>
                            <td class="whitespace-nowrap font-mono font-semibold text-primary text-xs">{{ $line->account->code }}</td>
                            <td class="text-foreground">{{ $line->account->name }}@if ($line->description)<span class="block text-xs text-muted-foreground">{{ $line->description }}</span>@endif</td>
                            <td class="text-xs text-muted-foreground">{{ $line->account->typeLabel() }}</td>
                            <td class="font-mono text-xs text-muted-foreground">{{ $line->ref ?? '' }}</td>
                            <td class="font-mono text-xs">@if ($line->cashFlowCode)<span title="{{ $line->cashFlowCode->name }}">{{ $line->cashFlowCode->code }}</span>@elseif ($line->account->is_cash && ! in_array($journal->type, \App\Models\Journal::SYSTEM_TYPES, true))<span class="text-destructive">belum diisi</span>@endif</td>
                            <td class="text-right font-mono">{{ $line->debit > 0 ? number_format((float) $line->debit, 2, ',', '.') : '' }}</td>
                            <td class="text-right font-mono">{{ $line->credit > 0 ? number_format((float) $line->credit, 2, ',', '.') : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t-2 border-slate-300 bg-muted">
                        <td colspan="6" class="text-right text-xs text-muted-foreground">Total</td>
                        <td class="text-right font-mono text-foreground">{{ number_format((float) $journal->total_debit, 2, ',', '.') }}</td>
                        <td class="text-right font-mono text-foreground">{{ number_format((float) $journal->total_credit, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <script>
        var toggleBtn = document.getElementById('toggle-reject');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                document.getElementById('reject-form').classList.toggle('hidden');
            });
        }
    </script>
</x-app-layout>
