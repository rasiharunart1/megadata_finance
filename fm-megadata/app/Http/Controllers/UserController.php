<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesBulkActions;
use App\Models\User;
use App\Support\BulkParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:super_admin,admin,operator'],
            'is_active' => ['boolean'],
        ]);

        if (! $request->user()->canAssignRole($validated['role'])) {
            $message = 'Anda tidak boleh menetapkan role tersebut.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }
            return redirect()->route('users.create')->with('error', $message);
        }

        if (! app(\App\Services\PlanLimitService::class)->canAddUser()) {
            $message = 'Limit pengguna paket sudah tercapai. Upgrade paket untuk menambah user.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }
            return redirect()->route('users.create')->with('error', $message);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? false,
            'email_verified_at' => now(),
        ]);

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
        $rows = BulkParser::skipHeader(BulkParser::parse((string) $request->input('data', '')));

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

            if (! in_array($role, ['super_admin', 'admin', 'operator'])) {
                $errors[] = ['row' => $row, 'message' => "Role '{$role}' tidak dikenal. Gunakan: super_admin, admin, atau operator."];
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

        $limitService = app(\App\Services\PlanLimitService::class);
        $tenant = \App\Support\TenantContext::tenant();
        if ($tenant !== null) {
            $usage = $limitService->userUsage($tenant);
            if ($usage['max'] !== null && count($valid) > $usage['remaining']) {
                $errors[] = ['row' => 0, 'message' => 'Limit pengguna paket tercapai (maks '.$usage['max'].', tersisa '.$usage['remaining'].'). Anda mencoba menambah '.count($valid).' user.'];
                return response()->json(['ok' => false, 'errors' => $errors], 422);
            }
        }

        $created = DB::transaction(function () use ($valid, $request) {
            $count = 0;
            foreach ($valid as $v) {
                $user = User::create([
                    'name' => $v['name'],
                    'email' => $v['email'],
                    'password' => Hash::make($v['password']),
                    'role' => $v['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);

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
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:super_admin,admin,operator'],
            'is_active' => ['boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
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

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        // Guard: cannot deactivate self
        if ($user->id === $request->user()->id && ! $data['is_active']) {
            return redirect()->route('users.edit', $user)->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        // Guard: super admin aktif terakhir di tenant tidak boleh di-demote/di-nonaktifkan
        if ($user->role === 'super_admin' && ($data['role'] !== 'super_admin' || ! $data['is_active'])
            && $this->activeSuperAdminCount($user) === 0) {
            return redirect()->route('users.edit', $user)->with('error', 'Tidak dapat mengubah super admin terakhir yang aktif di tenant ini. Tambahkan super admin lain terlebih dahulu.');
        }

        $user->update($data);

        activity('user')
            ->performedOn($user)
            ->causedBy($request->user())
            ->withProperties(['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'is_active' => $user->is_active])
            ->log("Memperbarui user {$user->email}");

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if (! $request->user()->canManage($user)) {
            return redirect()->route('users.index')->with('error', 'Anda tidak berwenang menghapus user tersebut.');
        }

        // Guard: super admin aktif terakhir di tenant tidak boleh dihapus
        if ($user->role === 'super_admin' && $user->is_active && $this->activeSuperAdminCount($user) === 0) {
            return redirect()->route('users.index')->with('error', 'Tidak dapat menghapus super admin terakhir yang aktif di tenant ini. Tambahkan super admin lain terlebih dahulu.');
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

    private function activeSuperAdminCount(User $user): int
    {
        return User::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('role', 'super_admin')
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count();
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk activate/deactivate user dengan guard yang sama dengan update
     * tunggal: tidak boleh menonaktifkan diri sendiri, user yang tidak
     * bisa dikelola, atau super admin aktif terakhir di tenant.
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
                    if ($user->role === 'super_admin' && $user->is_active && $this->activeSuperAdminCount($user) === 0) {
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
            $message .= " {$skipped} dilewati (akun sendiri / tidak berwenang / super admin terakhir).";
        }

        return redirect()->route('users.index')->with('success', $message);
    }

    /**
     * Bulk hapus user dengan guard destroy tunggal: akun sendiri,
     * canManage, dan super admin aktif terakhir.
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
                if ($user->role === 'super_admin' && $user->is_active && $this->activeSuperAdminCount($user) === 0) {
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
            $message .= " {$skipped} dilewati (akun sendiri / tidak berwenang / super admin terakhir).";
        }

        return redirect()->route('users.index')->with('success', $message);
    }
}
