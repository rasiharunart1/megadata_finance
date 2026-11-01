<x-app-layout title="Manajemen User">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-[#1E293B]">Manajemen User</h2>
                <p class="text-sm text-[#64748B]">Kelola akun karyawan dan hak aksesnya.</p>
            </div>
            @if (auth()->user()->role === 'super_admin')
                <button type="button" x-data @click="$dispatch('open-modal', 'create-user')" class="btn-primary">+ User Baru</button>
            @endif
        </div>

        <div class="card">
            <form method="GET" action="{{ route('users.index') }}" class="sheet-toolbar">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / email..." class="input !w-64">
                <select name="role" class="input !w-40">
                    <option value="">Semua Role</option>
                    <option value="super_admin" @selected(request('role') === 'super_admin')>Super Admin</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="operator" @selected(request('role') === 'operator')>Operator</option>
                </select>
                <button type="submit" class="btn-secondary">Filter</button>
            </form>

            <div class="overflow-x-auto">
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
                            <tr>
                                <td class="rownum"><input type="checkbox" name="ids[]" value="{{ $user->id }}" form="bulk-form"></td>
                                <td class="rownum">{{ $users->firstItem() + $loop->index }}</td>
                                <td class="font-medium">{{ $user->name }}</td>
                                <td class="text-[#64748B]">{{ $user->email }}</td>
                                <td><span class="badge-adjustment">{{ $user->roleLabel() }}</span></td>
                                <td>
                                    @if ($user->is_active)
                                        <span class="badge-approved">Aktif</span>
                                    @else
                                        <span class="badge-rejected">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('users.edit', $user) }}" class="btn-secondary !px-2 !py-1 text-xs">Edit</a>
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" class="inline"
                                          onsubmit="return confirm('Hapus user {{ $user->name }}? Tindakan ini tidak dapat dibatalkan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger !px-2 !py-1 text-xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-[#64748B] py-8">Tidak ada user ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sheet-statusbar">
                <span>{{ $users->total() }} user</span>
                <span>Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }}</span>
            </div>
            <div class="mt-4">
                {{ $users->links() }}
            </div>
        </div>
    </div>

    @if (auth()->user()->role === 'super_admin')
        @include('partials.bulk-bar', [
            'slot' => new Illuminate\Support\HtmlString(
                '<button type="button" onclick="bulkSubmit(\''.route('users.bulk-update').'?action=activate\', \'Aktifkan semua user yang dipilih?\')" class="btn-success !px-3 !py-1.5 text-[12px]">Aktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('users.bulk-update').'?action=deactivate\', \'Nonaktifkan semua user yang dipilih?\')" class="btn-secondary !px-3 !py-1.5 text-[12px]">Nonaktifkan</button>'
                .'<button type="button" onclick="bulkSubmit(\''.route('users.bulk-destroy').'\', \'Hapus user yang dipilih? Tindakan ini tidak dapat dibatalkan.\', \'DELETE\')" class="btn-danger !px-3 !py-1.5 text-[12px]">Hapus</button>'
            ),
        ])
    @endif

    @if (auth()->user()->role === 'super_admin')
        <x-form-modal name="create-user" title="User Baru" maxWidth="2xl">
            <div class="flex justify-end mb-2">
                <button type="button" id="bulk-toggle" class="btn-secondary">Bulk (Paste dari Excel)</button>
            </div>
            <div id="single-form" class="card">
                <form method="POST" action="{{ route('users.store') }}" data-ajax class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="label">Nama Lengkap</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input">
                    </div>

                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input">
                    </div>

                    <div>
                        <label for="password" class="label">Password</label>
                        <input id="password" type="password" name="password" required class="input">
                    </div>

                    <div>
                        <label for="password_confirmation" class="label">Konfirmasi Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required class="input">
                    </div>

                    <div>
                        <label for="role" class="label">Role</label>
                        <select id="role" name="role" required class="input">
                            <option value="operator" @selected(old('role') === 'operator')>Operator ? input jurnal & data</option>
                            <option value="admin" @selected(old('role') === 'admin')>Admin ? approval & laporan</option>
                            <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin ? akses penuh</option>
                        </select>
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-sm text-[#1E293B] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-[#E2E8F0] text-brand-600 focus:ring-brand-500">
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
            ])
        </x-form-modal>

        <script>
            window.bulkConfig = {
                url: '{{ route('users.bulk') }}',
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
