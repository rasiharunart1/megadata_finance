<?php

namespace App\Services;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Support\Str;

class TwoFactorService
{
    public function newSecret(): string
    {
        return Totp::generateSecret();
    }

    public function otpAuthUri(User $user, string $secret): string
    {
        return Totp::otpAuthUri($secret, $user->email, (string) config('security.two_factor.issuer'));
    }

    /**
     * Aktifkan 2FA bila kode dari aplikasi autentikator cocok dengan secret yang baru dibuat.
     *
     * @return array<int, string>|null kode pemulihan (tampil sekali), atau null bila kode salah
     */
    public function enable(User $user, string $secret, string $code): ?array
    {
        $step = Totp::verify($secret, $code, (int) config('security.two_factor.window'), null, now()->timestamp);
        if ($step === null) {
            return null;
        }

        $recovery = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recovery,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        return $recovery;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    /**
     * Verifikasi kode TOTP milik pengguna; satu kode tidak bisa dipakai dua kali.
     */
    public function verifyCode(User $user, string $code): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        $step = Totp::verify(
            (string) $user->two_factor_secret,
            $code,
            (int) config('security.two_factor.window'),
            $user->two_factor_last_step,
            now()->timestamp,
        );

        if ($step === null) {
            return false;
        }

        $user->forceFill(['two_factor_last_step' => $step])->save();

        return true;
    }

    /**
     * Pakai satu kode pemulihan (sekali pakai).
     */
    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $code = Str::lower(trim($code));
        $codes = $user->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $stored) {
            if (hash_equals(Str::lower($stored), $code)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * Terima kode TOTP atau kode pemulihan.
     */
    public function verifyAny(User $user, ?string $code, ?string $recoveryCode = null): bool
    {
        if ($code !== null && $code !== '' && $this->verifyCode($user, $code)) {
            return true;
        }

        return $recoveryCode !== null && $recoveryCode !== '' && $this->consumeRecoveryCode($user, $recoveryCode);
    }

    /**
     * @return array<int, string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        return collect(range(1, $count))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();
    }

    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return $codes;
    }
}
