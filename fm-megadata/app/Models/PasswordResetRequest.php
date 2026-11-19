<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'email', 'contact', 'note', 'ip', 'user_agent', 'status', 'handled_by', 'handled_at', 'response_note'])]
class PasswordResetRequest extends Model
{
    public const PENDING = 'pending';

    public const COMPLETED = 'completed';

    public const REJECTED = 'rejected';

    /** Permintaan yang tidak diproses lebih dari ini dianggap kedaluwarsa dan tidak ditampilkan sebagai antrean. */
    public const EXPIRES_AFTER_DAYS = 7;

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    /** Pemohon (dibaca lintas perusahaan; hanya Super Admin yang melihat tabel ini). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScopes();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withoutGlobalScopes();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::PENDING)
            ->where('created_at', '>=', now()->subDays(self::EXPIRES_AFTER_DAYS));
    }

    public static function openCount(): int
    {
        return static::query()->open()->count();
    }

    public function isOpen(): bool
    {
        return $this->status === self::PENDING && $this->created_at->gte(now()->subDays(self::EXPIRES_AFTER_DAYS));
    }
}
