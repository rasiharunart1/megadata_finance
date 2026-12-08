<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman status untuk perusahaan yang belum/tidak boleh memakai fitur: menunggu persetujuan,
 * ditolak, atau masa trial habis. Perusahaan yang boleh memakai aplikasi diarahkan ke dashboard.
 */
class RegistrationStatusController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $tenant = $user->tenant_id ? Tenant::with('plan')->find($user->tenant_id) : null;

        if ($tenant === null || ($tenant->isApproved() && ! $tenant->isTrialExpired())) {
            return redirect()->route('dashboard');
        }

        return view('auth.registration-status', compact('tenant', 'user'));
    }
}
