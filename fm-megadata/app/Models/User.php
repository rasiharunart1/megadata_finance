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
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToTenant, HasApiTokens, HasFactory, Notifiable;

    /**
     * Super Admin SaaS: akun platform (tanpa tenant) yang mengelola semua tenant.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Admin tenant: pemilik/admin keuangan dalam sebuah tenant.
     * Super Admin SaaS juga dianggap admin agar bisa mengelola tenant
     * ketika masuk lewat context switcher.
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    /**
     * Owner perusahaan: hanya boleh melihat (data, laporan, log). Tidak bisa
     * membuat, mengubah, menghapus, atau menyetujui apa pun.
     */
    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /**
     * Level hirarki role: makin kecil makin tinggi wewenang.
     * super_admin(0) > admin(1) > owner(2)
     */
    public function roleLevel(): int
    {
        return match ($this->role) {
            'super_admin' => 0,
            'admin' => 1,
            default => 2,
        };
    }

    /**
     * Apakah user ini boleh mengelola (edit/hapus/assign role) user lain.
     * Aturan: super admin SaaS boleh semua; admin tenant boleh semua user
     * di tenant-nya sendiri (termasuk admin lain); selain itu hanya role
     * dengan level lebih rendah.
     */
    public function canManage(User $other): bool
    {
        if ($this->id === $other->id) {
            return true;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->role === 'admin') {
            return $other->tenant_id === $this->tenant_id
                && $other->role !== 'super_admin';
        }

        return $this->roleLevel() < $other->roleLevel();
    }

    /**
     * Apakah user ini boleh menetapkan role tertentu saat membuat/mengedit user.
     * Role super_admin (SaaS) hanya dibuat lewat platform/seeder, bukan
     * lewat manajemen user tenant.
     */
    public function canAssignRole(string $role): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($role === 'super_admin') {
            return false;
        }

        return $this->roleLevel() <= match ($role) {
            'admin' => 1,
            default => 2,
        };
    }

    /**
     * Apakah user ini boleh menyetujui jurnal yang dibuatnya sendiri.
     * Satu perusahaan hanya punya admin (CRUD + approval) dan owner (lihat saja),
     * jadi admin mengonfirmasi jurnal yang ia input sendiri.
     */
    public function canSelfApprove(): bool
    {
        return $this->isAdmin();
    }

    /**
     * 2FA berlaku untuk akun ini: fitur dinyalakan (TWO_FACTOR_ENABLED) dan pengguna sudah mengaktifkannya.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return config('security.two_factor.enabled') && $this->hasTwoFactorConfigured();
    }

    /**
     * Pengguna pernah menyelesaikan pengaturan 2FA (terlepas dari saklar fitur). Dipakai untuk membersihkan/mereset.
     */
    public function hasTwoFactorConfigured(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Role ini wajib memakai 2FA (config security.two_factor.required_roles).
     */
    public function requiresTwoFactor(): bool
    {
        return config('security.two_factor.enabled') && in_array($this->role, (array) config('security.two_factor.required_roles', []), true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin SaaS',
            'admin' => 'Admin',
            default => 'Owner',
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
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }
}
