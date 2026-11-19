<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Halaman wajib ganti password untuk akun yang password-nya diberikan/diatur oleh administrator.
 */
class ForcePasswordChangeController extends Controller
{
    public function __construct(private readonly AccountSecurityService $security) {}

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);

        $user = $request->user();

        $user->forceFill(['password' => Hash::make($validated['password'])])->save();
        $this->security->markPasswordChangedByOwner($user);

        activity('autentikasi')
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log('Mengganti password sementara');

        return redirect()->route('dashboard')->with('success', 'Password berhasil diganti.');
    }
}
