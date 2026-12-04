<x-app-layout title="Kode Arus Kas">
    @php($isAdmin = auth()->user()->isAdmin())
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-semibold text-foreground tracking-tight">Kode Arus Kas</h2>
                <p class="text-sm text-muted-foreground">Setiap baris jurnal akun Kas/Bank diberi satu kode. Laporan Arus Kas dikelompokkan menurut aktivitas kode.</p>
            </div>
            @if ($isAdmin)
                <button type="button" x-data @click="$dispatch('open-modal', 'create-cash-flow-code')" class="btn-primary">+ Kode Baru</button>
            @endif
        </div>

        <div class="card p-0 overflow-hidden">
            <div class="sheet-scroll">
                <table class="table-fin table-stack">
                    <thead>
                        <tr>
                            <th class="text-left">Kode</th>
                            <th class="text-left">Keterangan</th>
                            <th class="text-left">Tipe Arus Kas</th>
                            <th class="text-center">Status</th>
                            @if ($isAdmin)
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($codes as $code)
                            <tr class="hover:bg-muted/70 transition-colors">
                                <td class="stack-title font-mono font-medium text-primary">{{ $code->code }}</td>
                                <td data-label="Keterangan" class="text-foreground">{{ $code->name }}</td>
                                <td data-label="Tipe Arus Kas"><span class="badge-adjustment">{{ $code->activityLabel() }}</span></td>
                                <td data-label="Status" class="text-center">
                                    @if ($code->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                @if ($isAdmin)
                                    <td class="stack-actions text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" x-data @click="$dispatch('open-modal', 'edit-cash-flow-code-{{ $code->id }}')" class="btn-secondary !px-2.5 !py-1 text-xs">Edit</button>
                                            <form method="POST" action="{{ route('cash-flow-codes.destroy', $code) }}" class="inline"
                                                  onsubmit="return confirm('Hapus kode {{ $code->code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger !px-2.5 !py-1 text-xs">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="stack-empty text-center text-muted-foreground py-10">Belum ada kode arus kas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $codes->count() }} kode</span>
                <span>Mutasi Internal = pindah dana antar Kas/Bank, tidak masuk Operasi/Investasi/Pendanaan</span>
            </div>
        </div>
    </div>

    @if ($isAdmin)
        @foreach ([null, ...$codes] as $code)
            @php($key = $code ? 'edit-cash-flow-code-'.$code->id : 'create-cash-flow-code')
            @php($suffix = $code ? '-'.$code->id : '')
            <x-form-modal :name="$key" :title="$code ? 'Edit Kode Arus Kas' : 'Kode Arus Kas Baru'" maxWidth="lg">
                <form method="POST" action="{{ $code ? route('cash-flow-codes.update', $code) : route('cash-flow-codes.store') }}" data-ajax class="space-y-4">
                    @csrf
                    @if ($code)
                        @method('PUT')
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="code{{ $suffix }}" class="label">Kode</label>
                            <input id="code{{ $suffix }}" type="text" name="code" value="{{ $code?->code }}" required maxlength="20" class="input font-mono uppercase" placeholder="mis. OPR-006">
                        </div>
                        <div>
                            <label for="sort_order{{ $suffix }}" class="label">Urutan</label>
                            <input id="sort_order{{ $suffix }}" type="number" name="sort_order" value="{{ $code?->sort_order ?? 0 }}" min="0" class="input">
                        </div>
                    </div>
                    <div>
                        <label for="name{{ $suffix }}" class="label">Keterangan</label>
                        <input id="name{{ $suffix }}" type="text" name="name" value="{{ $code?->name }}" required maxlength="150" class="input" placeholder="mis. Penerimaan Bunga">
                    </div>
                    <div>
                        <label for="activity{{ $suffix }}" class="label">Tipe Arus Kas</label>
                        <select id="activity{{ $suffix }}" name="activity" required class="input">
                            @foreach (\App\Models\CashFlowCode::ACTIVITY_LABELS as $value => $label)
                                <option value="{{ $value }}" @selected($code?->activity === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked($code?->is_active ?? true) class="rounded border-slate-300 text-primary focus:ring-brand-500">
                        Aktif (bisa dipilih di jurnal)
                    </label>
                    <div class="flex justify-end gap-2 pt-2 border-t border-border">
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </x-form-modal>
        @endforeach
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
