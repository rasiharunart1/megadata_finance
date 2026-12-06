<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Kode OTP yang dikirim lewat email. Lihat App\Services\EmailOtpService.
 *
 * @property string $email
 * @property string $purpose
 * @property string $code_hash
 * @property array<string, mixed>|null $payload
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 */
#[Fillable(['email', 'purpose', 'code_hash', 'payload', 'attempts', 'expires_at', 'consumed_at', 'ip_address'])]
class EmailOtp extends Model
{
    public const PURPOSE_REGISTER = 'register';

    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    protected $hidden = ['code_hash', 'payload'];

    protected function casts(): array
    {
        return [
            'payload' => 'encrypted:array',
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /** Kode yang masih bisa dipakai: belum dipakai dan belum kedaluwarsa. */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->whereNull('consumed_at')->where('expires_at', '>', now());
    }

    public function scopeFor(Builder $query, string $email, string $purpose): Builder
    {
        return $query->where('email', strtolower(trim($email)))->where('purpose', $purpose);
    }
}
