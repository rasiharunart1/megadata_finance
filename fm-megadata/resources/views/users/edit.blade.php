<x-app-layout title="Edit User">
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Edit User</h2>
                <p class="text-sm text-slate-500 font-mono">{{ $user->email }}</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn-secondary">Kembali</a>
        </div>

        <div class="card p-5 sm:p-6">
            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="input {{ $errors->has('name') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="input font-mono {{ $errors->has('email') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="label">Password Baru <span class="text-slate-400 font-normal text-xs">(kosongkan jika tidak diganti)</span></label>
                    <input id="password" type="password" name="password" class="input {{ $errors->has('password') ? 'border-rose-500 focus:ring-rose-500' : '' }}">
                    @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="input">
                </div>

                <div>
                    <label for="role" class="label">Role</label>
                    <select id="role" name="role" required class="input">
                        <option value="owner" @selected(old('role', $user->role) === 'owner')>Owner — hanya lihat (view only)</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin — approval &amp; laporan</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                @include('partials.tenant-select', ['selectedTenantId' => old('tenant_id', $user->tenant_id)])

                <div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Akun aktif (bisa login)
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>

        @if (session('temporary_password'))
            <div class="card p-5 sm:p-6 border-l-4 border-amber-500 space-y-2" data-testid="temporary-password">
                <h3 class="text-base font-heading font-semibold text-slate-900">Password sementara</h3>
                <p class="text-sm text-slate-600">Berikan ke user lewat jalur aman. Password ini <strong>hanya tampil sekali</strong> dan tidak disimpan dalam bentuk yang bisa dibaca; user wajib menggantinya saat login.</p>
                <div class="font-mono text-lg tracking-wide select-all rounded-lg border px-3 py-2 bg-surface-light" style="border-color: var(--input-border);">{{ session('temporary_password') }}</div>
            </div>
        @endif

        @if (auth()->user()->isSuperAdmin() && auth()->id() !== $user->id)
            <div class="card p-5 sm:p-6 space-y-4" data-testid="account-help">
                <div>
                    <h3 class="text-base font-heading font-semibold text-slate-900">Bantuan akun</h3>
                    <p class="text-sm text-slate-500">Password user tidak pernah ditampilkan, bahkan untuk Super Admin. Gunakan salah satu cara berikut bila user bermasalah dengan akunnya. Semua tindakan tercatat di log platform.</p>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Email</dt><dd class="font-mono break-all">{{ $user->email }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Login Google</dt><dd>{{ $user->google_id ? 'Terhubung' : 'Belum terhubung' }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">2FA</dt><dd>{{ $user->hasTwoFactorEnabled() ? 'Aktif' : 'Belum aktif' }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Password diganti</dt><dd>{{ $user->password_changed_at?->format('d/m/Y H:i') ?? ($user->must_change_password ? 'Menunggu diganti user' : '-') }}</dd></div>
                </dl>

                <div class="flex flex-wrap gap-2 border-t pt-4" style="border-color: var(--divider);">
                    <form method="POST" action="{{ route('users.reset-password', $user) }}" onsubmit="return confirm('Reset password {{ addslashes($user->email) }}? Semua sesi dan token API user akan dicabut.')">
                        @csrf
                        <button type="submit" class="btn-secondary">Reset password (sementara)</button>
                    </form>
                    <form method="POST" action="{{ route('users.password-link', $user) }}">
                        @csrf
                        <button type="submit" class="btn-secondary">Kirim tautan reset ke email</button>
                    </form>
                    @if ($user->hasTwoFactorEnabled())
                        <form method="POST" action="{{ route('users.reset-two-factor', $user) }}" onsubmit="return confirm('Reset 2FA {{ addslashes($user->email) }}?')">
                            @csrf
                            <button type="submit" class="btn-danger">Reset 2FA</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
