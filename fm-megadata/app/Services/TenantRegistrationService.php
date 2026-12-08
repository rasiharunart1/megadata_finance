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
 * Coba gratis: pendaftar boleh mencentang "coba gratis" untuk paket pilihannya. Masa coba
 * SELF_SIGNUP_TRIAL_DAYS hari dihitung sejak disetujui; setelah lewat, EnsureTenantActive mengunci
 * fitur sampai pembayaran dikonfirmasi (confirmPayment: sekarang manual oleh Super Admin,
 * nanti dari callback payment gateway).
 */
class TenantRegistrationService
{
    /** Lama masa coba gratis (hari) untuk perusahaan daftar mandiri. */
    public const SELF_SIGNUP_TRIAL_DAYS = 7;

    public function __construct(private readonly TenantOnboardingService $onboarding) {}

    /**
     * Paket yang boleh dipilih saat mendaftar: semua paket aktif, dari yang termurah
     * (Trial gratis lebih dulu, lalu paket berbayar).
     *
     * @return Collection<int, Plan>
     */
    public function selectablePlans()
    {
        return Plan::where('is_active', true)
            ->orderBy('price_monthly')
            ->orderBy('id')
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
            'free_trial' => (bool) ($data['free_trial'] ?? false),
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

            // trial_ends_at terisi = pendaftar minta coba gratis; tanggal pastinya dihitung ulang saat disetujui.
            $tenant->forceFill([
                'approval_status' => Tenant::APPROVAL_PENDING,
                'self_registered' => true,
                'trial_ends_at' => ! empty($payload['free_trial']) ? now()->addDays(self::SELF_SIGNUP_TRIAL_DAYS) : null,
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

    /**
     * Setujui perusahaan. Paket boleh diganti Super Admin saat menyetujui.
     * Pendaftar yang minta coba gratis (atau paket Trial): masa coba mulai dihitung sekarang.
     * Tanpa coba gratis: langsung aktif penuh (pembayaran diurus di luar aplikasi).
     */
    public function approve(Tenant $tenant, User $approver, ?int $planId = null): void
    {
        DB::transaction(function () use ($tenant, $approver, $planId) {
            $plan = Plan::find($planId ?? $tenant->plan_id);
            $wantsTrial = $tenant->trial_ends_at !== null || $plan?->isDefault() === true;

            $tenant->forceFill([
                'trial_ends_at' => $wantsTrial ? now()->addDays(self::SELF_SIGNUP_TRIAL_DAYS) : null,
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

    /**
     * Pembayaran paket dikonfirmasi: masa coba selesai dan fitur terbuka penuh.
     * Saat ini dipanggil Super Admin ("Tandai sudah bayar"); nanti juga dari callback payment gateway.
     */
    public function confirmPayment(Tenant $tenant, ?User $confirmedBy = null, array $meta = []): void
    {
        $tenant->forceFill(['trial_ends_at' => null])->save();

        $log = activity('platform')->performedOn($tenant)->withProperties($meta + ['plan' => $tenant->plan?->name]);
        if ($confirmedBy) {
            $log->causedBy($confirmedBy);
        }
        $log->log('Pembayaran dikonfirmasi: '.$tenant->name);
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
