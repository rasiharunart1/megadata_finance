<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow, noarchive">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $brandName ?? config('app.name', 'MEGADATA') }}</title>

        <!-- Fonts: DM Sans (body) + Space Grotesk (heading) + JetBrains Mono (angka) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700|space-grotesk:500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="{{ asset('js/money-input.js') }}"></script>
        <script src="{{ asset('js/sheet-swipe.js') }}" defer></script>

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
        <div class="min-h-screen flex" x-data="{ sidebarOpen: window.innerWidth >= 1024 }" @keydown.escape.window="sidebarOpen = false">
            <!-- Backdrop mobile -->
            <div x-cloak x-show="sidebarOpen" x-transition.opacity class="backdrop fixed inset-0 z-30 lg:hidden" @click="sidebarOpen = false" aria-hidden="true"></div>

            @include('layouts.sidebar')

            <div class="flex-1 flex flex-col min-w-0 transition-[margin] duration-200" :class="sidebarOpen ? 'lg:ml-60' : 'lg:ml-0'">
                <!-- Topbar: bar flat full-width -->
                <header class="sticky top-0 z-20">
                    <div class="topbar px-4 sm:px-6 gap-3">
                        <button @click="sidebarOpen = !sidebarOpen" class="icon-btn" aria-label="Sembunyikan/tampilkan menu" :title="sidebarOpen ? 'Sembunyikan menu' : 'Tampilkan menu'">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>

                        <div class="flex-1 min-w-0">
                            <h1 class="text-[16px] font-semibold text-brand-950 truncate">{{ $title ?? 'Dashboard' }}</h1>
                        </div>

                        <div class="flex items-center gap-2">
                            @if (Auth::user()->isSuperAdmin() && session('tenant_context_id'))
                            <span class="chip hidden md:inline-flex text-[11px]" title="Perusahaan yang sedang dikelola">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                                            {{ $brandName ?? \App\Models\Tenant::find(session('tenant_context_id'))?->name }}
                            </span>
                            @endif
                            <button type="button" onclick="toggleTheme()" class="icon-btn" aria-label="Ganti tema gelap/terang" title="Ganti tema gelap/terang">
                                <svg class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                                <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </button>
                            <span class="chip hidden sm:inline-flex text-[11px] uppercase tracking-wide">{{ Auth::user()->roleLabel() }}</span>
                            <x-dropdown align="right" width="48">
                                <x-slot name="trigger">
                                    <button class="flex items-center gap-2 px-1.5 py-1 rounded-xl transition-all duration-150 focus:outline-none hover:text-brand-800">
                                        <span class="avatar w-8 h-8 text-[13px]">
                                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                        </span>
                                        <span class="hidden sm:block text-[13px] font-medium text-[#2D3A4E]">{{ Auth::user()->name }}</span>
                                        <svg class="w-4 h-4 text-[#6B7A90]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    <x-dropdown-link :href="route('profile.edit')">
                                        Profil Saya
                                    </x-dropdown-link>
                                    @if (config('security.two_factor.enabled'))
                                        <x-dropdown-link :href="route('two-factor.show')">
                                            Keamanan Akun (2FA)
                                        </x-dropdown-link>
                                    @endif
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <x-dropdown-link :href="route('logout')"
                                                onclick="event.preventDefault(); this.closest('form').submit();">
                                            Keluar
                                        </x-dropdown-link>
                                    </form>
                                </x-slot>
                            </x-dropdown>
                        </div>
                    </div>
                </header>

                <!-- Flash message -->
                @if (session('status'))
                    <div class="flash-success mx-4 sm:mx-6 mt-4 px-4 py-2.5 text-[13px] font-medium">
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="flash-success mx-4 sm:mx-6 mt-4 px-4 py-2.5 text-[13px] font-medium">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="flash-error mx-4 sm:mx-6 mt-4 px-4 py-2.5 text-[13px] font-medium">
                        {{ session('error') }}
                    </div>
                @endif

                <!-- Page Content -->
                <main class="flex-1 p-4 sm:p-6 min-w-0 max-w-full">
                    {{ $slot }}
                </main>

                <footer class="px-4 sm:px-6 pb-4 pt-2 text-[11px] text-[#6B7A90]">
                                    {{ $brandName ?? 'MEGADATA' }} ISP Finance Management &mdash; {{ now()->format('Y') }}
                </footer>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
