<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountSecurityService;
use Illuminate\Console\Command;

/**
 * Jalan darurat lewat server, terutama bagi Super Admin yang lupa password (tidak ada admin di atasnya).
 */
class ResetUserPassword extends Command
{
    protected $signature = 'user:reset-password {email : Email pengguna}';

    protected $description = 'Reset password seorang pengguna ke password sementara (wajib diganti saat login berikutnya)';

    public function handle(AccountSecurityService $security): int
    {
        $user = User::withoutGlobalScopes()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }

        $temporary = $security->resetWithTemporaryPassword($user);

        activity('platform')
            ->performedOn($user)
            ->withProperties(['email' => $user->email, 'via' => 'console'])
            ->log("Password {$user->email} direset lewat konsol server");

        $this->info("Password sementara untuk {$user->email}:");
        $this->line($temporary);
        $this->warn('Catat sekarang; tidak akan ditampilkan lagi. Pengguna wajib menggantinya saat login.');

        return self::SUCCESS;
    }
}
