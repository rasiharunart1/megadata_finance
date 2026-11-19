<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Row Level Security PostgreSQL sebagai lapis kedua isolasi antar perusahaan.
 *
 * Aplikasi mengirim konteks lewat dua variabel sesi: app.tenant_id dan app.rls_bypass
 * (lihat TenantContext). Tanpa konteks, kebijakan MENOLAK semua baris. Berlaku hanya untuk
 * role database yang bukan superuser dan tanpa atribut BYPASSRLS; karena itu tabel diberi FORCE
 * agar pemilik tabel pun tunduk (kecuali bila bypass diaktifkan secara eksplisit oleh aplikasi).
 */
class RowLevelSecurity
{
    public const POLICY = 'tenant_isolation';

    public static function isPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }

    /**
     * Semua tabel biasa yang punya kolom tenant_id, kecuali yang dikecualikan.
     *
     * @return array<int, string>
     */
    public static function tenantTables(): array
    {
        $excluded = (array) config('security.rls.excluded_tables', []);

        return collect(DB::select(
            "select c.table_name
               from information_schema.columns c
               join information_schema.tables t on t.table_schema = c.table_schema and t.table_name = c.table_name
              where c.table_schema = current_schema()
                and c.column_name = 'tenant_id'
                and t.table_type = 'BASE TABLE'
              order by c.table_name"
        ))
            ->pluck('table_name')
            ->reject(fn (string $table) => in_array($table, $excluded, true))
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function enableStatements(string $table): array
    {
        $expression = "current_setting('app.rls_bypass', true) = 'on' OR tenant_id = NULLIF(current_setting('app.tenant_id', true), '')::bigint";

        return [
            "ALTER TABLE \"{$table}\" ENABLE ROW LEVEL SECURITY",
            "ALTER TABLE \"{$table}\" FORCE ROW LEVEL SECURITY",
            'DROP POLICY IF EXISTS '.self::POLICY." ON \"{$table}\"",
            'CREATE POLICY '.self::POLICY." ON \"{$table}\" USING ({$expression}) WITH CHECK ({$expression})",
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function disableStatements(string $table): array
    {
        return [
            'DROP POLICY IF EXISTS '.self::POLICY." ON \"{$table}\"",
            "ALTER TABLE \"{$table}\" NO FORCE ROW LEVEL SECURITY",
            "ALTER TABLE \"{$table}\" DISABLE ROW LEVEL SECURITY",
        ];
    }

    /**
     * @return array<string, array{rls: bool, forced: bool, policy: bool}>
     */
    public static function status(): array
    {
        $result = [];

        foreach (self::tenantTables() as $table) {
            $row = DB::selectOne(
                'select c.relrowsecurity as rls, c.relforcerowsecurity as forced,
                        exists(select 1 from pg_policies p where p.schemaname = current_schema() and p.tablename = c.relname and p.policyname = ?) as policy
                   from pg_class c
                   join pg_namespace n on n.oid = c.relnamespace
                  where n.nspname = current_schema() and c.relname = ?',
                [self::POLICY, $table]
            );

            $result[$table] = ['rls' => (bool) $row->rls, 'forced' => (bool) $row->forced, 'policy' => (bool) $row->policy];
        }

        return $result;
    }

    /**
     * @return array{name: string, superuser: bool, bypass_rls: bool}
     */
    public static function currentRole(): array
    {
        $row = DB::selectOne('select current_user as name, r.rolsuper as superuser, r.rolbypassrls as bypass from pg_roles r where r.rolname = current_user');

        return ['name' => $row->name, 'superuser' => (bool) $row->superuser, 'bypass_rls' => (bool) $row->bypass];
    }
}
