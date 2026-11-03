<x-app-layout title="Manajemen User">
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Manajemen User</h2>
                <p class="text-sm text-slate-500">Kelola akun pengguna, hak akses, dan otorisasi sistem.</p>
            </div>
            @if (auth()->user()->isMasterAdmin())
                <button type="button" x-data @click="$dispatch('open-modal', 'create-user')" class="btn-primary">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    User Baru
                </button>
            @endif
        </div>

        <div class="card p-0 overflow-hidden">
            <form method="GET" action="{{ route('users.index') }}" class="sheet-toolbar p-3 bg-slate-50/70 border-b border-slate-200">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / email..." class="input !w-64">
                <select name="role" class="input !w-40">
                    <option value="">Semua Role</option>
                    <option value="super_admin" @selected(request('role') === 'super_admin')>Super Admin</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="operator" @selected(request('role') === 'operator')>Operator</option>
                </select>
                <button type="submit" class="btn-secondary text-xs">Filter</button>
            </form>

            <div class="sheet-scroll">
                <table class="table-fin">
                    <thead>
                        <tr>
                            <th class="rownum"><input type="checkbox" id="bulk-select-all" onclick="bulkToggleAll(this)" aria-label="Pilih semua user"></th>
                            <th class="rownum">#</th>
                            <th class="text-left">Nama</th>
                            <th class="text-left">Email</th>
                            <th class="text-left">Role</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $user->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $users->firstItem() + $loop->index }}</td>
                                <td class="font-medium text-slate-900">{{ $user->name }}</td>
                                <td class="text-slate-500 font-mono text-xs">{{ $user->email }}</td>
                                <td><span class="badge-adjustment">{{ $user->roleLabel() }}</span></td>
                                <td>
                                    @if ($user->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('users.edit', $user) }}" class="btn-secondary !px-2.5 !py-1 text-xs">Edit</a>
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" class="inline"
                                              onsubmit="return confirm('Hapus user {{ $user->name }}? Tindakan ini tidak dapat dibatalkan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger !px-2.5 !py-1 text-xs">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-slate-400 py-10">Tidak ada user ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $users->total() }} user</span>
                <span>Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }}</span>
            </div>
            @if ($users->hasPages())
                <div class="p-3 border-t border-slate-200 bg-slate-50/50">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>

    @if (auth()->user()->isMasterAdmin())
        @include('partials.bulk-bar', [
            'slot' => new Illuminate\Support\HtmlString(
                '<button type="button" onclick="bulkSubmit(\''.route('users.bulk-update').'?action=activate\', \'Aktifkan semua user yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('users.bulk-update').'?action=deactivate\', \'Nonaktifkan semua user yang dipilih?\')" class="btn-secondary !px-3 !py-1.5 text-[12px]">Nonaktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('users.bulk-destroy').'\', \'Hapus user yang dipilih? Tindakan ini tidak dapat dibatalkan.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
            ),
        ])
    @endif

    @if (auth()->user()->isMasterAdmin())
        <x-form-modal name="create-user" title="User Baru" maxWidth="3xl">
            <div class="flex justify-end mb-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="space-y-4">
                <form method="POST" action="{{ route('users.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="label">Nama Lengkap</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input" placeholder="mis. Budi Santoso">
                        </div>

                        <div>
                            <label for="email" class="label">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input font-mono" placeholder="user@megadata.net.id">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="label">Password</label>
                            <input id="password" type="password" name="password" required class="input">
                        </div>

                        <div>
                            <label for="password_confirmation" class="label">Konfirmasi Password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required class="input">
                        </div>
                    </div>

                    <div>
                        <label for="role" class="label">Role</label>
                        <select id="role" name="role" required class="input">
                            <option value="operator" @selected(old('role') === 'operator')>Operator — input jurnal &amp; data</option>
                            <option value="admin" @selected(old('role') === 'admin')>Admin — approval &amp; laporan</option>
                            <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin — akses penuh</option>
                        </select>
                    </div>

                    @include('partials.tenant-select', ['selectedTenantId' => old('tenant_id')])

                    <div>
                        <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Akun aktif (bisa login)
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

            @include('partials.bulk-panel', [
                'bulkColumns' => ['Nama', 'Email', 'Role', 'Password (ops.)'],
                'bulkExample' => "Budi Santoso\tbudi@megadata.local\toperator\nSari Dewi\tsari@megadata.local\tadmin\tSariKuat#2025",
                'bulkHint' => 'Paste baris dari Excel: nama, email, role (super_admin/admin/operator), password opsional (min 8 karakter; default Megadata#2025 — wajib diganti user saat login pertama). Kolom dipisah TAB.',
                'bulkTenants' => $tenants,
                'bulkSelectedTenantId' => old('tenant_id'),
            ])
        </x-form-modal>

        <script>
            window.bulkConfig = {
                url: '{{ route('users.bulk') }}',
                tenantSelectId: 'bulk_tenant_id',
                example: "Budi Santoso\tbudi@megadata.local\toperator\nSari Dewi\tsari@megadata.local\tadmin\tSariKuat#2025",
                columns: [
                    { label: 'Nama', type: 'text', required: true },
                    { label: 'Email', type: 'text', required: true },
                    { label: 'Role', type: 'select', required: true, options: ['super_admin', 'admin', 'operator'] },
                    { label: 'Password', type: 'text', required: false }
                ]
            };
        </script>
        <script src="{{ asset('js/bulk-form.js') }}" defer></script>
        <script src="{{ asset('js/modal-form.js') }}" defer></script>
    @endif
</x-app-layout>
