<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Console\Command;

/**
 * Jalan darurat bila pengguna kehilangan ponsel dan kode pemulihan: nonaktifkan 2FA lewat server.
 * Pengguna dengan role wajib 2FA akan diminta mengatur ulang saat login berikutnya.
 */
class ResetTwoFactor extends Command
{
    protected $signature = 'two-factor:reset {email : Email pengguna}';

    protected $description = 'Nonaktifkan 2FA seorang pengguna (darurat: ponsel dan kode pemulihan hilang)';

    public function handle(TwoFactorService $twoFactor): int
    {
        $user = User::withoutGlobalScopes()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $user->hasTwoFactorConfigured()) {
            $this->info('2FA pengguna ini memang belum aktif.');

            return self::SUCCESS;
        }

        $twoFactor->disable($user);

        activity('platform')
            ->performedOn($user)
            ->withProperties(['email' => $user->email, 'via' => 'console'])
            ->log('2FA pengguna direset lewat konsol server');

        $this->info("2FA untuk {$user->email} dinonaktifkan. Minta pengguna mengatur ulang setelah login.");

        return self::SUCCESS;
    }
}
