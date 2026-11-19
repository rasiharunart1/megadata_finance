<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Tambah security headers ke semua response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Data keuangan perusahaan bersifat privat: jangan diindeks mesin pencari (HTML, PDF, Excel, JSON).
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        $this->applyContentSecurityPolicy($response);

        // HSTS hanya saat HTTPS (production)
        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function applyContentSecurityPolicy(Response $response): void
    {
        $mode = config('security.csp.mode', 'enforce');

        if ($mode === 'off') {
            return;
        }

        // Server dev Vite (public/hot) harus boleh memuat modul dan koneksi HMR.
        $dev = [];
        if (is_file(public_path('hot'))) {
            $origin = rtrim(trim((string) file_get_contents(public_path('hot'))), '/');
            $dev = array_filter([$origin, str_replace(['http://', 'https://'], ['ws://', 'wss://'], $origin)]);
        }

        $csp = config('security.csp');

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' ".implode(' ', array_merge($csp['script_src'], $dev)),
            "style-src 'self' 'unsafe-inline' ".implode(' ', array_merge($csp['style_src'], $dev)),
            "font-src 'self' data: ".implode(' ', $csp['font_src']),
            "img-src 'self' data: blob: ".implode(' ', $csp['img_src']),
            "connect-src 'self' ".implode(' ', array_merge($csp['connect_src'], $dev)),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];

        $header = $mode === 'report-only' ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
        $response->headers->set($header, implode('; ', $directives));
    }
}
