<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Operasi keamanan akun. Password tidak pernah disimpan dalam bentuk yang bisa dibaca kembali:
 * administrator hanya bisa MENGGANTI password (password sementara tampil sekali), bukan melihatnya.
 */
class AccountSecurityService
{
    /**
     * Password sementara acak yang memenuhi aturan kekuatan (huruf besar, kecil, angka, simbol),
     * tanpa karakter yang mudah tertukar (0/O, 1/l/I).
     */
    public function temporaryPassword(int $length = 14): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '!@#$%&*?';
        $all = $upper.$lower.$digits.$symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        shuffle($chars);

        return implode('', $chars);
    }

    /**
     * Ganti password dengan password sementara, wajibkan user menggantinya sendiri,
     * dan cabut semua akses yang sedang berjalan (sesi, token API, "ingat saya").
     *
     * @return string password sementara (hanya untuk ditampilkan sekali kepada administrator)
     */
    public function resetWithTemporaryPassword(User $user): string
    {
        $temporary = $this->temporaryPassword();

        $user->forceFill([
            'password' => Hash::make($temporary),
            'must_change_password' => true,
            'password_changed_at' => null,
        ])->save();

        $this->revokeAccess($user);

        return $temporary;
    }

    /**
     * Cabut semua sesi aktif, token API, dan token "ingat saya" milik user.
     */
    public function revokeAccess(User $user): void
    {
        $user->tokens()->delete();
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    /**
     * Tandai bahwa pemilik akun sendiri baru saja mengganti passwordnya.
     */
    public function markPasswordChangedByOwner(User $user): void
    {
        $user->forceFill([
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();
    }
}
