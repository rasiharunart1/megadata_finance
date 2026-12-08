<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/token
     * Login dengan email + password, kembalikan Sanctum token.
     */
    public function issueToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'otp' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Akun tidak aktif. Hubungi admin.',
            ]);
        }

        $tenant = $user->tenant_id ? Tenant::find($user->tenant_id) : null;
        if ($tenant && ! $tenant->isApproved()) {
            throw ValidationException::withMessages([
                'email' => 'Perusahaan Anda belum disetujui administrator platform.',
            ]);
        }

        if ($tenant && $tenant->isTrialExpired()) {
            throw ValidationException::withMessages([
                'email' => 'Masa coba gratis perusahaan Anda sudah berakhir. Hubungi administrator platform untuk pembayaran paket.',
            ]);
        }

        if ($user->requiresTwoFactor() && ! $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'otp' => 'Role Anda wajib 2FA. Aktifkan 2FA di aplikasi web terlebih dahulu.',
            ]);
        }

        if ($user->hasTwoFactorEnabled()) {
            $otp = $validated['otp'] ?? '';
            $service = app(TwoFactorService::class);

            if ($otp === '' || ! $service->verifyAny($user, $otp, $otp)) {
                throw ValidationException::withMessages([
                    'otp' => 'Kode 2FA diperlukan atau tidak valid.',
                ]);
            }
        }

        $token = $user->createToken($validated['device_name'] ?? 'mobile-app');

        // Route login API tidak melewati SetTenantContext (belum ada pengguna): pasang konteks pengguna ini.
        TenantContext::runAs($user, fn () => activity('api')
            ->causedBy($user)
            ->withProperties(['device' => $validated['device_name'] ?? 'mobile-app'])
            ->log('Login API (token dibuat)'));

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->roleLabel(),
            ],
        ], 201);
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
        ]);
    }

    /**
     * DELETE /api/v1/auth/token — revoke token yang dipakai request ini.
     */
    public function revokeToken(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        activity('api')
            ->causedBy($request->user())
            ->log('Logout API (token dicabut)');

        return response()->json(['message' => 'Token dicabut.']);
    }
}
