<x-app-layout :title="'Template Jurnal'">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-brand-950">Template Jurnal</h1>
                <p class="text-sm text-slate-500 mt-1">Pola jurnal yang sering dipakai. Operator tinggal pilih template + isi nominal.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-template')" class="btn-primary">+ Template Baru</button>
            @endif
        </div>

        @if (session('success'))
            <div class="card border-l-4 border-emerald-500 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        <div class="card">
            <div class="overflow-x-auto">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua template"></th>
                        <th class="rownum">#</th>
                        <th>Nama Template</th>
                        <th>Deskripsi</th>
                        <th class="num">Baris</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $template->id }}" form="bulk-form"></td>
                            <td class="rownum">{{ $templates->firstItem() + $loop->index }}</td>
                            <td class="font-medium">{{ $template->name }}</td>
                            <td class="max-w-md truncate text-slate-500">{{ $template->description ?? '-' }}</td>
                            <td class="num">{{ $template->lines_count }}</td>
                            <td>
                                <span class="{{ $template->is_active ? 'badge-approved' : 'badge-draft' }}">{{ $template->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="text-right space-x-3">
                                <a href="{{ route('journal-templates.edit', $template) }}" class="text-brand-600 hover:underline text-sm">Edit</a>
                                @if ($template->is_active)
                                    <form method="POST" action="{{ route('journal-templates.destroy', $template) }}" class="inline" onsubmit="return confirm('Hapus permanen template {{ $template->name }}? Baris template ikut terhapus dan tindakan ini tidak dapat dibatalkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline text-sm">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-400 py-8">Belum ada template. Buat template untuk transaksi yang sering diulang.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $templates->total() }} template</span>
                <span>Halaman {{ $templates->currentPage() }} dari {{ $templates->lastPage() }}</span>
            </div>
            {{ $templates->links() }}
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
        <x-form-modal name="create-template" title="Template Jurnal Baru" maxWidth="4xl">
            <form method="POST" action="{{ route('journal-templates.store') }}" data-ajax>
                @csrf

                <div class="card space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="name">Nama Template</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" class="input" required placeholder="Contoh: Tagihan Upstream + PPN">
                        </div>
                        <div>
                            <label class="label" for="description">Deskripsi</label>
                            <input id="description" name="description" type="text" value="{{ old('description') }}" class="input" placeholder="Kapan template ini dipakai">
                        </div>
                    </div>
                </div>

                <div class="card space-y-4 mt-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-brand-950">Baris Template</h2>
                        <button type="button" id="add-line" class="btn-secondary text-sm">+ Baris</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-fin">
                            <thead>
                                <tr>
                                    <th class="w-8">#</th>
                                    <th>Akun</th>
                                    <th>Sisi</th>
                                    <th>Tipe Nilai</th>
                                    <th class="text-right w-40">Nilai</th>
                                    <th class="w-12"></th>
                                </tr>
                            </thead>
                            <tbody id="lines-body"></tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-end">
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
