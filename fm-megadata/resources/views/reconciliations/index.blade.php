<x-app-layout title="Rekonsiliasi Dana Belum Konfirmasi">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Rekonsiliasi Dana Belum Konfirmasi</h2>
                <p class="text-sm text-slate-500 max-w-3xl mt-1">
                    Dana masuk di akun <span class="font-mono font-medium text-slate-700">{{ $suspense?->code ?? '2-20601' }}</span> — {{ $suspense?->name ?? 'Kewajiban Lancar Lainnya' }} yang belum dikonfirmasi pelanggan.
                    Konfirmasi akan membuat jurnal pemindahan ke akun pendapatan (draft).
                </p>
            </div>
        </div>

        @if (! $suspense)
            <div class="card p-4 text-sm text-rose-700 bg-rose-50 border-rose-200">
                Akun 2-20601 tidak ditemukan di master CoA. Tambahkan akun tersebut terlebih dahulu.
            </div>
        @endif

        <div class="card p-0 overflow-hidden">
            <div class="px-4 py-3 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-heading font-semibold text-brand-950 uppercase tracking-wider">Menunggu Rekonsiliasi</h3>
                <span class="text-xs font-mono text-slate-500">{{ $lines->count() }} transaksi</span>
            </div>
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum">#</th>
                            <th class="text-left">No. Jurnal</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Deskripsi</th>
                            <th class="num">Dana Masuk</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lines as $line)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="rownum">{{ $loop->index + 1 }}</td>
                                <td class="font-mono text-xs font-semibold text-brand-950">{{ $line->journal?->journal_no }}</td>
                                <td class="text-slate-600">{{ $line->journal?->transaction_date?->format('d/m/Y') }}</td>
                                <td class="max-w-xs truncate text-slate-700" title="{{ $line->journal?->description }}">{{ $line->journal?->description }}</td>
                                <td class="num font-mono text-sm font-semibold text-emerald-600">{{ number_format((float) $line->credit - (float) $line->debit, 2, ',', '.') }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('reconciliations.store') }}" data-ajax class="inline">
                                        @csrf
                                        <input type="hidden" name="journal_line_id" value="{{ $line->id }}">
                                        <button type="submit" class="btn-primary !px-2.5 !py-1 text-xs">Tandai</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-400 py-10">
                                    Tidak ada dana belum konfirmasi yang menunggu rekonsiliasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $lines->count() }} baris menunggu</span>
                <span>Sumber: jurnal approved akun 2-20601</span>
            </div>
        </div>

        <div class="card p-0 overflow-hidden">
            <div class="px-4 py-3 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-heading font-semibold text-brand-950 uppercase tracking-wider">Riwayat Rekonsiliasi</h3>
                <span class="text-xs font-mono text-slate-500">{{ $reconciliations->count() }} riwayat</span>
            </div>
            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum">#</th>
                            <th class="text-left">No. Jurnal Sumber</th>
                            <th class="text-left">Akun Target</th>
                            <th class="text-left">Jurnal Pemindahan</th>
                            <th class="text-left">Status</th>
                            <th class="text-left">Dikonfirmasi oleh</th>
                            <th class="text-left">Catatan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reconciliations as $reconciliation)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="rownum">{{ $loop->index + 1 }}</td>
                                <td class="font-mono text-xs font-semibold text-brand-950">{{ $reconciliation->journalLine?->journal?->journal_no }}</td>
                                <td class="text-slate-800">
                                    <span class="font-mono text-xs font-medium">{{ $reconciliation->targetAccount?->code }}</span>
                                    <span class="text-slate-400 mx-1">—</span>
                                    <span>{{ $reconciliation->targetAccount?->name }}</span>
                                </td>
                                <td class="font-mono text-xs text-slate-700">{{ $reconciliation->journalEntry?->journal_no ?? '—' }}</td>
                                <td>
                                    @if ($reconciliation->status === 'confirmed')
                                        <span class="badge-approved">Confirmed</span>
                                    @elseif ($reconciliation->status === 'pending')
                                        <span class="badge-adjustment">Pending</span>
                                    @else
                                        <span class="badge-rejected">Cancelled</span>
                                    @endif
                                </td>
                                <td class="text-slate-700 text-xs">{{ $reconciliation->confirmer?->name ?? '—' }}</td>
                                <td class="max-w-xs truncate text-slate-600 text-xs" title="{{ $reconciliation->note }}">{{ $reconciliation->note ?? '—' }}</td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($reconciliation->status === 'pending')
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" x-data @click="$dispatch('open-modal', 'confirm-reconciliation-{{ $reconciliation->id }}')" class="btn-primary !px-2.5 !py-1 text-xs">Konfirmasi</button>
                                            <form method="POST" action="{{ route('reconciliations.cancel', $reconciliation) }}" data-ajax class="inline"
                                                  onsubmit="return confirm('Batalkan rekonsiliasi ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger !px-2.5 !py-1 text-xs">Batal</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-slate-400 py-10">Belum ada riwayat rekonsiliasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $reconciliations->count() }} riwayat</span>
            </div>
        </div>
    </div>

    @foreach ($reconciliations->where('status', 'pending') as $reconciliation)
        <x-form-modal name="confirm-reconciliation-{{ $reconciliation->id }}" title="Konfirmasi Rekonsiliasi" maxWidth="2xl">
            <form method="POST" action="{{ route('reconciliations.confirm', $reconciliation) }}" data-ajax class="space-y-4">
                @csrf
                @method('PUT')
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-700 space-y-1">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Jurnal sumber:</span>
                        <span class="font-mono font-medium text-brand-950">{{ $reconciliation->journalLine?->journal?->journal_no }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Dana masuk:</span>
                        <span class="font-mono font-semibold text-emerald-600">Rp {{ number_format((float) $reconciliation->journalLine->credit - (float) $reconciliation->journalLine->debit, 2, ',', '.') }}</span>
                    </div>
                </div>
                <div>
                    <label for="target-account-{{ $reconciliation->id }}" class="label">Pindahkan ke Akun Pendapatan</label>
                    <select id="target-account-{{ $reconciliation->id }}" name="target_account_id" required class="input">
                        <option value="">— Pilih akun pendapatan —</option>
                        @foreach ($revenueAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="note-{{ $reconciliation->id }}" class="label">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <input id="note-{{ $reconciliation->id }}" type="text" name="note" value="{{ old('note', $reconciliation->note) }}" class="input" placeholder="mis. Pelanggan sudah melapor bayar invoice #...">
                </div>
                <div class="text-xs text-slate-500 bg-amber-50/60 border border-amber-200/60 rounded-xl p-3 leading-relaxed">
                    Sistem akan membuat jurnal draft pemindahan: <span class="font-mono font-medium text-slate-800">D 2-20601</span> dan <span class="font-mono font-medium text-slate-800">K Akun Pendapatan</span>. Jurnal draft ini perlu disetujui (approve) sebelum masuk laporan resmi.
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="btn-primary text-xs">Konfirmasi &amp; Buat Jurnal</button>
                </div>
            </form>
        </x-form-modal>
    @endforeach

    <script src="{{ asset('js/modal-form.js') }}" defer></script>
</x-app-layout>
