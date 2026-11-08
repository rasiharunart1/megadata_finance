<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Context tenant aktif untuk request saat ini.
 * null = platform mode (Super Admin SaaS tanpa tenant dipilih) atau environment test.
 */
class TenantContext
{
    protected static ?int $tenantId = null;

    public static function set(?int $tenantId): void
    {
        static::$tenantId = $tenantId;
    }

    public static function id(): ?int
    {
        return static::$tenantId;
    }

    public static function tenant(): ?Tenant
    {
        return static::$tenantId !== null ? Tenant::find(static::$tenantId) : null;
    }

    public static function forget(): void
    {
        static::$tenantId = null;
    }
}
