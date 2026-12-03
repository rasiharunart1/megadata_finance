<?php

use App\Http\Middleware\EnsureCompanyContext;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTenantActive;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\RequireTwoFactorSetup;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\URL;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'company' => EnsureCompanyContext::class,
        ]);

        // Tenant context + blokir tenant suspended untuk semua request web.
        // Priority: harus jalan SEBELUM SubstituteBindings agar route model
        // binding (jurnal, akun, dll.) sudah ter-scope tenant saat resolve.
        $middleware->web(append: [
            SetTenantContext::class,
            EnsureTenantActive::class,
            RequirePasswordChange::class,
            RequireTwoFactorSetup::class,
        ]);
        $middleware->priority([
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            AuthenticatesRequests::class,
            SetTenantContext::class,
            EnsureTenantActive::class,
            RequirePasswordChange::class,
            RequireTwoFactorSetup::class,
            SubstituteBindings::class,
        ]);

        // Security headers untuk semua response (web + api)
        $middleware->append(SecurityHeaders::class);

        // Trust proxy headers (X-Forwarded-Proto, dll.) dari Cloudflare/nginx.
        // Tanpa ini Laravel menganggap request http (CF -> origin via http),
        // sehingga route()/url() menghasilkan http:// -> mixed-content warning
        // dan body POST hilang saat redirect http -> https (menyebabkan 405).
        // X-Forwarded-Host sengaja TIDAK dipercaya: Cloudflare/nginx meneruskan header Host asli,
        // sedangkan X-Forwarded-Host bisa dipalsukan klien untuk membelokkan URL yang dibuat aplikasi.
        // TRUSTED_PROXIES (opsional, dipisah koma) membatasi IP proxy; default semua.
        $trustedProxies = $_ENV['TRUSTED_PROXIES'] ?? $_SERVER['TRUSTED_PROXIES'] ?? '*';
        $middleware->trustProxies(
            at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Pakai HTTPS untuk semua URL yang dibuat app (route(), asset(), dll.)
        // saat production di belakang reverse proxy (Cloudflare/nginx).
        // Mencegah form submit ke http:// (warning "not secure" + 405 saat
        // redirect karena body POST hilang).
        // Catatan: env() tidak boleh dipanggil sebelum konfigurasi dimuat
        // (bootstrap), jadi cek via variabel server yang aman.
        if (($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'local') === 'production') {
            URL::forceScheme('https');
        }

        // Rate limit global untuk API
        $middleware->throttleApi('60,1');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
