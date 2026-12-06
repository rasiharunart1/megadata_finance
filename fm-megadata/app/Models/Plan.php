<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** Paket bawaan untuk perusahaan yang dibuat manual tanpa memilih paket (TenantOnboardingService). */
    public const DEFAULT_SLUG = 'trial';

    protected $fillable = [
        'name', 'slug', 'price_monthly', 'max_users', 'max_journals_per_month',
        'is_active', 'description',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'max_users' => 'integer',
            'max_journals_per_month' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function isDefault(): bool
    {
        return $this->slug === self::DEFAULT_SLUG;
    }

    public function isUnlimitedUsers(): bool
    {
        return $this->max_users === null;
    }

    public function isUnlimitedJournals(): bool
    {
        return $this->max_journals_per_month === null;
    }
}
