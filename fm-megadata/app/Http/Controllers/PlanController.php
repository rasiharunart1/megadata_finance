<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::withCount('tenants')->orderBy('price_monthly')->get();

        return view('platform.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('platform.plans.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:plans,slug'],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_journals_per_month' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $plan = Plan::create($validated + ['is_active' => true]);

        activity('platform')
            ->performedOn($plan)
            ->log('Paket dibuat: '.$plan->name);

        return redirect()->route('platform.plans.index')->with('success', 'Paket berhasil dibuat.');
    }

    public function edit(Plan $plan): View
    {
        return view('platform.plans.edit', compact('plan'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:plans,slug,'.$plan->id],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_journals_per_month' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $plan->update($validated);

        activity('platform')
            ->performedOn($plan)
            ->log('Paket diperbarui: '.$plan->name);

        return redirect()->route('platform.plans.index')->with('success', 'Paket berhasil diperbarui.');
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
}
