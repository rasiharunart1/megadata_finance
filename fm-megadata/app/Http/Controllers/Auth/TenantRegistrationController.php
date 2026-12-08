<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\AllowedEmailDomain;
use App\Services\EmailOtpService;
use App\Services\TenantRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/**
 * Daftar perusahaan mandiri: form ──► OTP email ──► perusahaan "menunggu persetujuan".
 * Logika ada di TenantRegistrationService dan EmailOtpService.
 */
class TenantRegistrationController extends Controller
{
    private const SESSION_EMAIL = 'registration.email';

    public function __construct(
        private readonly TenantRegistrationService $registration,
        private readonly EmailOtpService $otp,
    ) {
        abort_unless(config('security.registration.enabled'), 404);
    }

    public function create(): View
    {
        return view('auth.register', ['plans' => $this->registration->selectablePlans()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => $this->otp->normalize((string) $request->input('email'))]);

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', new AllowedEmailDomain, Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'plan_id' => ['required', 'integer', Rule::in($this->registration->selectablePlans()->pluck('id')->all())],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'free_trial' => ['nullable', 'boolean'],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan Lupa password.',
            'plan_id.in' => 'Pilih salah satu paket yang tersedia.',
            'terms.accepted' => 'Centang persetujuan untuk melanjutkan.',
        ]);

        $wait = $this->otp->secondsUntilResend($validated['email'], EmailOtp::PURPOSE_REGISTER);
        if ($wait > 0) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors(['email' => "Kode baru saja dikirim. Tunggu {$wait} detik sebelum meminta lagi."]);
        }

        try {
            $this->otp->send(
                $validated['email'],
                EmailOtp::PURPOSE_REGISTER,
                $this->registration->pendingPayload($validated),
                $validated['admin_name'],
                $request->ip(),
            );
        } catch (Throwable $e) {
            Log::error('Gagal mengirim OTP pendaftaran', ['email' => $validated['email'], 'error' => $e->getMessage()]);

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Email verifikasi gagal dikirim. Coba lagi beberapa saat lagi.']);
        }

        $request->session()->put(self::SESSION_EMAIL, $validated['email']);

        return redirect()->route('register.verify')
            ->with('status', 'Kode verifikasi telah dikirim ke '.$validated['email'].'.');
    }

    public function verifyForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (! $email) {
            return redirect()->route('register');
        }

        return view('auth.register-verify', [
            'email' => $email,
            'ttl' => $this->otp->ttlMinutes(),
            'resendIn' => $this->otp->secondsUntilResend($email, EmailOtp::PURPOSE_REGISTER),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        if (! $email) {
            return redirect()->route('register');
        }

        $request->validate(['code' => ['required', 'string', 'regex:/^\s*\d{6}\s*$/']], [
            'code.regex' => 'Kode terdiri dari 6 angka.',
        ]);

        $result = $this->otp->verify($email, EmailOtp::PURPOSE_REGISTER, $request->input('code'));
        if (! $result->isValid()) {
            return back()->withErrors(['code' => $result->message()]);
        }

        if (User::where('email', $email)->exists()) {
            $request->session()->forget(self::SESSION_EMAIL);

            return redirect()->route('login')->withErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);
        }

        $user = $this->registration->complete($email, (array) $result->otp->payload, $request->ip());

        $request->session()->forget(self::SESSION_EMAIL);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('registration.status');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);
        $payload = $email ? $this->otp->pendingPayload($email, EmailOtp::PURPOSE_REGISTER) : null;

        if (! $email || $payload === null) {
            return redirect()->route('register')->withErrors(['email' => 'Sesi pendaftaran berakhir. Silakan isi form lagi.']);
        }

        $wait = $this->otp->secondsUntilResend($email, EmailOtp::PURPOSE_REGISTER);
        if ($wait > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum meminta kode baru."]);
        }

        try {
            $this->otp->send($email, EmailOtp::PURPOSE_REGISTER, $payload, $payload['admin_name'] ?? null, $request->ip());
        } catch (Throwable $e) {
            Log::error('Gagal mengirim ulang OTP pendaftaran', ['email' => $email, 'error' => $e->getMessage()]);

            return back()->withErrors(['code' => 'Email gagal dikirim. Coba lagi beberapa saat lagi.']);
        }

        return back()->with('status', 'Kode baru telah dikirim. Kode sebelumnya tidak berlaku lagi.');
    }

    /** Batalkan dan ganti email: kembali ke form (data lain tetap terisi dari old input bila ada). */
    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_EMAIL);

        return redirect()->route('register');
    }
}
