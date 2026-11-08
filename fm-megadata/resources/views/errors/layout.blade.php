<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('code', 'Error') · @yield('title', 'Terjadi Kesalahan') — {{ $brandName ?? config('app.name', 'MEGADATA') }}</title>

        <!-- Fonts: DM Sans (body) + Space Grotesk (heading) + JetBrains Mono (angka) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700|space-grotesk:500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts & Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Anti-FOUC: pasang tema sebelum paint -->
        <script>
            (function () {
                try {
                    var t = localStorage.getItem('theme');
                    if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                        document.documentElement.classList.add('dark');
                    }
                } catch (e) { /* noop */ }
            })();
        </script>

        <style>
            /* Fallback styling jika assets Vite sedang loading atau terhambat */
            body {
                font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            }
            .font-heading {
                font-family: 'Space Grotesk', sans-serif;
            }
            .font-mono {
                font-family: 'JetBrains Mono', monospace;
            }
        </style>
    </head>
    @php
        $tenant = \App\Support\TenantContext::tenant();
        $brandName = $brandName ?? $tenant?->brandName() ?? config('app.name', 'MEGADATA');
        $brandLogoUrl = $brandLogoUrl ?? $tenant?->brandLogoUrl() ?? asset('images/logo.png');
        $brandHasCustomLogo = $brandHasCustomLogo ?? (bool) $tenant?->hasCustomLogo();

        // Tentukan link tujuan dashboard yang paling tepat
        $user = Auth::user();
        if ($user) {
            $dashboardUrl = ($user->isSuperAdmin() && ! session('tenant_context_id'))
                ? route('platform.dashboard')
                : route('dashboard');
            $dashboardLabel = 'Kembali ke Dashboard';
        } else {
            $dashboardUrl = route('login');
            $dashboardLabel = 'Masuk ke Akun (Login)';
        }
    @endphp
    <body class="font-sans antialiased bg-surface text-slate-800 dark:text-slate-100 min-h-screen flex flex-col justify-between p-4 sm:p-6 transition-colors duration-200">
        <!-- Header bar: Branding & Theme Switcher -->
        <header class="w-full max-w-5xl mx-auto flex items-center justify-between py-2 sm:py-4">
            <a href="{{ $dashboardUrl }}" class="flex items-center gap-3 group focus:outline-none focus:ring-2 focus:ring-brand-500 rounded-lg p-1" title="Menuju Beranda">
                @if (! $brandHasCustomLogo)
                    <img src="{{ asset('images/logo.png') }}" alt="{{ $brandName }}" class="h-9 sm:h-10 w-auto object-contain select-none dark:hidden" draggable="false">
                    <img src="{{ asset('images/logo-light.png') }}" alt="{{ $brandName }}" class="h-9 sm:h-10 w-auto object-contain select-none hidden dark:block" draggable="false">
                @else
                    <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }}" class="h-9 sm:h-10 w-auto object-contain select-none rounded" draggable="false">
                @endif
                <div class="flex flex-col">
                    <span class="font-heading font-bold text-sm sm:text-base tracking-tight text-slate-900 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-400 transition-colors">
                        {{ $brandName }}
                    </span>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400 uppercase tracking-[0.2em] font-semibold">
                        ISP Finance Management
                    </span>
                </div>
            </a>

            <!-- Tombol Toggle Tema Gelap / Terang -->
            <button type="button" onclick="toggleTheme()" class="btn-secondary !p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 border border-slate-200 dark:border-slate-700 transition" aria-label="Ganti tema gelap/terang" title="Ganti tema gelap/terang">
                <svg class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </button>
        </header>

        <!-- Main Content: Error Card -->
        <main class="flex-1 flex items-center justify-center py-6 sm:py-12">
            <div class="w-full max-w-xl">
                <div class="card p-6 sm:p-10 text-center relative overflow-hidden shadow-card-lg border border-slate-200/80 dark:border-slate-800/80 bg-white/95 dark:bg-slate-900/90 backdrop-blur-sm rounded-3xl">
                    <!-- Subtle background glow element -->
                    <div class="absolute -top-24 -left-24 w-48 h-48 @yield('glow-color', 'bg-brand-500/10 dark:bg-brand-400/10') rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-24 -right-24 w-48 h-48 @yield('glow-color', 'bg-brand-500/10 dark:bg-brand-400/10') rounded-full blur-3xl pointer-events-none"></div>

                    <!-- Visual Icon / Illustration -->
                    <div class="inline-flex items-center justify-center mb-6">
                        @yield('icon')
                    </div>

                    <!-- Status Code Badge -->
                    <div class="mb-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-mono font-bold tracking-wider uppercase border @yield('badge-classes', 'bg-brand-50 text-brand-700 border-brand-200 dark:bg-brand-950/60 dark:text-brand-300 dark:border-brand-800')">
                            <span class="w-1.5 h-1.5 rounded-full @yield('dot-color', 'bg-brand-500')"></span>
                            HTTP @yield('code', '500')
                        </span>
                    </div>

                    <!-- Title -->
                    <h1 class="font-heading text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight mb-3">
                        @yield('title', 'Terjadi Kesalahan')
                    </h1>

                    <!-- Custom Message from Exception (if provided) -->
                    @php
                        $customMessage = $exception?->getMessage();
                    @endphp
                    @if (!empty($customMessage) && $customMessage !== 'Server Error' && $customMessage !== 'Not Found' && $customMessage !== 'Forbidden' && $customMessage !== 'Unauthorized')
                        <div class="mb-4 text-left p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-200 text-xs sm:text-sm flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div class="flex-1 break-words">
                                <span class="font-semibold block mb-0.5">Catatan Sistem:</span>
                                <span>{{ $customMessage }}</span>
                            </div>
                        </div>
                    @endif

                    <!-- Detailed Description -->
                    <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed max-w-md mx-auto mb-8">
                        @yield('message', 'Permintaan Anda tidak dapat diproses saat ini. Silakan coba kembali beberapa saat lagi.')
                    </p>

                    <!-- Contextual Assistance / Extra note -->
                    @hasSection('hint')
                        <div class="mb-8 p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 leading-normal">
                            @yield('hint')
                        </div>
                    @endif

                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                        <a href="{{ $dashboardUrl }}" class="btn-primary w-full sm:w-auto inline-flex items-center justify-center gap-2 !px-5 !py-2.5 shadow-brand text-sm font-medium">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            {{ $dashboardLabel }}
                        </a>

                        <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ $dashboardUrl }}'" class="btn-secondary w-full sm:w-auto inline-flex items-center justify-center gap-2 !px-4 !py-2.5 text-sm font-medium">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            Kembali
                        </button>

                        @yield('extra-action')
                    </div>
                </div>

                <!-- Debug info for local environment -->
                @if (config('app.debug') && isset($exception) && $exception?->getFile())
                    <div class="mt-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/60 text-left text-xs text-rose-900 dark:text-rose-200 overflow-x-auto">
                        <div class="font-mono font-bold mb-1 flex items-center justify-between">
                            <span>MODE DEBUG AKTIF (Pengembang)</span>
                            <span class="text-[10px] uppercase bg-rose-200 dark:bg-rose-900 px-2 py-0.5 rounded">Local / Debug</span>
                        </div>
                        <div class="font-mono text-[11px] text-rose-700 dark:text-rose-300 mb-1">
                            {{ get_class($exception) }} (Code {{ $exception->getCode() }})
                        </div>
                        <div class="font-mono text-[11px] text-slate-600 dark:text-slate-400 break-all">
                            {{ $exception->getFile() }}:{{ $exception->getLine() }}
                        </div>
                    </div>
                @endif
            </div>
        </main>

        <!-- Footer -->
        <footer class="w-full max-w-5xl mx-auto py-4 text-center text-xs text-slate-400 dark:text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-200/60 dark:border-slate-800/60 mt-4">
            <div>
                &copy; {{ date('Y') }} <span class="font-medium text-slate-600 dark:text-slate-400">{{ $brandName }}</span>. Hak cipta dilindungi undang-undang.
            </div>
            <div class="flex items-center gap-4 text-[11px]">
                <span class="inline-flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-medium">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Sistem Beroperasi
                </span>
                <span class="text-slate-300 dark:text-slate-700">•</span>
                <a href="{{ route('docs.index') }}" class="hover:text-brand-600 dark:hover:text-brand-400 transition-colors">Panduan Sistem</a>
            </div>
        </footer>
    </body>
</html>