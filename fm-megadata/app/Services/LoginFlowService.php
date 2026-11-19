<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Langkah setelah faktor pertama (password atau Google) lolos: tantangan 2FA bila aktif, atau login langsung.
 */
class LoginFlowService
{
    /**
     * Simpan pengguna sebagai "menunggu 2FA" tanpa menyelesaikan login.
     */
    public function startTwoFactorChallenge(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerate();
        $request->session()->put([
            'two_factor.login_id' => $user->id,
            'two_factor.remember' => $remember,
            'two_factor.started_at' => now()->timestamp,
        ]);

        return redirect()->route('two-factor.challenge');
    }

    /**
     * Faktor pertama sudah terverifikasi di luar guard (mis. Google): selesaikan login atau minta 2FA.
     */
    public function finishFirstFactor(Request $request, User $user, string $method): RedirectResponse
    {
        if ($user->hasTwoFactorEnabled()) {
            return $this->startTwoFactorChallenge($request, $user, false);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        activity('autentikasi')
            ->causedBy($user)
            ->withProperties(['email' => $user->email, 'ip' => $request->ip(), 'metode' => $method])
            ->log('Login web berhasil ('.$method.')');

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
