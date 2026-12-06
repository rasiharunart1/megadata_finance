<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use App\Models\EmailOtp;
use App\Support\OtpVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kode OTP lewat email untuk pendaftaran perusahaan dan lupa password.
 *
 * Aturan:
 * - kode 6 digit acak (random_int), yang disimpan hanya HMAC-nya;
 * - berlaku security.otp.ttl_minutes menit dan hanya sekali pakai;
 * - meminta kode baru menghanguskan kode lama untuk email + tujuan yang sama;
 * - salah max_attempts kali = kode hangus;
 * - kirim ulang dibatasi jeda (resend_cooldown_seconds) dan jumlah per jam (max_sends_per_hour).
 */
class EmailOtpService
{
    /**
     * Detik yang harus ditunggu sebelum boleh mengirim kode lagi (0 = boleh sekarang).
     */
    public function secondsUntilResend(string $email, string $purpose): int
    {
        $email = $this->normalize($email);

        $latest = EmailOtp::for($email, $purpose)->latest('id')->first();
        $cooldown = (int) config('security.otp.resend_cooldown_seconds', 60);

        $wait = $latest ? max(0, $cooldown - (int) $latest->created_at->diffInSeconds(now())) : 0;

        $sentLastHour = EmailOtp::for($email, $purpose)->where('created_at', '>', now()->subHour())->count();
        if ($sentLastHour >= (int) config('security.otp.max_sends_per_hour', 5)) {
            $oldest = EmailOtp::for($email, $purpose)->where('created_at', '>', now()->subHour())->oldest('id')->first();
            $wait = max($wait, 3600 - (int) $oldest->created_at->diffInSeconds(now()));
        }

        return $wait;
    }

    /**
     * Buat kode baru lalu kirim ke email. Kode lama untuk email + tujuan yang sama dihanguskan.
     * Bila email gagal terkirim, kode yang baru dibuat dihapus dan error diteruskan ke pemanggil.
     *
     * @param  array<string, mixed>|null  $payload  data yang ikut disimpan terenkripsi (mis. data pendaftaran)
     */
    public function send(string $email, string $purpose, ?array $payload = null, ?string $recipientName = null, ?string $ip = null): EmailOtp
    {
        $email = $this->normalize($email);
        $code = $this->generateCode();

        $otp = DB::transaction(function () use ($email, $purpose, $payload, $code, $ip) {
            EmailOtp::for($email, $purpose)->usable()->update(['expires_at' => now()]);

            return EmailOtp::create([
                'email' => $email,
                'purpose' => $purpose,
                'code_hash' => $this->hash($email, $purpose, $code),
                'payload' => $payload,
                'expires_at' => now()->addMinutes($this->ttlMinutes()),
                'ip_address' => $ip,
            ]);
        });

        try {
            Mail::to($email)->send(new OtpCodeMail($code, $purpose, $this->ttlMinutes(), $recipientName));
        } catch (Throwable $e) {
            $otp->delete();

            throw $e;
        }

        return $otp;
    }

    /**
     * Periksa kode. Kode benar langsung ditandai terpakai (tidak bisa dipakai dua kali).
     */
    public function verify(string $email, string $purpose, string $code): OtpVerification
    {
        $email = $this->normalize($email);
        $code = preg_replace('/\D/', '', $code) ?? '';
        $maxAttempts = (int) config('security.otp.max_attempts', 5);

        return DB::transaction(function () use ($email, $purpose, $code, $maxAttempts) {
            $otp = EmailOtp::for($email, $purpose)->usable()->latest('id')->lockForUpdate()->first();

            if ($otp === null) {
                return OtpVerification::expired();
            }

            if ($otp->attempts >= $maxAttempts) {
                return OtpVerification::locked();
            }

            if (! hash_equals($otp->code_hash, $this->hash($email, $purpose, $code))) {
                $otp->increment('attempts');

                if ($otp->attempts >= $maxAttempts) {
                    $otp->update(['expires_at' => now()]);
                }

                return OtpVerification::invalid($maxAttempts - $otp->attempts);
            }

            $otp->update(['consumed_at' => now()]);

            return OtpVerification::valid($otp);
        });
    }

    /**
     * Payload kode terakhir yang belum dipakai (kedaluwarsa pun boleh), untuk kirim ulang
     * pendaftaran tanpa mengisi form lagi. Null bila sudah dipakai atau tidak ada.
     *
     * @return array<string, mixed>|null
     */
    public function pendingPayload(string $email, string $purpose): ?array
    {
        $otp = EmailOtp::for($email, $purpose)->whereNull('consumed_at')->latest('id')->first();

        return $otp?->payload;
    }

    /** Hapus kode yang sudah lewat sehari (dipanggil scheduler). */
    public function prune(): int
    {
        return EmailOtp::where('expires_at', '<', now()->subDay())->delete();
    }

    public function ttlMinutes(): int
    {
        return max(1, (int) config('security.otp.ttl_minutes', 10));
    }

    public function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    protected function generateCode(): string
    {
        $length = (int) config('security.otp.length', 6);

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    protected function hash(string $email, string $purpose, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$purpose.'|'.$code, (string) config('app.key'));
    }
}
