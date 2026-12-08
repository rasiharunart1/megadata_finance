<?php

namespace App\Support;

use App\Models\Tenant;
use App\Models\User;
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

    public static function hasPlatformAccess(): bool
    {
        return static::$platformAccess;
    }

    /**
     * Konteks untuk pengguna tertentu:
     * - Super Admin SaaS: akses platform, terkunci ke $selectedTenantId bila sedang masuk ke satu perusahaan;
     * - pengguna perusahaan: perusahaannya sendiri;
     * - tamu / tanpa perusahaan: tanpa konteks (database menolak baris bertenant).
     */
    public static function applyForUser(?User $user, ?int $selectedTenantId = null): void
    {
        if ($user?->isSuperAdmin() && $user->tenant_id === null) {
            static::$platformAccess = true;
            static::$tenantId = $selectedTenantId;
        } elseif ($user?->tenant_id) {
            static::$platformAccess = false;
            static::$tenantId = (int) $user->tenant_id;
        } else {
            static::$platformAccess = false;
            static::$tenantId = null;
        }

        static::syncDatabase();
    }

    /**
     * Jalankan $callback dalam konteks $user lalu kembalikan konteks sebelumnya.
     * Dipakai untuk mencatat aktivitas pengguna yang belum login (mis. kode 2FA salah).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runAs(User $user, callable $callback): mixed
    {
        return static::runWith(fn () => static::applyForUser($user), $callback);
    }

    /**
     * Jalankan $callback sebagai platform (lintas perusahaan, tanpa perusahaan aktif), mis. untuk
     * log yang sengaja hanya terlihat oleh Super Admin. Konteks sebelumnya dikembalikan sesudahnya.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runAsPlatform(callable $callback): mixed
    {
        return static::runWith(function () {
            static::$tenantId = null;
            static::$platformAccess = true;
            static::syncDatabase();
        }, $callback);
    }

    /**
     * Jalankan $callback dengan perusahaan $tenantId sebagai konteks aktif (izin platform tidak diubah),
     * lalu kembalikan konteks sebelumnya. Dipakai saat Super Admin perlu membaca data milik perusahaan
     * lain daripada yang sedang dibuka, mis. menghitung kuota paket perusahaan tujuan. Aman dengan RLS
     * karena database ikut dikunci ke perusahaan tersebut.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runForTenant(int $tenantId, callable $callback): mixed
    {
        return static::runWith(function () use ($tenantId) {
            static::$tenantId = $tenantId;
            static::syncDatabase();
        }, $callback);
    }

    /**
     * @template T
     *
     * @param  callable(): void  $apply
     * @param  callable(): T  $callback
     * @return T
     */
    protected static function runWith(callable $apply, callable $callback): mixed
    {
        $previousTenantId = static::$tenantId;
        $previousPlatformAccess = static::$platformAccess;

        $apply();

        try {
            return $callback();
        } finally {
            static::$tenantId = $previousTenantId;
            static::$platformAccess = $previousPlatformAccess;
            static::syncDatabase();
        }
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
