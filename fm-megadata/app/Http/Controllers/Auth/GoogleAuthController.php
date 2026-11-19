<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginFlowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Login dengan Google (OAuth 2.0 authorization code) untuk akun yang SUDAH ada.
 * Tidak ada pendaftaran otomatis: email Google yang terverifikasi harus sama dengan email akun
 * yang dibuat administrator. Google hanya menggantikan password sebagai faktor pertama;
 * 2FA aplikasi tetap diminta bila aktif atau diwajibkan untuk role tersebut.
 */
class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function __construct(private readonly LoginFlowService $loginFlow) {}

    public function redirect(Request $request): RedirectResponse
    {
        abort_unless($this->enabled(), 404);

        $state = Str::random(40);
        $request->session()->put('google.state', $state);

        return redirect()->away(self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->enabled(), 404);

        $expectedState = (string) $request->session()->pull('google.state', '');

        if ($request->filled('error')) {
            return $this->fail('Login dengan Google dibatalkan.');
        }

        if ($expectedState === '' || ! hash_equals($expectedState, (string) $request->query('state'))) {
            return $this->fail('Sesi login Google tidak valid. Coba lagi.');
        }

        $code = (string) $request->query('code');
        if ($code === '') {
            return $this->fail('Kode otorisasi Google tidak ditemukan.');
        }

        $tokenResponse = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
            return $this->fail('Tidak bisa memverifikasi akun Google. Coba lagi.');
        }

        $profile = Http::withToken($tokenResponse->json('access_token'))->timeout(10)->get(self::USERINFO_URL);

        if (! $profile->successful()) {
            return $this->fail('Tidak bisa membaca profil Google. Coba lagi.');
        }

        $sub = (string) $profile->json('sub');
        $email = Str::lower((string) $profile->json('email'));

        if ($sub === '' || $email === '' || ! filter_var($profile->json('email_verified'), FILTER_VALIDATE_BOOLEAN)) {
            return $this->fail('Email Google Anda belum terverifikasi.');
        }

        $user = User::withoutGlobalScopes()->where('google_id', $sub)->first()
            ?? User::withoutGlobalScopes()->whereRaw('lower(email) = ?', [$email])->first();

        if (! $user) {
            activity('autentikasi')
                ->withProperties(['email' => $email, 'ip' => $request->ip(), 'metode' => 'google'])
                ->log('Login Google ditolak: akun tidak terdaftar');

            return $this->fail('Akun Google ini belum terdaftar di aplikasi. Hubungi administrator perusahaan Anda.');
        }

        if ($user->google_id !== null && $user->google_id !== $sub) {
            return $this->fail('Akun ini sudah terhubung dengan akun Google yang berbeda. Hubungi administrator.');
        }

        if (! $user->is_active) {
            return $this->fail('Akun Anda dinonaktifkan. Hubungi administrator.');
        }

        if ($user->google_id === null) {
            $user->forceFill(['google_id' => $sub])->save();

            activity('autentikasi')
                ->causedBy($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('Akun Google dihubungkan ke akun aplikasi');
        }

        return $this->loginFlow->finishFirstFactor($request, $user, 'Google');
    }

    private function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('google.callback');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
