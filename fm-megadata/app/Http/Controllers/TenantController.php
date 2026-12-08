<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Tenant;
use App\Services\PlanLimitService;
use App\Services\TenantBackupService;
use App\Services\TenantOnboardingService;
use App\Services\TenantRegistrationService;
use App\Services\TenantResetService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $tenants = Tenant::with('plan')
            ->withCount([
                'users' => fn ($q) => $q->withoutGlobalScopes(),
                'journals' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->when($request->input('search'), fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('slug', 'ilike', "%{$search}%")))
            ->when($request->input('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->input('status') === 'suspended', fn ($q) => $q->where('is_active', false))
            ->when(in_array($request->input('approval'), array_keys(Tenant::APPROVAL_LABELS), true),
                fn ($q) => $q->where('approval_status', $request->input('approval')))
            // Pendaftaran yang menunggu persetujuan tampil paling atas.
            ->orderByRaw("case when approval_status = 'pending' then 0 else 1 end")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $plans = Plan::where('is_active', true)->orderBy('price_monthly')->get();
        $pendingCount = Tenant::where('approval_status', Tenant::APPROVAL_PENDING)->count();

        return view('platform.tenants.index', compact('tenants', 'plans', 'pendingCount'));
    }

    public function create(): View
    {
        $plans = Plan::where('is_active', true)->orderBy('price_monthly')->get();

        return view('platform.tenants.create', compact('plans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9A-Za-z\- ]+$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:tenants,slug'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8'],
        ]);

        $tenant = app(TenantOnboardingService::class)->createTenant($validated);

        activity('platform')
            ->performedOn($tenant)
            ->withProperties(['tenant_name' => $tenant->name, 'plan' => $tenant->plan?->name])
            ->log('Tenant dibuat: '.$tenant->name);

        return redirect()->route('platform.tenants.index')->with('success', "Tenant {$tenant->name} berhasil dibuat lengkap dengan admin dan periode awal. CoA diisi sendiri oleh perusahaan.");
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load('plan', 'users', 'approver');

        $limitService = app(PlanLimitService::class);

        $usage = [
            'users' => $limitService->userUsage($tenant),
            'journals' => $limitService->journalUsage($tenant),
        ];

        $plans = Plan::where('is_active', true)->orderBy('price_monthly')->get();

        return view('platform.tenants.show', compact('tenant', 'usage', 'plans'));
    }

    public function edit(Tenant $tenant): View
    {
        $plans = Plan::where('is_active', true)->orderBy('price_monthly')->get();

        return view('platform.tenants.edit', compact('tenant', 'plans'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'trial_ends_at' => ['nullable', 'date'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:tenants,slug,'.$tenant->id],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9A-Za-z\- ]+$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $tenant->update($validated);

        activity('platform')
            ->performedOn($tenant)
            ->withProperties(['changes' => $tenant->getChanges()])
            ->log('Tenant diperbarui: '.$tenant->name);

        return redirect()->route('platform.tenants.show', $tenant)->with('success', 'Tenant berhasil diperbarui.');
    }

    public function switch(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->session()->put('tenant_context_id', $tenant->id);

        activity('platform')
            ->performedOn($tenant)
            ->log('Master admin masuk ke tenant: '.$tenant->name);

        return redirect()->route('dashboard')->with('success', "Anda sekarang mengelola {$tenant->name}.");
    }

    public function exit(Request $request): RedirectResponse
    {
        $tenant = TenantContext::tenant();

        $request->session()->forget('tenant_context_id');

        if ($tenant) {
            activity('platform')
                ->performedOn($tenant)
                ->causedBy($request->user())
                ->withProperties(['tenant' => $tenant->name])
                ->log("Keluar dari mode tenant {$tenant->name}");
        }

        return redirect()->route('platform.dashboard')->with('success', 'Kembali ke mode platform.');
    }

    public function suspend(Request $request, Tenant $tenant): RedirectResponse
    {
        $tenant->update(['is_active' => ! $tenant->is_active]);

        $status = $tenant->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        activity('platform')
            ->performedOn($tenant)
            ->log("Tenant {$status}: {$tenant->name}");

        return redirect()->route('platform.tenants.show', $tenant)->with('success', "Tenant {$tenant->name} {$status}.");
    }

    /** Setujui perusahaan yang mendaftar sendiri. Paket boleh diganti saat menyetujui. */
    public function approve(Request $request, Tenant $tenant, TenantRegistrationService $registration): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
        ]);

        if ($tenant->approval_status === Tenant::APPROVAL_APPROVED) {
            return back()->with('error', "{$tenant->name} sudah disetujui.");
        }

        $registration->approve($tenant, $request->user(), isset($validated['plan_id']) ? (int) $validated['plan_id'] : null);

        return redirect()->route('platform.tenants.show', $tenant)
            ->with('success', "{$tenant->name} disetujui. Admin perusahaan sudah diberi tahu lewat email.");
    }

    /** Tandai pembayaran paket diterima: masa coba gratis selesai, fitur terbuka penuh. */
    public function confirmPayment(Request $request, Tenant $tenant, TenantRegistrationService $registration): RedirectResponse
    {
        if ($tenant->trial_ends_at === null) {
            return back()->with('error', "{$tenant->name} tidak sedang dalam masa coba gratis.");
        }

        $registration->confirmPayment($tenant, $request->user(), ['via' => 'manual']);

        return redirect()->route('platform.tenants.show', $tenant)
            ->with('success', "Pembayaran {$tenant->name} dikonfirmasi. Fitur aplikasi terbuka penuh.");
    }

    /** Tolak pendaftaran perusahaan; alasan dikirim ke email pendaftar. */
    public function reject(Request $request, Tenant $tenant, TenantRegistrationService $registration): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], ['reason.required' => 'Tulis alasan penolakan; alasan ini dikirim ke pendaftar.']);

        if ($tenant->approval_status !== Tenant::APPROVAL_PENDING) {
            return back()->with('error', 'Hanya pendaftaran yang menunggu persetujuan yang bisa ditolak.');
        }

        $registration->reject($tenant, $request->user(), $validated['reason']);

        return redirect()->route('platform.tenants.show', $tenant)
            ->with('success', "Pendaftaran {$tenant->name} ditolak. Pendaftar sudah diberi tahu lewat email.");
    }

    // ===== BULK ACTIONS (select / select-all di halaman index) =====

    /**
     * Bulk suspend/activate tenant (semantics sama dengan suspend tunggal).
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer'],
            'action' => ['required', 'in:suspend,activate'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $activate = $validated['action'] === 'activate';

        [$updated, $skipped] = \DB::transaction(function () use ($ids, $activate) {
            $updated = 0;
            $skipped = 0;
            $tenants = Tenant::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($tenants as $tenant) {
                if ($tenant->is_active === $activate) {
                    $skipped++;

                    continue;
                }

                $tenant->update(['is_active' => $activate]);

                $status = $activate ? 'diaktifkan kembali' : 'dinonaktifkan';
                activity('platform')
                    ->performedOn($tenant)
                    ->log("Tenant {$status}: {$tenant->name}");

                $updated++;
            }

            return [$updated, $skipped];
        });

        $verb = $activate ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Bulk update: {$updated} tenant {$verb}.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilewati (status sudah sesuai).";
        }

        return redirect()->route('platform.tenants.index')->with('success', $message);
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $name = $tenant->name;

        $request->validate([
            'confirm_name' => ['required', 'string', function ($attribute, $value, $fail) use ($name) {
                if (trim($value) !== $name) {
                    $fail('Ketik nama tenant persis untuk konfirmasi penghapusan.');
                }
            }],
        ]);

        \DB::transaction(function () use ($tenant) {
            $tenant->delete();
        });

        activity('platform')->log('Tenant dihapus: '.$name);

        return redirect()->route('platform.tenants.index')->with('success', "Tenant {$name} dan seluruh datanya telah dihapus.");
    }

    /**
     * Safe reset: backup wajib dulu, lalu wipe semua data tenant
     * dan re-seed CoA + pajak + template + periode + admin baru.
     */
    public function reset(Request $request, Tenant $tenant): RedirectResponse
    {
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

        return redirect()
            ->route('platform.tenants.show', $tenant)
            ->with('success', "Tenant {$name} berhasil direset. Backup tersimpan: {$result['backup']['filename']}. Login admin baru: {$validated['admin_email']}");
    }

    public function backups(Tenant $tenant): View
    {
        $backups = app(TenantBackupService::class)->list($tenant);

        return view('platform.tenants.backups', compact('tenant', 'backups'));
    }

    public function downloadBackup(Tenant $tenant, string $filename)
    {
        $path = app(TenantBackupService::class)->path($tenant, $filename);

        activity('platform')
            ->performedOn($tenant)
            ->causedBy(request()->user())
            ->withProperties(['filename' => $filename, 'tenant' => $tenant->name])
            ->log("Mengunduh backup tenant {$tenant->name} ({$filename})");

        return response()->download($path, "backup-{$tenant->slug}-{$filename}");
    }
}
