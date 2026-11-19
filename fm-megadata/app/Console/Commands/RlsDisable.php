<?php

namespace App\Console\Commands;

use App\Support\RowLevelSecurity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RlsDisable extends Command
{
    protected $signature = 'rls:disable';

    protected $description = 'Lepas kebijakan Row Level Security dari semua tabel bertenant (jalan keluar bila terkunci)';

    public function handle(): int
    {
        if (! RowLevelSecurity::isPostgres()) {
            $this->error('RLS hanya tersedia di PostgreSQL.');

            return self::FAILURE;
        }

        $tables = RowLevelSecurity::tenantTables();

        DB::transaction(function () use ($tables) {
            foreach ($tables as $table) {
                foreach (RowLevelSecurity::disableStatements($table) as $statement) {
                    DB::statement($statement);
                }
                $this->line("RLS dilepas: {$table}");
            }
        });

        $this->info(count($tables).' tabel dilepas dari RLS.');

        return self::SUCCESS;
    }
}
