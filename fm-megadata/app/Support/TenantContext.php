<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Context tenant aktif untuk request saat ini.
 * null = platform mode (Super Admin SaaS tanpa tenant dipilih) atau environment test.
 *
 * Bila RLS PostgreSQL aktif (config security.rls.enabled), setiap perubahan konteks juga dikirim
 * ke database lewat variabel sesi app.tenant_id / app.rls_bypass. Tanpa konteks dan tanpa izin
 * platform, database menolak semua baris tabel bertenant (aman secara default).
 */
class TenantContext
{
    protected static ?int $tenantId = null;

    /** Izin akses lintas perusahaan: Super Admin di platform mode dan proses konsol tepercaya. */
    protected static bool $platformAccess = false;

    public static function set(?int $tenantId): void
    {
        static::$tenantId = $tenantId;
        static::syncDatabase();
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
        static::syncDatabase();
    }

    public static function allowPlatformAccess(bool $allow = true): void
    {
        static::$platformAccess = $allow;
        static::syncDatabase();
    }

    /** Kembalikan ke kondisi aman (tanpa konteks dan tanpa izin platform), mis. di akhir request. */
    public static function reset(): void
    {
        static::$tenantId = null;
        static::$platformAccess = false;
        static::syncDatabase();
    }

    protected static function syncDatabase(): void
    {
        if (! config('security.rls.enabled')) {
            return;
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $bypass = static::$tenantId === null && static::$platformAccess;

        $connection->select(
            'select set_config(?, ?, false), set_config(?, ?, false)',
            ['app.tenant_id', (string) (static::$tenantId ?? ''), 'app.rls_bypass', $bypass ? 'on' : 'off'],
        );
    }
}
