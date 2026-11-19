<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccountSecurityService;
use App\Services\PlanLimitService;
use App\Services\TwoFactorService;
use App\Support\BulkParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    use HandlesBulkActions;

    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->input('search'), fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('email', 'ilike', "%{$search}%")))
            ->when($request->input('role'), fn ($q, $role) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'tenants' => $this->tenantOptions(),
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'tenants' => $this->tenantOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:admin,owner'],
            'is_active' => ['boolean'],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
        ]);

        if (! $request->user()->canAssignRole($validated['role'])) {
            $message = 'Anda tidak boleh menetapkan role tersebut.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return redirect()->route('users.create')->with('error', $message);
        }

        if (! app(PlanLimitService::class)->canAddUser()) {
            $message = 'Limit pengguna paket sudah tercapai. Upgrade paket untuk menambah user.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return redirect()->route('users.create')->with('error', $message);
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? false,
            'email_verified_at' => now(),
            'tenant_id' => $validated['tenant_id'],
        ];

        $user = User::create($data);
        $user->forceFill(['must_change_password' => true])->save();

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['name' => $user->name, 'email' => $user->email, 'role' => $user->role])
            ->log("Membuat user {$user->email}");

        $redirect = redirect()->route('users.index')->with('success', 'User berhasil dibuat.');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'User berhasil dibuat.', 'redirect' => route('users.index')]);
        }

        return $redirect;
    }

    /**
     * Bulk create user dari teks paste Excel.
     * Format kolom: nama \t email \t role \t password (opsional, default Megadata#2025)
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'data' => ['required', 'string'],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
        ]);

        $rows = BulkParser::skipHeader(BulkParser::parse((string) $validated['data']));

        if (count($rows) === 0) {
            return response()->json(['ok' => false, 'errors' => [['row' => 0, 'message' => 'Tidak ada baris data yang terbaca.']]], 422);
        }

        $errors = [];
        $valid = [];
        $seenEmails = [];

        foreach ($rows as $i => $cols) {
            $row = $i + 1;
            $name = $cols[0] ?? '';
            $email = mb_strtolower(trim($cols[1] ?? ''));
            $role = mb_strtolower(trim($cols[2] ?? ''));
            $password = $cols[3] ?? '';

            if ($name === '' || $email === '') {
                $errors[] = ['row' => $row, 'message' => 'Nama dan email wajib diisi.'];

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = ['row' => $row, 'message' => "Email '{$email}' tidak valid."];

                continue;
            }

            if (! in_array($role, ['admin', 'owner'])) {
                $errors[] = ['row' => $row, 'message' => "Role '{$role}' tidak dikenal. Gunakan: admin atau owner."];

                continue;
            }

            if (isset($seenEmails[$email]) || User::where('email', $email)->exists()) {
                $errors[] = ['row' => $row, 'message' => "Email '{$email}' sudah ada (duplikat)."];

                continue;
            }
            $seenEmails[$email] = true;

            if ($password !== '' && strlen($password) < 8) {
                $errors[] = ['row' => $row, 'message' => 'Password minimal 8 karakter.'];

                continue;
            }

            $valid[] = [
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password !== '' ? $password : 'Megadata#2025',
            ];
        }

        if (count($errors) > 0) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $limitService = app(PlanLimitService::class);
        $tenant = Tenant::find($validated['tenant_id']);
        if ($tenant !== null) {
            $usage = $limitService->userUsage($tenant);
            if ($usage['max'] !== null && count($valid) > $usage['remaining']) {
                $errors[] = ['row' => 0, 'message' => 'Limit pengguna paket tercapai (maks '.$usage['max'].', tersisa '.$usage['remaining'].'). Anda mencoba menambah '.count($valid).' user.'];

                return response()->json(['ok' => false, 'errors' => $errors], 422);
            }
        }

        $created = DB::transaction(function () use ($valid, $request, $validated) {
            $count = 0;
            foreach ($valid as $v) {
                $user = User::create([
                    'name' => $v['name'],
                    'email' => $v['email'],
                    'password' => Hash::make($v['password']),
                    'role' => $v['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'tenant_id' => $validated['tenant_id'],
                ]);
                $user->forceFill(['must_change_password' => true])->save();

                activity('user')
                    ->performedOn($user)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $user->name, 'email' => $user->email, 'role' => $user->role])
                    ->log("Bulk input: membuat user {$user->email}");

                $count++;
            }

            return $count;
        });

        redirect()->route('users.index')->with('success', "Bulk input {$created} user berhasil.");

        return response()->json(['ok' => true, 'created' => $created, 'redirect' => route('users.index')]);
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'tenants' => $this->tenantOptions(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,owner'],
            'is_active' => ['boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
        ]);

        // Guard: hanya boleh mengelola user yang boleh dikelola
        if (! $request->user()->canManage($user)) {
            return redirect()->route('users.index')->with('error', 'Anda tidak berwenang mengubah user tersebut.');
        }

        // Guard: tidak boleh menetapkan role di atas kewenangan sendiri
        if (! $request->user()->canAssignRole($validated['role'])) {
            return redirect()->route('users.edit', $user)->with('error', 'Anda tidak boleh menetapkan role tersebut.');
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? false,
        ];

        $passwordSetByAdmin = ! empty($validated['password']);
        if ($passwordSetByAdmin) {
            $data['password'] = Hash::make($validated['password']);
        }

        $data['tenant_id'] = $validated['tenant_id'];

        // Guard: cannot deactivate self
        if ($user->id === $request->user()->id && ! $data['is_active']) {
            return redirect()->route('users.edit', $user)->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        // Guard: admin aktif terakhir di tenant tidak boleh di-demote/di-nonaktifkan
        if ($user->role === 'admin' && ($data['role'] !== 'admin' || ! $data['is_active'])
            && $this->activeAdminCount($user) === 0) {
            return redirect()->route('users.edit', $user)->with('error', 'Tidak dapat mengubah admin terakhir yang aktif di tenant ini. Tambahkan admin lain terlebih dahulu.');
        }

        $user->update($data);

        if ($passwordSetByAdmin && $user->id !== $request->user()->id) {
            $user->forceFill(['must_change_password' => true, 'password_changed_at' => null])->save();
            app(AccountSecurityService::class)->revokeAccess($user);
        }

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'is_active' => $user->is_active, 'password_diatur_admin' => $passwordSetByAdmin])
            ->log("Memperbarui user {$user->email}");

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Bantuan akun (khusus Super Admin): administrator TIDAK pernah melihat password. Ia hanya bisa mengganti
     * password dengan password sementara (tampil sekali, wajib diganti user), mengirim tautan reset, atau mereset 2FA.
     */
    public function resetPassword(Request $request, User $user, AccountSecurityService $security): RedirectResponse
    {
        if ($blocked = $this->guardAccountHelp($request, $user)) {
            return $blocked;
        }

        $temporary = $security->resetWithTemporaryPassword($user);

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['email' => $user->email, 'metode' => 'password sementara'])
            ->log("Mereset password user {$user->email}");

        return redirect()->route('users.edit', $user)
            ->with('temporary_password', $temporary)
            ->with('success', 'Password direset. Berikan password sementara ke user lewat jalur aman; user wajib menggantinya saat login.');
    }

    public function sendResetLink(Request $request, User $user): RedirectResponse
    {
        if ($blocked = $this->guardAccountHelp($request, $user)) {
            return $blocked;
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['email' => $user->email, 'status' => $status])
            ->log("Mengirim tautan reset password ke {$user->email}");

        return redirect()->route('users.edit', $user)->with(
            $status === Password::RESET_LINK_SENT ? 'success' : 'error',
            $status === Password::RESET_LINK_SENT
                ? 'Tautan reset password dikirim ke email user (berlaku 60 menit).'
                : 'Tautan belum bisa dikirim: '.__($status),
        );
    }

    public function resetTwoFactor(Request $request, User $user, TwoFactorService $twoFactor): RedirectResponse
    {
        if ($blocked = $this->guardAccountHelp($request, $user)) {
            return $blocked;
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('users.edit', $user)->with('error', 'User ini belum mengaktifkan 2FA.');
        }

        $twoFactor->disable($user);

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['email' => $user->email])
            ->log("Mereset 2FA user {$user->email}");

        return redirect()->route('users.edit', $user)->with('success', '2FA user direset. Bila role-nya wajib 2FA, user diminta mengatur ulang saat login berikutnya.');
    }

    private function guardAccountHelp(Request $request, User $user): ?RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('users.edit', $user)->with('error', 'Untuk akun sendiri gunakan halaman Profil dan Keamanan Akun.');
        }

        if (! $request->user()->canManage($user)) {
            return redirect()->route('users.index')->with('error', 'Anda tidak berwenang mengelola user tersebut.');
        }

        return null;
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if (! $request->user()->canManage($user)) {
            return redirect()->route('users.index')->with('error', 'Anda tidak berwenang menghapus user tersebut.');
        }

        // Guard: admin aktif terakhir di tenant tidak boleh dihapus
        if ($user->role === 'admin' && $user->is_active && $this->activeAdminCount($user) === 0) {
            return redirect()->route('users.index')->with('error', 'Tidak dapat menghapus admin terakhir yang aktif di tenant ini. Tambahkan admin lain terlebih dahulu.');
        }

        $name = $user->name;
        $email = $user->email;
        $role = $user->role;

        $user->delete();

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['name' => $name, 'email' => $email, 'role' => $role])
            ->log("Menghapus user {$email}");

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }

    private function activeAdminCount(User $user): int
    {
        return User::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count();
    }

    /**
     * Daftar tenant untuk dropdown pemilih tenant. Hanya relevan untuk
     * super admin SaaS (platform mode) yang membuat/mengelola user lintas
     * tenant. Role lain tidak butuh memilih tenant — otomatis mengikuti
     * tenant mereka sendiri.
     */
    private function tenantOptions(): ?Collection
    {
        if (! auth()->user()?->isSuperAdmin()) {
            return null;
        }

        return Tenant::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk activate/deactivate user dengan guard yang sama dengan update
     * tunggal: tidak boleh menonaktifkan diri sendiri, user yang tidak
     * bisa dikelola, atau admin aktif terakhir di tenant.
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer'],
            'action' => ['required', 'in:activate,deactivate'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $activate = $validated['action'] === 'activate';

        [$updated, $skipped] = DB::transaction(function () use ($ids, $activate, $request) {
            $updated = 0;
            $skipped = 0;
            $users = User::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($users as $user) {
                if (! $activate) {
                    if ($user->id === $request->user()->id) {
                        $skipped++;

                        continue;
                    }
                    if (! $request->user()->canManage($user)) {
                        $skipped++;

                        continue;
                    }
                    if ($user->role === 'admin' && $user->is_active && $this->activeAdminCount($user) === 0) {
                        $skipped++;

                        continue;
                    }
                }

                $user->update(['is_active' => $activate]);

                activity('user')
                    ->performedOn($user)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $user->name, 'is_active' => $activate])
                    ->log($activate ? "Mengaktifkan user {$user->name}" : "Menonaktifkan user {$user->name}");

                $updated++;
            }

            return [$updated, $skipped];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} user {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (akun sendiri / tidak berwenang / admin terakhir).";
        }

        return redirect()->route('users.index')->with('success', $message);
    }

    /**
     * Bulk hapus user dengan guard destroy tunggal: akun sendiri,
     * canManage, dan admin aktif terakhir.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $this->validateBulkIds($request);

        [$deleted, $skipped] = DB::transaction(function () use ($ids, $request) {
            $deleted = 0;
            $skipped = 0;
            $users = User::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($users as $user) {
                if ($user->id === $request->user()->id) {
                    $skipped++;

                    continue;
                }
                if (! $request->user()->canManage($user)) {
                    $skipped++;

                    continue;
                }
                if ($user->role === 'admin' && $user->is_active && $this->activeAdminCount($user) === 0) {
                    $skipped++;

                    continue;
                }

                activity('user')
                    ->performedOn($user)
                    ->causedBy($request->user())
                    ->withProperties(['name' => $user->name])
                    ->log("Menghapus user {$user->name}");

                $user->delete();
                $deleted++;
            }

            return [$deleted, $skipped];
        });

        $message = "Bulk hapus: {$deleted} user dihapus.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (akun sendiri / tidak berwenang / admin terakhir).";
        }

        return redirect()->route('users.index')->with('success', $message);
    }
}
