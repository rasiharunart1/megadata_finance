<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        // Password benar tetapi 2FA aktif: jangan biarkan login selesai sebelum kode diverifikasi.
        if ($user->hasTwoFactorEnabled()) {
            $remember = $request->boolean('remember');

            Auth::guard('web')->logout();
            $request->session()->regenerate();
            $request->session()->put([
                'two_factor.login_id' => $user->id,
                'two_factor.remember' => $remember,
                'two_factor.started_at' => now()->timestamp,
            ]);

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();

        activity('autentikasi')
            ->causedBy($request->user())
            ->withProperties(['email' => $request->user()->email, 'ip' => $request->ip()])
            ->log('Login web berhasil');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($user) {
            activity('autentikasi')
                ->causedBy($user)
                ->withProperties(['email' => $user->email, 'ip' => $request->ip()])
                ->log('Logout web');
        }

        return redirect('/');
    }
}
