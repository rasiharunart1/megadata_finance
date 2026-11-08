<?php

namespace App\Providers;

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

        // Branding dinamis: layout app (tenant) memakai nama + logo tenant aktif,
        // fallback ke MEGADATA saat mode platform (atau context kosong).
        View::composer('layouts.app', function ($view) {
            $tenant = TenantContext::tenant();

            $view->with([
                'brandName' => $tenant?->brandName() ?? 'MEGADATA',
                'brandLogoUrl' => $tenant?->brandLogoUrl() ?? asset('images/logo.png'),
                'brandHasCustomLogo' => (bool) $tenant?->hasCustomLogo(),
            ]);
        });
    }
}
