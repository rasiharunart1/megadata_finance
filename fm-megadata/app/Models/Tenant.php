<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Tenant extends Model
{
    protected $fillable = [
        'name', 'company_name', 'address', 'city', 'province', 'postal_code', 'latitude', 'longitude', 'logo', 'slug', 'plan_id', 'is_active', 'trial_ends_at',
        'contact_email', 'contact_phone', 'notes',
        'approval_status', 'self_registered', 'approved_at', 'approved_by', 'rejected_at', 'rejection_reason',
    ];

    /** Status persetujuan perusahaan (daftar mandiri menunggu persetujuan Super Admin). */
    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const APPROVAL_LABELS = [
        self::APPROVAL_PENDING => 'Menunggu persetujuan',
        self::APPROVAL_APPROVED => 'Disetujui',
        self::APPROVAL_REJECTED => 'Ditolak',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'self_registered' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'trial_ends_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === self::APPROVAL_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->approval_status === self::APPROVAL_REJECTED;
    }

    /** Boleh memakai fitur aplikasi: sudah disetujui (status aktif/suspend dicek terpisah). */
    public function isApproved(): bool
    {
        return $this->approval_status === null || $this->approval_status === self::APPROVAL_APPROVED;
    }

    public function approvalLabel(): string
    {
        return self::APPROVAL_LABELS[$this->approval_status] ?? self::APPROVAL_LABELS[self::APPROVAL_APPROVED];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    /**
     * Masa trial paket gratis sudah lewat: fitur aplikasi dikunci sampai Super Admin
     * mengganti paket. Paket berbayar dengan tanggal trial yang lewat tidak dikunci.
     */
    public function isTrialExpired(): bool
    {
        return $this->trial_ends_at !== null
            && ! $this->trial_ends_at->isFuture()
            && $this->plan?->isDefault() === true;
    }

    public function isSuspended(): bool
    {
        return ! $this->is_active;
    }

    /**
     * Nama merek yang dipakai di UI dan dokumen tenant (nama brand, bila kosong nama perusahaan).
     * Merek platform tidak pernah dipakai sebagai pengganti nama perusahaan.
     */
    public function brandName(): string
    {
        return $this->company_name ?: $this->name;
    }

    public function hasCustomLogo(): bool
    {
        return ! empty($this->logo);
    }

    /**
     * URL logo tenant yang siap dipakai pada atribut src.
     * Fallback ke logo bawaan bila tenant belum mengunggah logo.
     */
    public function brandLogoUrl(): string
    {
        if (! empty($this->logo)) {
            return Storage::disk('public')->url($this->logo);
        }

        return asset('images/logo.svg');
    }
}
