<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\EmailOtpService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/**
 * Lupa password lewat kode OTP ke email.
 *
 * Jawaban selalu sama apakah email terdaftar atau tidak, agar halaman ini tidak bisa dipakai
 * menebak email pengguna. Jalur lama (permintaan ke Super Admin) tetap ada sebagai cadangan
 * untuk pengguna yang tidak bisa membuka emailnya.
 */
class PasswordOtpController extends Controller
{
    private const SESSION_EMAIL = 'password_otp.email';

    public function __construct(private readonly EmailOtpService $otp) {}

    public function create(): View
    {
        return view('auth.forgot-password-otp');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => $this->otp->normalize((string) $request->input('email'))]);
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $email = $validated['email'];

        $user = User::where('email', $email)->where('is_active', true)->first();

        if ($user && $this->otp->secondsUntilResend($email, EmailOtp::PURPOSE_PASSWORD_RESET) === 0) {
            try {
                $this->otp->send($email, EmailOtp::PURPOSE_PASSWORD_RESET, null, $user->name, $request->ip());
            } catch (Throwable $e) {
                Log::error('Gagal mengirim OTP reset password', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        }

        $request->session()->put(self::SESSION_EMAIL, $email);

        return redirect()->route('password.otp.verify')
            ->with('status', 'Jika email tersebut terdaftar, kode reset sudah dikirim. Periksa juga folder Spam.');
    }

    public function verifyForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (! $email) {
            return redirect()->route('password.otp');
        }

        return view('auth.reset-password-otp', [
            'email' => $email,
            'ttl' => $this->otp->ttlMinutes(),
            'resendIn' => $this->otp->secondsUntilResend($email, EmailOtp::PURPOSE_PASSWORD_RESET),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (! $email) {
            return redirect()->route('password.otp');
        }

        $request->validate([
            'code' => ['required', 'string', 'regex:/^\s*\d{6}\s*$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['code.regex' => 'Kode terdiri dari 6 angka.']);

        $result = $this->otp->verify($email, EmailOtp::PURPOSE_PASSWORD_RESET, $request->input('code'));
        $user = User::where('email', $email)->where('is_active', true)->first();

        if (! $result->isValid() || $user === null) {
            return back()->withErrors(['code' => $user === null ? 'Kode sudah kedaluwarsa atau tidak ditemukan. Minta kode baru.' : $result->message()]);
        }

        DB::transaction(function () use ($user, $request) {
            $user->forceFill([
                'password' => Hash::make($request->input('password')),
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();

            // Keluarkan sesi lain milik pengguna ini (mis. bila password lama bocor).
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
        });

        TenantContext::runAs($user, fn () => activity('autentikasi')
            ->causedBy($user)
            ->performedOn($user)
            ->withProperties(['ip' => $request->ip(), 'metode' => 'otp_email'])
            ->log('Password direset lewat kode OTP email'));

        $request->session()->forget(self::SESSION_EMAIL);

        return redirect()->route('login')->with('status', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (! $email) {
            return redirect()->route('password.otp');
        }

        $wait = $this->otp->secondsUntilResend($email, EmailOtp::PURPOSE_PASSWORD_RESET);
        if ($wait > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum meminta kode baru."]);
        }

        $user = User::where('email', $email)->where('is_active', true)->first();
        if ($user) {
            try {
                $this->otp->send($email, EmailOtp::PURPOSE_PASSWORD_RESET, null, $user->name, $request->ip());
            } catch (Throwable $e) {
                Log::error('Gagal mengirim ulang OTP reset password', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('status', 'Jika email tersebut terdaftar, kode baru sudah dikirim.');
    }
}
