<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Lupa password: pengguna mengajukan permintaan ke Super Admin SaaS (tidak ada tautan email).
 * Jawaban selalu sama, apa pun hasilnya, agar halaman ini tidak bisa dipakai untuk menebak email yang terdaftar.
 */
class PasswordResetRequestController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'contact' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $email = Str::lower(trim($validated['email']));

        $ipKey = 'pwreq-ip:'.$request->ip();
        $emailKey = 'pwreq-email:'.sha1($email);

        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($emailKey, 3)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak permintaan. Coba lagi nanti atau hubungi administrator Anda.',
            ]);
        }

        RateLimiter::hit($ipKey, 3600);
        RateLimiter::hit($emailKey, 86400);

        $user = User::withoutGlobalScopes()->whereRaw('lower(email) = ?', [$email])->first();

        // Akun Super Admin tidak bisa meminta ke dirinya sendiri; pemulihannya lewat konsol server.
        if ($user && $user->is_active && ! $user->isSuperAdmin()) {
            $existing = PasswordResetRequest::open()->where('user_id', $user->id)->first();

            $attributes = [
                'contact' => $validated['contact'] ?? null,
                'note' => $validated['note'] ?? null,
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ];

            $resetRequest = $existing
                ? tap($existing)->update($attributes)
                : PasswordResetRequest::create($attributes + ['user_id' => $user->id, 'email' => $user->email]);

            // Log ini sengaja hanya untuk platform (tenant_id kosong); pemohon belum login.
            TenantContext::runAsPlatform(fn () => activity('autentikasi')
                ->performedOn($user)
                ->withProperties(['email' => $user->email, 'ip' => $request->ip(), 'request_id' => $resetRequest->id])
                ->log('Permintaan reset password diajukan'));
        }

        return redirect()->route('login')->with('status', 'Permintaan diterima. Administrator akan menghubungi Anda untuk memverifikasi identitas dan memberikan password sementara.');
    }
}
