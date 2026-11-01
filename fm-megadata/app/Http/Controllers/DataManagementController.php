<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\TenantBackupService;
use App\Services\TenantResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Data management tenant-side (super admin):
 * reset data tenant sendiri dengan backup wajib + daftar backup.
 */
class DataManagementController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = Tenant::findOrFail($request->user()->tenant_id);

        $backups = app(TenantBackupService::class)->list($tenant);

        $stats = [
            'accounts' => \DB::table('accounts')->where('tenant_id', $tenant->id)->count(),
            'journals' => \DB::table('journals')->where('tenant_id', $tenant->id)->count(),
            'journal_lines' => \DB::table('journal_lines')->where('tenant_id', $tenant->id)->count(),
            'assets' => \DB::table('assets')->where('tenant_id', $tenant->id)->count(),
            'vendors' => \DB::table('vendors')->where('tenant_id', $tenant->id)->count(),
            'users' => \DB::table('users')->where('tenant_id', $tenant->id)->count(),
        ];

        return view('data-management.index', compact('tenant', 'backups', 'stats'));
    }

    /**
     * Safe reset tenant sendiri: backup wajib dulu, wipe, re-seed,
     * lalu super admin baru dari form (user lama ikut terhapus).
     */
    public function reset(Request $request): RedirectResponse
    {
        $tenant = Tenant::findOrFail($request->user()->tenant_id);
        $name = $tenant->name;

        $validated = $request->validate([
            'confirm_name' => ['required', 'string', function ($attribute, $value, $fail) use ($name) {
                if (trim($value) !== $name) {
                    $fail('Ketik nama tenant persis untuk konfirmasi reset.');
                }
            }],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:8'],
        ]);

        $result = app(TenantResetService::class)->reset(
            $tenant,
            [
                'admin_name' => $validated['admin_name'],
                'admin_email' => $validated['admin_email'],
                'admin_password' => $validated['admin_password'],
            ],
            $request->user()
        );

        // User yang reset ikut terhapus — logout paksa supaya tidak
        // stuck dengan session user yang sudah tidak ada.
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', "Tenant {$name} berhasil direset. Backup tersimpan: {$result['backup']['filename']}. Silakan login dengan akun super admin baru.");
    }

    public function downloadBackup(Request $request, string $filename)
    {
        $tenant = Tenant::findOrFail($request->user()->tenant_id);

        $path = app(TenantBackupService::class)->path($tenant, $filename);

        activity('platform')
            ->performedOn($tenant)
            ->causedBy($request->user())
            ->withProperties(['filename' => $filename, 'tenant' => $tenant->name])
            ->log("Mengunduh backup tenant {$tenant->name} ({$filename})");

        return response()->download($path, "backup-{$tenant->slug}-{$filename}");
    }
}
