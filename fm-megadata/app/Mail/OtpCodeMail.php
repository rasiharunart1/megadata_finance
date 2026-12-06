<?php

namespace App\Mail;

use App\Models\EmailOtp;
use App\Models\PlatformSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email berisi kode OTP. Dikirim langsung (tidak lewat antrean) agar pengguna yang sedang menunggu
 * segera menerima kode, dan kegagalan kirim bisa langsung ditampilkan di layar.
 */
class OtpCodeMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly string $purpose,
        public readonly int $ttlMinutes,
        public readonly ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        $brand = PlatformSetting::platformName();

        return new Envelope(
            subject: $this->purpose === EmailOtp::PURPOSE_REGISTER
                ? "{$this->code} adalah kode verifikasi pendaftaran {$brand}"
                : "{$this->code} adalah kode reset password {$brand}",
        );
    }

    public function content(): Content
    {
        $isRegister = $this->purpose === EmailOtp::PURPOSE_REGISTER;

        $data = [
            'code' => $this->code,
            'purpose' => $this->purpose,
            'ttl' => $this->ttlMinutes,
            'name' => $this->recipientName,
            'heading' => $isRegister ? 'Verifikasi email Anda' : 'Reset password',
            'intro' => $isRegister
                ? 'Gunakan kode berikut untuk menyelesaikan pendaftaran perusahaan Anda.'
                : 'Kami menerima permintaan reset password untuk akun Anda. Gunakan kode berikut untuk membuat password baru.',
        ];

        return new Content(view: 'emails.otp', text: 'emails.otp-text', with: $data);
    }
}
