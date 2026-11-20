<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Langkah kedua login: kode TOTP atau kode pemulihan. Pengguna baru benar-benar login
 * setelah lolos tantangan ini; sebelumnya hanya id-nya yang tersimpan sementara di sesi.
 */
class TwoFactorChallengeController extends Controller
{
    /** Batas waktu menyelesaikan tantangan setelah password benar (detik). */
    private const TTL = 600;

    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function create(Request $request): View|RedirectResponse
    {
        if ($this->pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi login berakhir. Masuk kembali.']);
        }

        $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:30'],
        ]);

        $key = 'two-factor:'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $usedRecovery = ! $request->filled('code') && $request->filled('recovery_code');

        if (! $this->twoFactor->verifyAny($user, $request->input('code'), $request->input('recovery_code'))) {
            RateLimiter::hit($key);

            TenantContext::runAs($user, fn () => activity('autentikasi')
                ->causedBy($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('Kode 2FA salah saat login'));

            throw ValidationException::withMessages(['code' => 'Kode tidak valid.']);
        }

        RateLimiter::clear($key);

        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $request->session()->forget(['two_factor.login_id', 'two_factor.started_at']);

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        activity('autentikasi')
            ->causedBy($user)
            ->withProperties(['email' => $user->email, 'ip' => $request->ip(), 'kode_pemulihan' => $usedRecovery])
            ->log($usedRecovery ? 'Login web berhasil (kode pemulihan 2FA)' : 'Login web berhasil (2FA)');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('two_factor.login_id');
        $startedAt = (int) $request->session()->get('two_factor.started_at', 0);

        if (! $id || now()->timestamp - $startedAt > self::TTL) {
            return null;
        }

        $user = User::withoutGlobalScopes()->find($id);

        return $user && $user->is_active && $user->hasTwoFactorEnabled() ? $user : null;
    }
}
