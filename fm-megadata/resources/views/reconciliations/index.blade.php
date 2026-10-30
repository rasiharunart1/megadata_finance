<x-app-layout title="Rekonsiliasi Dana Belum Konfirmasi">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Rekonsiliasi Dana Belum Konfirmasi</h2>
                <p class="text-sm text-[#64748B]">
                    Dana masuk di akun {{ $suspense?->code ?? '2-20601' }} — {{ $suspense?->name ?? 'Kewajiban Lancar Lainnya' }} yang belum dikonfirmasi pelanggan.
                    Konfirmasi akan membuat jurnal pemindahan ke akun pendapatan (draft).
                </p>
            </div>
        </div>

        @if (! $suspense)
            <div class="card p-4 text-sm text-[#B91C1C]">
                Akun 2-20601 tidak ditemukan di master CoA. Tambahkan akun tersebut terlebih dahulu.
            </div>
        @endif

        <div class="card">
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
                            <tr>
                                <td class="rownum">{{ $loop->index + 1 }}</td>
                                <td class="font-mono text-xs">{{ $line->journal?->journal_no }}</td>
                                <td>{{ $line->journal?->transaction_date?->format('d/m/Y') }}</td>
                                <td class="max-w-xs truncate" title="{{ $line->journal?->description }}">{{ $line->journal?->description }}</td>
                                <td class="num font-mono">{{ number_format((float) $line->credit - (float) $line->debit, 2, ',', '.') }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('reconciliations.store') }}" data-ajax class="inline">
                                        @csrf
                                        <input type="hidden" name="journal_line_id" value="{{ $line->id }}">
                                        <button type="submit" class="btn-primary !px-2 !py-1 text-xs">Tandai</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-[#64748B] py-8">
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

        <div class="card">
            <h3 class="text-[11px] font-semibold text-brand-900 uppercase tracking-wide px-3 py-2 rounded-t-xl">Riwayat Rekonsiliasi</h3>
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
                            <tr>
                                <td class="rownum">{{ $loop->index + 1 }}</td>
                                <td class="font-mono text-xs">{{ $reconciliation->journalLine?->journal?->journal_no }}</td>
                                <td>{{ $reconciliation->targetAccount?->code }} — {{ $reconciliation->targetAccount?->name }}</td>
                                <td class="font-mono text-xs">{{ $reconciliation->journalEntry?->journal_no ?? '-' }}</td>
                                <td>
                                    @if ($reconciliation->status === 'confirmed')
                                        <span class="badge-approved">Confirmed</span>
                                    @elseif ($reconciliation->status === 'pending')
                                        <span class="badge-adjustment">Pending</span>
                                    @else
                                        <span class="badge-rejected">Cancelled</span>
                                    @endif
                                </td>
                                <td>{{ $reconciliation->confirmer?->name ?? '-' }}</td>
                                <td class="max-w-xs truncate" title="{{ $reconciliation->note }}">{{ $reconciliation->note ?? '-' }}</td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($reconciliation->status === 'pending')
                                        <button type="button" x-data @click="$dispatch('open-modal', 'confirm-reconciliation-{{ $reconciliation->id }}')" class="btn-primary !px-2 !py-1 text-xs">Konfirmasi</button>
                                        <form method="POST" action="{{ route('reconciliations.cancel', $reconciliation) }}" data-ajax class="inline"
                                              onsubmit="return confirm('Batalkan rekonsiliasi ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger !px-2 !py-1 text-xs">Batal</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-[#64748B] py-8">Belum ada riwayat rekonsiliasi.</td>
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
        <x-form-modal name="confirm-reconciliation-{{ $reconciliation->id }}" title="Konfirmasi Rekonsiliasi" maxWidth="lg">
            <form method="POST" action="{{ route('reconciliations.confirm', $reconciliation) }}" data-ajax class="space-y-4">
                @csrf
                @method('PUT')
                <div class="text-sm text-[#475569] space-y-1">
                    <p>Jurnal sumber: <span class="font-mono">{{ $reconciliation->journalLine?->journal?->journal_no }}</span></p>
                    <p>Dana masuk: <span class="font-mono font-semibold">{{ number_format((float) $reconciliation->journalLine->credit - (float) $reconciliation->journalLine->debit, 2, ',', '.') }}</span></p>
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
                    <label for="note-{{ $reconciliation->id }}" class="label">Catatan (opsional)</label>
                    <input id="note-{{ $reconciliation->id }}" type="text" name="note" value="{{ old('note', $reconciliation->note) }}" class="input" placeholder="mis. Pelanggan sudah melapor bayar">
                </div>
                <div class="text-xs text-[#64748B] bg-slate-50 rounded-lg p-3">
                    Sistem akan membuat jurnal draft: <span class="font-mono">D</span> akun pendapatan target,
                    <span class="font-mono">K</span> 2-20601 (dana belum konfirmasi). Jurnal perlu di-approve sebelum masuk laporan.
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="btn-primary">Konfirmasi &amp; Buat Jurnal</button>
                </div>
            </form>
        </x-form-modal>
    @endforeach

    <script src="{{ asset('js/modal-form.js') }}" defer></script>
</x-app-layout>
