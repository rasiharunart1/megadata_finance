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
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'trial_ends_at' => 'datetime',
        ];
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
