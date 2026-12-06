<?php

namespace App\Services;

use App\Mail\NewTenantRegistrationMail;
use App\Mail\TenantApprovedMail;
use App\Mail\TenantRegisteredMail;
use App\Mail\TenantRejectedMail;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Pendaftaran perusahaan mandiri:
 *
 *   form daftar ──► OTP ke email (data form disimpan terenkripsi bersama kode)
 *        ──► kode benar ──► perusahaan dibuat berstatus "pending" + admin-nya
 *        ──► Super Admin menyetujui (boleh mengganti paket) atau menolak (dengan alasan)
 *        ──► perusahaan disetujui baru bisa memakai fitur aplikasi.
 *
 * Tidak ada masa trial: paket yang dipilih pendaftar adalah paket berbayar yang aktif.
 */
class TenantRegistrationService
{
    public function __construct(private readonly TenantOnboardingService $onboarding) {}

    /**
     * Paket yang boleh dipilih saat mendaftar: aktif dan berbayar (paket gratis/trial tidak ditawarkan).
     *
     * @return Collection<int, Plan>
     */
    public function selectablePlans()
    {
        return Plan::where('is_active', true)
            ->where('price_monthly', '>', 0)
            ->orderBy('price_monthly')
            ->get();
    }

    /**
     * Data form yang disimpan bersama kode OTP sampai email terverifikasi.
     * Password langsung di-hash; teks aslinya tidak pernah disimpan.
     *
     * @param  array{company_name: string, admin_name: string, phone?: ?string, plan_id: int|string, password: string}  $data
     * @return array<string, mixed>
     */
    public function pendingPayload(array $data): array
    {
        return [
            'company_name' => $data['company_name'],
            'admin_name' => $data['admin_name'],
            'phone' => $data['phone'] ?? null,
            'plan_id' => (int) $data['plan_id'],
            'password_hash' => Hash::make($data['password']),
        ];
    }

    /**
     * Email sudah terverifikasi: buat perusahaan berstatus menunggu persetujuan beserta admin-nya.
     * Berjalan sebagai platform karena pendaftar belum punya perusahaan (RLS menolak tanpa konteks).
     *
     * @param  array<string, mixed>  $payload  hasil pendingPayload()
     */
    public function complete(string $email, array $payload, ?string $ip = null): User
    {
        [$tenant, $user] = TenantContext::runAsPlatform(fn () => DB::transaction(function () use ($email, $payload) {
            $tenant = $this->onboarding->createTenant([
                'name' => $payload['company_name'],
                'company_name' => $payload['company_name'],
                'plan_id' => $payload['plan_id'],
                'contact_email' => $email,
                'contact_phone' => $payload['phone'] ?? null,
                'admin_name' => $payload['admin_name'],
                'admin_email' => $email,
                'admin_password_hash' => $payload['password_hash'],
            ]);

            $tenant->forceFill([
                'approval_status' => Tenant::APPROVAL_PENDING,
                'self_registered' => true,
            ])->save();

            $user = User::where('tenant_id', $tenant->id)->where('email', $email)->firstOrFail();
            // Email sudah terbukti lewat OTP.
            $user->forceFill(['email_verified_at' => now()])->save();

            return [$tenant, $user];
        }));

        TenantContext::runAsPlatform(fn () => activity('platform')
            ->performedOn($tenant)
            ->causedBy($user)
            ->withProperties(['email' => $email, 'plan' => $tenant->plan?->name, 'ip' => $ip])
            ->log('Pendaftaran perusahaan baru: '.$tenant->name));

        Mail::to($email)->queue(new TenantRegisteredMail($tenant, $user));

        $superAdmins = User::where('role', 'super_admin')->where('is_active', true)->pluck('email')->all();
        if ($superAdmins !== []) {
            Mail::to($superAdmins)->queue(new NewTenantRegistrationMail($tenant, $user));
        }

        return $user;
    }

    /** Setujui perusahaan. Paket boleh diganti Super Admin saat menyetujui. */
    public function approve(Tenant $tenant, User $approver, ?int $planId = null): void
    {
        DB::transaction(function () use ($tenant, $approver, $planId) {
            $tenant->forceFill([
                'approval_status' => Tenant::APPROVAL_APPROVED,
                'approved_at' => now(),
                'approved_by' => $approver->id,
                'rejected_at' => null,
                'rejection_reason' => null,
                'is_active' => true,
                'plan_id' => $planId ?? $tenant->plan_id,
            ])->save();
        });

        activity('platform')
            ->performedOn($tenant)
            ->causedBy($approver)
            ->withProperties(['plan' => $tenant->fresh('plan')->plan?->name])
            ->log('Perusahaan disetujui: '.$tenant->name);

        foreach ($this->adminEmails($tenant) as $email) {
            Mail::to($email)->queue(new TenantApprovedMail($tenant));
        }
    }

    /** Tolak pendaftaran perusahaan dengan alasan yang dikirim ke pendaftar. */
    public function reject(Tenant $tenant, User $approver, string $reason): void
    {
        $tenant->forceFill([
            'approval_status' => Tenant::APPROVAL_REJECTED,
            'rejected_at' => now(),
            'rejection_reason' => $reason,
            'approved_at' => null,
            'approved_by' => null,
        ])->save();

        activity('platform')
            ->performedOn($tenant)
            ->causedBy($approver)
            ->withProperties(['reason' => $reason])
            ->log('Pendaftaran perusahaan ditolak: '.$tenant->name);

        foreach ($this->adminEmails($tenant) as $email) {
            Mail::to($email)->queue(new TenantRejectedMail($tenant, $reason));
        }
    }

    /** @return list<string> */
    protected function adminEmails(Tenant $tenant): array
    {
        return User::where('tenant_id', $tenant->id)
            ->where('role', 'admin')
            ->where('is_active', true)
            ->pluck('email')
            ->values()
            ->all();
    }
}
