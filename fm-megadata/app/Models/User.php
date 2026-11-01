<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'tenant_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToTenant, HasApiTokens, HasFactory, Notifiable;

    public function isMasterAdmin(): bool
    {
        return $this->role === 'master_admin';
    }

    /**
     * Level hirarki role: makin kecil makin tinggi wewenang.
     * master_admin(0) > super_admin(1) > admin(2) > operator(3)
     */
    public function roleLevel(): int
    {
        return match ($this->role) {
            'master_admin' => 0,
            'super_admin' => 1,
            'admin' => 2,
            default => 3,
        };
    }

    /**
     * Apakah user ini boleh mengelola (edit/hapus/assign role) user lain.
     * Aturan: master admin boleh semua; super admin boleh semua user di
     * tenant-nya sendiri (termasuk super admin lain); selain itu hanya
     * role dengan level lebih rendah.
     */
    public function canManage(User $other): bool
    {
        if ($this->id === $other->id) {
            return true;
        }

        if ($this->isMasterAdmin()) {
            return true;
        }

        if ($this->role === 'super_admin') {
            return $other->tenant_id === $this->tenant_id
                && $other->role !== 'master_admin';
        }

        return $this->roleLevel() < $other->roleLevel();
    }

    /**
     * Apakah user ini boleh menetapkan role tertentu saat membuat/mengedit user.
     * Role master admin hanya dari platform, bukan manajemen user tenant.
     */
    public function canAssignRole(string $role): bool
    {
        if ($this->isMasterAdmin()) {
            return true;
        }

        if ($role === 'master_admin') {
            return false;
        }

        return $this->roleLevel() <= match ($role) {
            'super_admin' => 1,
            'admin' => 2,
            default => 3,
        };
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'master_admin'], true);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'master_admin'], true);
    }

    /**
     * Apakah user ini boleh menyetujui jurnal yang dibuatnya sendiri.
     * Maker-checker: pembuat jurnal tidak boleh menyetujui jurnalnya
     * sendiri. Master admin boleh override (akun darurat platform).
     */
    public function canSelfApprove(): bool
    {
        return $this->isMasterAdmin();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'master_admin' => 'Master Admin',
            'super_admin' => 'Super Admin',
            'admin' => 'Admin Keuangan',
            default => 'Operator',
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
