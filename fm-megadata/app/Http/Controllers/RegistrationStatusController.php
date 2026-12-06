<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman status untuk perusahaan yang mendaftar sendiri: menunggu persetujuan atau ditolak.
 * Perusahaan yang sudah disetujui langsung diarahkan ke dashboard.
 */
class RegistrationStatusController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $tenant = $user->tenant_id ? Tenant::with('plan')->find($user->tenant_id) : null;

        if ($tenant === null || $tenant->isApproved()) {
            return redirect()->route('dashboard');
        }

        return view('auth.registration-status', compact('tenant', 'user'));
    }
}
