<?php

namespace App\Support;

use App\Models\EmailOtp;

/**
 * Hasil pemeriksaan kode OTP. Lihat App\Services\EmailOtpService::verify().
 */
final class OtpVerification
{
    public const VALID = 'valid';

    public const INVALID = 'invalid';

    public const EXPIRED = 'expired';

    public const LOCKED = 'locked';

    private function __construct(
        public readonly string $status,
        public readonly ?EmailOtp $otp = null,
        public readonly int $remainingAttempts = 0,
    ) {}

    public static function valid(EmailOtp $otp): self
    {
        return new self(self::VALID, $otp);
    }

    public static function invalid(int $remainingAttempts): self
    {
        return new self($remainingAttempts > 0 ? self::INVALID : self::LOCKED, remainingAttempts: $remainingAttempts);
    }

    public static function expired(): self
    {
        return new self(self::EXPIRED);
    }

    public static function locked(): self
    {
        return new self(self::LOCKED);
    }

    public function isValid(): bool
    {
        return $this->status === self::VALID;
    }

    /** Pesan untuk pengguna (Bahasa Indonesia). */
    public function message(): string
    {
        return match ($this->status) {
            self::VALID => 'Kode benar.',
            self::INVALID => "Kode salah. Sisa percobaan: {$this->remainingAttempts}.",
            self::LOCKED => 'Kode salah terlalu banyak. Minta kode baru.',
            default => 'Kode sudah kedaluwarsa atau tidak ditemukan. Minta kode baru.',
        };
    }
}
