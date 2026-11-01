<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);

        // Tenant context + blokir tenant suspended untuk semua request web.
        // Priority: harus jalan SEBELUM SubstituteBindings agar route model
        // binding (jurnal, akun, dll.) sudah ter-scope tenant saat resolve.
        $middleware->web(append: [
            \App\Http\Middleware\SetTenantContext::class,
            \App\Http\Middleware\EnsureTenantActive::class,
        ]);
        $middleware->priority([
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Http\Middleware\SetTenantContext::class,
            \App\Http\Middleware\EnsureTenantActive::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        // Security headers untuk semua response (web + api)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Trust proxy headers (X-Forwarded-Proto, dll.) dari Cloudflare/nginx.
        // Tanpa ini Laravel menganggap request http (CF -> origin via http),
        // sehingga route()/url() menghasilkan http:// -> mixed-content warning
        // dan body POST hilang saat redirect http -> https (menyebabkan 405).
        $middleware->trustProxies(at: '*');

        // Pakai HTTPS untuk semua URL yang dibuat app (route(), asset(), dll.)
        // saat production di belakang reverse proxy (Cloudflare/nginx).
        // Mencegah form submit ke http:// (warning "not secure" + 405 saat
        // redirect karena body POST hilang).
        // Catatan: env() tidak boleh dipanggil sebelum konfigurasi dimuat
        // (bootstrap), jadi cek via variabel server yang aman.
        if (($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'local') === 'production') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Rate limit global untuk API
        $middleware->throttleApi('60,1');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
