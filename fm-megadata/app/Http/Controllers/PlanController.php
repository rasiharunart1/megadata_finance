<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD paket langganan (khusus super admin). Batas paket ditegakkan oleh PlanLimitService;
 * harga hanya informasi (belum ada penagihan).
 */
class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::withCount('tenants')->orderBy('price_monthly')->orderBy('name')->get();

        return view('platform.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('platform.plans.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = Plan::create($this->validated($request));

        activity('platform')
            ->performedOn($plan)
            ->withProperties(['attributes' => $plan->only($this->loggedFields())])
            ->log('Paket dibuat: '.$plan->name);

        return redirect()->route('platform.plans.index')->with('success', "Paket {$plan->name} berhasil dibuat.");
    }

    public function edit(Plan $plan): View
    {
        $plan->loadCount('tenants');

        return view('platform.plans.edit', compact('plan'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $old = $plan->only($this->loggedFields());
        $plan->update($this->validated($request, $plan));

        activity('platform')
            ->performedOn($plan)
            ->withProperties(['old' => $old, 'attributes' => $plan->only($this->loggedFields())])
            ->log('Paket diperbarui: '.$plan->name);

        return redirect()->route('platform.plans.index')->with('success', "Paket {$plan->name} berhasil diperbarui.");
    }

    public function toggle(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        $status = $plan->is_active ? 'diaktifkan' : 'dinonaktifkan';

        activity('platform')
            ->performedOn($plan)
            ->log("Paket {$status}: {$plan->name}");

        return redirect()->route('platform.plans.index')->with('success', "Paket {$plan->name} {$status}.");
    }

    /**
     * Hapus paket. Paket yang masih dipakai perusahaan tidak boleh dihapus (FK tenants.plan_id
     * akan menjadi NULL = tanpa batas); nonaktifkan saja paket itu.
     */
    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->isDefault()) {
            return back()->with('error', "Paket {$plan->name} adalah paket bawaan untuk perusahaan baru dan tidak bisa dihapus. Ubah batas atau harganya saja.");
        }

        $used = $plan->tenants()->count();
        if ($used > 0) {
            return back()->with('error', "Paket {$plan->name} masih dipakai {$used} perusahaan. Pindahkan perusahaan ke paket lain atau nonaktifkan paket ini.");
        }

        $name = $plan->name;
        $snapshot = $plan->only($this->loggedFields());
        $plan->delete();

        activity('platform')
            ->withProperties(['old' => $snapshot])
            ->log('Paket dihapus: '.$name);

        return redirect()->route('platform.plans.index')->with('success', "Paket {$name} dihapus.");
    }

    /**
     * @return array{name: string, slug: string, description: ?string, price_monthly: string, max_users: ?int, max_journals_per_month: ?int, is_active: bool}
     */
    protected function validated(Request $request, ?Plan $plan = null): array
    {
        $request->merge([
            'slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name'))),
        ]);

        // Kode paket bawaan dipakai TenantOnboardingService; jangan sampai berubah.
        if ($plan?->isDefault()) {
            $request->merge(['slug' => Plan::DEFAULT_SLUG]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('plans', 'slug')->ignore($plan?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_monthly' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999999'],
            'max_users' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_journals_per_month' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'slug.unique' => 'Kode paket ini sudah dipakai paket lain.',
            'price_monthly.decimal' => 'Harga maksimal 2 angka desimal.',
        ]);

        // Uang disimpan sebagai string desimal, bukan float.
        $validated['price_monthly'] = (string) $validated['price_monthly'];
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    /** @return list<string> */
    protected function loggedFields(): array
    {
        return ['name', 'slug', 'description', 'price_monthly', 'max_users', 'max_journals_per_month', 'is_active'];
    }
}
