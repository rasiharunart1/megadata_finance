<?php

namespace App\Console\Commands;

use App\Support\RowLevelSecurity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RlsEnable extends Command
{
    protected $signature = 'rls:enable {--force : Lanjutkan walau role database saat ini superuser/BYPASSRLS}';

    protected $description = 'Pasang kebijakan Row Level Security PostgreSQL pada semua tabel bertenant';

    public function handle(): int
    {
        if (! RowLevelSecurity::isPostgres()) {
            $this->error('RLS hanya tersedia di PostgreSQL.');

            return self::FAILURE;
        }

        if (! config('security.rls.enabled')) {
            $this->error('Set RLS_ENABLED=true di .env lebih dulu. Tanpa itu aplikasi tidak mengirim konteks perusahaan dan akan terkunci.');

            return self::FAILURE;
        }

        $role = RowLevelSecurity::currentRole();
        if (($role['superuser'] || $role['bypass_rls']) && ! $this->option('force')) {
            $this->warn("Role '{$role['name']}' adalah superuser/BYPASSRLS: kebijakan akan dipasang tetapi TIDAK berlaku untuk role ini.");
            $this->warn('Pasang dengan role pemilik biasa, lalu jalankan aplikasi dengan role non-superuser (tools/ops/postgres-roles.sql).');
            $this->line('Gunakan --force bila memang ingin memasang kebijakan memakai role ini.');

            return self::FAILURE;
        }

        $tables = RowLevelSecurity::tenantTables();

        DB::transaction(function () use ($tables) {
            foreach ($tables as $table) {
                foreach (RowLevelSecurity::enableStatements($table) as $statement) {
                    DB::statement($statement);
                }
                $this->line("RLS aktif: {$table}");
            }
        });

        $this->info(count($tables).' tabel dilindungi RLS.');

        return self::SUCCESS;
    }
}
