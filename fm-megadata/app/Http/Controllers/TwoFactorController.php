<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Pengaturan 2FA milik pengguna yang sedang login: aktifkan, ubah kode pemulihan, nonaktifkan.
 */
class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $pending = $request->session()->get('two_factor.pending_secret');

        return view('two-factor.show', [
            'user' => $user,
            'enabled' => $user->hasTwoFactorEnabled(),
            'required' => $user->requiresTwoFactor(),
            'pendingSecret' => $pending,
            'otpAuthUri' => $pending ? $this->twoFactor->otpAuthUri($user, $pending) : null,
            'recoveryCodes' => $request->session()->get('two_factor.recovery_codes'),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        if ($request->user()->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.show');
        }

        $request->session()->put('two_factor.pending_secret', $this->twoFactor->newSecret());

        return redirect()->route('two-factor.show');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $secret = $request->session()->get('two_factor.pending_secret');

        if (! $secret) {
            return redirect()->route('two-factor.show')->with('error', 'Sesi pengaturan berakhir. Mulai lagi.');
        }

        $recovery = $this->twoFactor->enable($request->user(), $secret, $validated['code']);

        if ($recovery === null) {
            return redirect()->route('two-factor.show')->withErrors(['code' => 'Kode tidak cocok. Pastikan jam ponsel akurat lalu coba lagi.']);
        }

        $request->session()->forget('two_factor.pending_secret');
        $request->session()->flash('two_factor.recovery_codes', $recovery);

        activity('autentikasi')
            ->causedBy($request->user())
            ->withProperties(['ip' => $request->ip()])
            ->log('Mengaktifkan autentikasi dua faktor');

        return redirect()->route('two-factor.show')->with('success', 'Autentikasi dua faktor aktif. Simpan kode pemulihan di tempat aman.');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return redirect()->route('two-factor.show')->withErrors(['password' => 'Password salah.']);
        }

        abort_unless($request->user()->hasTwoFactorEnabled(), 422);

        $request->session()->flash('two_factor.recovery_codes', $this->twoFactor->regenerateRecoveryCodes($request->user()));

        activity('autentikasi')
            ->causedBy($request->user())
            ->withProperties(['ip' => $request->ip()])
            ->log('Membuat ulang kode pemulihan 2FA');

        return redirect()->route('two-factor.show')->with('success', 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();

        if (! Hash::check($request->input('password'), $user->password)) {
            return redirect()->route('two-factor.show')->withErrors(['password' => 'Password salah.']);
        }

        if ($user->requiresTwoFactor()) {
            return redirect()->route('two-factor.show')->with('error', 'Role Anda wajib memakai autentikasi dua faktor, jadi tidak bisa dinonaktifkan.');
        }

        $this->twoFactor->disable($user);

        activity('autentikasi')
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log('Menonaktifkan autentikasi dua faktor');

        return redirect()->route('two-factor.show')->with('success', 'Autentikasi dua faktor dinonaktifkan.');
    }
}
