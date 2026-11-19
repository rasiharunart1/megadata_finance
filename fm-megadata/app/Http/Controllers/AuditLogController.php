<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = Activity::with(['causer' => function ($morphTo) {
            $morphTo->constrain([
                User::class => fn ($q) => $q->withoutGlobalScopes(),
            ]);
        }])->orderByDesc('created_at');

        if (! $request->user()?->isSuperAdmin()) {
            $query->hideSuperAdmin();
        }

        if ($request->filled('search')) {
            $s = $request->string('search')->trim();
            $query->where(function ($q) use ($s) {
                $q->where('description', 'like', "%{$s}%")
                    ->orWhere('log_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('log_name')) {
            $query->where('log_name', $request->input('log_name'));
        }

        if ($request->filled('causer')) {
            $query->where('causer_id', $request->input('causer'));
        }

        if ($request->filled('role') && ($request->user()?->isSuperAdmin() || $request->input('role') !== 'super_admin')) {
            $query->byCauserRole($request->input('role'));
        }

        $query->betweenTimestamps($request->input('date_from'), $request->input('date_to'));

        $logNamesQuery = Activity::distinct();
        if (! $request->user()?->isSuperAdmin()) {
            $logNamesQuery->where('log_name', '!=', 'platform');
        }
        $logNames = $logNamesQuery->pluck('log_name')->filter()->sort();

        $causersQuery = User::orderBy('name');
        if (! $request->user()?->isSuperAdmin()) {
            $causersQuery->where('role', '!=', 'super_admin');
        }
        $causers = $causersQuery->get(['id', 'name']);

        $activities = $query->paginate(30)->withQueryString();

        return view('audit-logs.index', compact('activities', 'logNames', 'causers'));
    }

    public function show(Request $request, Activity $activity): View
    {
        if (! $request->user()?->isSuperAdmin()) {
            $superAdminIds = User::withoutGlobalScopes()
                ->where('role', 'super_admin')
                ->pluck('id');

            if ($activity->log_name === 'platform' ||
                ($activity->causer_type === User::class && $superAdminIds->contains($activity->causer_id))) {
                abort(404);
            }
        }

        $activity->load(['causer' => function ($morphTo) {
            $morphTo->constrain([
                User::class => fn ($q) => $q->withoutGlobalScopes(),
            ]);
        }]);

        return view('audit-logs.show', compact('activity'));
    }
}
