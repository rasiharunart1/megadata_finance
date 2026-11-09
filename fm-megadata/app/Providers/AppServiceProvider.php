<?php

namespace App\Providers;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('super_admin', fn (User $user) => $user->isSuperAdmin());

        // Branding dinamis: layout app (tenant) dan halaman error memakai nama + logo tenant aktif,
        // fallback ke MEGADATA saat mode platform (atau context kosong).
        View::composer(['layouts.app', 'errors.*', 'errors::*'], function ($view) {
            $tenant = TenantContext::tenant();

            if (! $tenant && auth()->check()) {
                $user = auth()->user();
                if ($user->tenant_id) {
                    $tenant = $user->tenant;
                } elseif ($user->isSuperAdmin() && session()->has('tenant_context_id')) {
                    $tenantId = session()->get('tenant_context_id');
                    $tenant = is_numeric($tenantId) ? \App\Models\Tenant::find((int) $tenantId) : null;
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
