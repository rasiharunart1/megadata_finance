<?php

namespace App\Providers;

use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Parameter ID model wajib angka. Tanpa ini, URL seperti /journals/abc membuat
        // PostgreSQL gagal casting bigint (SQLSTATE 22P02) dan berujung error 500, bukan 404.
        Route::patterns(array_fill_keys([
            'account', 'asset', 'activity', 'invoice', 'journal', 'journal_template',
            'plan', 'tenant', 'tax_rate', 'user',
        ], '[0-9]+'));

        // Proses konsol (migrate, queue, schedule, arsip) tepercaya: boleh lintas perusahaan bila RLS aktif.
        if ($this->app->runningInConsole()) {
            TenantContext::allowPlatformAccess(true);
        }

        // Konteks perusahaan dipasang middleware di awal request, saat pengguna masih tamu.
        // Begitu login berhasil di tengah request, pasang ulang agar log login lolos RLS.
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                TenantContext::applyForUser($event->user);
            }
        });

        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('super_admin', fn (User $user) => $user->isSuperAdmin());

        // Branding dinamis: layout app (tenant) dan halaman error memakai nama + logo tenant aktif,
        // fallback ke nama merek bawaan saat mode platform (atau context kosong).
        View::composer(['layouts.app', 'errors.*', 'errors::*'], function ($view) {
            $tenant = TenantContext::tenant();

            if (! $tenant && auth()->check()) {
                $user = auth()->user();
                if ($user->tenant_id) {
                    $tenant = $user->tenant;
                } elseif ($user->isSuperAdmin() && session()->has('tenant_context_id')) {
                    $tenantId = session()->get('tenant_context_id');
                    $tenant = is_numeric($tenantId) ? Tenant::find((int) $tenantId) : null;
                }
            }

            $view->with([
                'brandName' => $tenant?->brandName() ?? PlatformSetting::platformName(),
                'brandLogoUrl' => $tenant?->brandLogoUrl() ?? PlatformSetting::platformLogoUrl(),
                'brandHasCustomLogo' => $tenant ? (bool) $tenant->hasCustomLogo() : PlatformSetting::hasCustomLogo(),
            ]);
        });
    }
}
