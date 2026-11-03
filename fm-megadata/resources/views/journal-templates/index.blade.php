<x-app-layout :title="'Template Jurnal'">
    <div class="space-y-6">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h1 class="text-2xl font-bold font-heading tracking-tight text-brand-950">Template Jurnal</h1>
                <p class="text-sm text-slate-500 mt-1">Pola jurnal yang sering dipakai. Operator tinggal memilih template dan mengisi nominal transaksi.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-template')" class="btn-primary">+ Template Baru</button>
            @endif
        </div>

        @if (session('success'))
            <div class="card border-l-4 border-emerald-500 text-sm text-emerald-700 p-4">{{ session('success') }}</div>
        @endif

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua template"></th>
                        <th class="rownum font-heading">#</th>
                        <th class="font-heading">Nama Template</th>
                        <th class="font-heading">Deskripsi</th>
                        <th class="num font-heading">Baris</th>
                        <th class="font-heading">Status</th>
                        <th class="text-right font-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $template->id }}" form="bulk-form"></td>
                            <td class="rownum font-mono text-slate-400">{{ $templates->firstItem() + $loop->index }}</td>
                            <td class="font-medium text-brand-950">{{ $template->name }}</td>
                            <td class="max-w-md truncate text-slate-500 text-xs">{{ $template->description ?? '-' }}</td>
                            <td class="num font-mono font-medium">{{ $template->lines_count }}</td>
                            <td>
                                <span class="{{ $template->is_active ? 'badge-approved' : 'badge-draft' }}">{{ $template->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="text-right space-x-3">
                                <a href="{{ route('journal-templates.edit', $template) }}" class="text-brand-600 hover:text-brand-800 font-medium text-sm">Edit</a>
                                @if ($template->is_active)
                                    <form method="POST" action="{{ route('journal-templates.destroy', $template) }}" class="inline" onsubmit="return confirm('Hapus permanen template {{ $template->name }}? Baris template ikut terhapus dan tindakan ini tidak dapat dibatalkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 font-medium text-sm">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-400 py-10">Belum ada template. Buat template untuk transaksi yang sering diulang.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $templates->total() }} template terdaftar</span>
                <span>Halaman {{ $templates->currentPage() }} dari {{ $templates->lastPage() }}</span>
            </div>
            @if ($templates->hasPages())
                <div class="p-4 border-t border-card-border">
                    {{ $templates->links() }}
                </div>
            @endif
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        @include('partials.bulk-bar', [
            'slot' => new Illuminate\Support\HtmlString(
                '<button type="button" onclick="bulkSubmit(\''.route('journal-templates.bulk-update').'?action=activate\', \'Aktifkan semua template yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('journal-templates.bulk-update').'?action=deactivate\', \'Nonaktifkan semua template yang dipilih?\')" class="btn-secondary !px-3 !py-1.5 text-[12px]">Nonaktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('journal-templates.bulk-destroy').'\', \'Hapus permanen semua template yang dipilih? Tindakan ini tidak dapat dibatalkan.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
            ),
        ])
    @endif

    @if (auth()->user()->isAdmin())
        <x-form-modal name="create-template" title="Template Jurnal Baru" maxWidth="6xl">
            <form method="POST" action="{{ route('journal-templates.store') }}" data-ajax class="space-y-4">
                @csrf

                <div class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="modal-name">Nama Template <span class="text-rose-500">*</span></label>
                            <input id="modal-name" name="name" type="text" value="{{ old('name') }}" class="input" required placeholder="Contoh: Tagihan Upstream + PPN">
                        </div>
                        <div>
                            <label class="label" for="modal-description">Deskripsi</label>
                            <input id="modal-description" name="description" type="text" value="{{ old('description') }}" class="input" placeholder="Contoh: Digunakan setiap awal bulan">
                        </div>
                    </div>
                </div>

                <div class="space-y-4 pt-2">
                    <div class="flex items-center justify-between pb-2 border-b border-card-border">
                        <div>
                            <h2 class="text-xs font-bold font-heading uppercase tracking-wider text-brand-950">Baris Template</h2>
                            <p class="text-[11px] text-slate-500">Akun dan aturan perhitungan baris.</p>
                        </div>
                        <button type="button" id="add-line" class="btn-secondary text-xs font-medium">+ Tambah Baris</button>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-card-border">
                        <table class="table-fin min-w-[640px]">
                            <thead>
                                <tr>
                                    <th class="w-10 text-center font-heading">#</th>
                                    <th class="font-heading">Akun</th>
                                    <th class="w-28 font-heading">Sisi</th>
                                    <th class="w-32 font-heading">Tipe Nilai</th>
                                    <th class="text-right w-40 font-heading">Nilai</th>
                                    <th class="w-12 text-center font-heading"></th>
                                </tr>
                            </thead>
                            <tbody id="lines-body"></tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-end pt-3 border-t border-card-border">
                        <button type="submit" class="btn-primary">Simpan Template</button>
                    </div>
                </div>
            </form>
        </x-form-modal>

        <script>
            window.templateAccounts = {!! json_encode($accounts->mapWithKeys(fn ($a) => [$a->id => $a->code . ' - ' . $a->name])) !!};
            window.templateExistingLines = [];
        </script>
        <script src="{{ asset('js/template-form.js') }}" defer></script>
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
