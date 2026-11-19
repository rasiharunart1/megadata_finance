<?php

namespace App\Console\Commands;

use App\Support\RowLevelSecurity;
use Illuminate\Console\Command;

/**
 * Pemeriksaan kesiapan RLS: role database, kebijakan di tiap tabel bertenant, dan tabel baru yang belum terlindungi.
 */
class RlsCheck extends Command
{
    protected $signature = 'rls:check';

    protected $description = 'Periksa status Row Level Security dan role database';

    public function handle(): int
    {
        if (! RowLevelSecurity::isPostgres()) {
            $this->warn('Database bukan PostgreSQL; RLS tidak berlaku.');

            return self::SUCCESS;
        }

        $problems = 0;

        $role = RowLevelSecurity::currentRole();
        $this->line("Role database : {$role['name']}");
        $this->line('Konfigurasi   : RLS_ENABLED='.(config('security.rls.enabled') ? 'true' : 'false'));

        if ($role['superuser'] || $role['bypass_rls']) {
            $this->warn('Role ini superuser/BYPASSRLS, jadi RLS tidak melindungi koneksi ini. Pakai role aplikasi non-superuser.');
        } else {
            $this->info('Role non-superuser tanpa BYPASSRLS: tunduk pada kebijakan RLS.');
        }

        $rows = [];
        foreach (RowLevelSecurity::status() as $table => $state) {
            $ok = $state['rls'] && $state['forced'] && $state['policy'];
            $rows[] = [$table, $state['rls'] ? 'ya' : 'tidak', $state['forced'] ? 'ya' : 'tidak', $state['policy'] ? 'ya' : 'tidak', $ok ? 'OK' : 'BELUM'];
            if (! $ok) {
                $problems++;
            }
        }

        $this->table(['Tabel', 'RLS', 'FORCE', 'Kebijakan', 'Status'], $rows);

        if ($problems > 0) {
            $this->error("{$problems} tabel bertenant belum terlindungi. Jalankan: php artisan rls:enable");

            return self::FAILURE;
        }

        $this->info('Semua tabel bertenant terlindungi.');

        return self::SUCCESS;
    }
}
