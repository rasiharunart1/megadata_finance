<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = Activity::with('causer')
            ->orderByDesc('created_at');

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

        $logNames = Activity::distinct()->pluck('log_name')->filter()->sort();
        $causers = \App\Models\User::orderBy('name')->get(['id', 'name']);

        $activities = $query->paginate(30)->withQueryString();

        return view('audit-logs.index', compact('activities', 'logNames', 'causers'));
    }

    public function show(Activity $activity): View
    {
        $activity->load('causer');

        return view('audit-logs.show', compact('activity'));
    }
}
