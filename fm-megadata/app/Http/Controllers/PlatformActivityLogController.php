<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = Activity::withoutGlobalScopes()
            ->with([
                'causer' => function ($morphTo) {
                    $morphTo->constrain([
                        User::class => fn ($q) => $q->withoutGlobalScopes(),
                    ]);
                },
                'tenant',
            ])
            ->orderByDesc('created_at');

        // Filter: Scope / Tenant
        if ($request->filled('tenant_filter')) {
            $tenantFilter = $request->input('tenant_filter');
            if ($tenantFilter === 'platform') {
                $query->whereNull('tenant_id');
            } elseif ($tenantFilter === 'all_tenants') {
                $query->whereNotNull('tenant_id');
            } elseif (is_numeric($tenantFilter)) {
                $query->where('tenant_id', (int) $tenantFilter);
            }
        }

        // Filter: Log Name / Modul
        if ($request->filled('log_name')) {
            $query->where('log_name', $request->input('log_name'));
        }

        // Filter: Event
        if ($request->filled('event')) {
            $query->where('event', $request->input('event'));
        }

        // Filter: Causer
        if ($request->filled('causer_id')) {
            $query->where('causer_id', $request->input('causer_id'));
        }

        // Filter: Date Range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        // Filter: Search Keyword
        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('log_name', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%");
            });
        }

        // KPIs
        $baseQuery = Activity::withoutGlobalScopes();
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'platform' => (clone $baseQuery)->whereNull('tenant_id')->count(),
            'tenant' => (clone $baseQuery)->whereNotNull('tenant_id')->count(),
            'today' => (clone $baseQuery)->whereDate('created_at', Carbon::today())->count(),
        ];

        // Dropdown data
        $tenants = Tenant::orderBy('name')->get(['id', 'name', 'company_name']);
        $logNames = Activity::withoutGlobalScopes()->distinct()->pluck('log_name')->filter()->values()->sort();
        $events = Activity::withoutGlobalScopes()->distinct()->pluck('event')->filter()->values()->sort();
        $causers = User::withoutGlobalScopes()->orderBy('name')->get(['id', 'name', 'email', 'role']);

        $activities = $query->paginate(30)->withQueryString();

        return view('platform.activity-logs.index', compact(
            'activities',
            'stats',
            'tenants',
            'logNames',
            'events',
            'causers'
        ));
    }

    public function show(int $id): View
    {
        $activity = Activity::withoutGlobalScopes()
            ->with([
                'causer' => function ($morphTo) {
                    $morphTo->constrain([
                        User::class => fn ($q) => $q->withoutGlobalScopes(),
                    ]);
                },
                'tenant',
                'subject',
            ])
            ->findOrFail($id);

        return view('platform.activity-logs.show', compact('activity'));
    }
}
