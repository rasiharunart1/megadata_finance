<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow, noarchive">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk · {{ config('app.name', 'MEGADATA') }}</title>

        <!-- Fonts: DM Sans (body) + Space Grotesk (heading) + JetBrains Mono (angka) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700|space-grotesk:500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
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
    </head>
    <body class="font-sans antialiased bg-surface">
        <!-- Toggle tema -->
        <button type="button" onclick="toggleTheme()" class="btn-secondary !px-2 !py-1.5 fixed top-4 right-4 z-50" aria-label="Ganti tema gelap/terang" title="Ganti tema gelap/terang">
            <svg class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        </button>

        <div class="min-h-screen flex flex-col items-center justify-center p-4">
            <!-- Brand header -->
            <div class="mb-8 text-center">
                <img src="{{ asset('images/logo.png') }}" alt="MEGADATA" class="h-14 w-auto object-contain select-none mx-auto mb-3 dark:hidden" draggable="false">
                <img src="{{ asset('images/logo-light.png') }}" alt="MEGADATA" class="h-14 w-auto object-contain select-none mx-auto mb-3 hidden dark:block" draggable="false">
                <p class="text-[11px] text-[#6B7A90] uppercase tracking-[0.25em] font-semibold">ISP Finance Management</p>
            </div>

            <div class="w-full max-w-md">
                {{ $slot }}
            </div>

            <p class="mt-8 text-[11px] text-[#8B99AC]">MEGADATA ISP Finance Management</p>
        </div>
    </body>
</html>
