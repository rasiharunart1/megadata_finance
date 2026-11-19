<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Langkah setelah password benar: tantangan 2FA bila aktif.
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
}
