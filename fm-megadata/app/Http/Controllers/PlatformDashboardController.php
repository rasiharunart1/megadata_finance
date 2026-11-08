<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\View\View;

class PlatformDashboardController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::with('plan')->orderBy('name')->get();
        $plans = Plan::orderBy('price_monthly')->get();

        $stats = [
            'total_tenants' => $tenants->count(),
            'active_tenants' => $tenants->where('is_active', true)->count(),
            'suspended_tenants' => $tenants->where('is_active', false)->count(),
            'trial_tenants' => $tenants->filter(fn ($t) => $t->isOnTrial())->count(),
            'total_users' => User::where('role', '!=', 'super_admin')->count(),
            'total_journals' => Journal::count(),
            'mrr' => (float) $tenants->where('is_active', true)->sum(fn ($t) => (float) $t->plan?->price_monthly),
        ];

                    $recentTenants = Tenant::with(['plan', 'users' => fn ($q) => $q->where('role', '!=', 'super_admin')])
                        ->withCount(['users' => fn ($q) => $q->where('role', '!=', 'super_admin'), 'journals'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('platform.dashboard', compact('tenants', 'plans', 'stats', 'recentTenants'));
    }
}
