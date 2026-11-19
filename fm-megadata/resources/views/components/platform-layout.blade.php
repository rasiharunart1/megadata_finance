<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow, noarchive">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Platform — {{ config('app.name', 'MEGADATA') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700|space-grotesk:500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="{{ asset('js/money-input.js') }}"></script>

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
            <div x-cloak x-show="sidebarOpen" x-transition.opacity class="backdrop fixed inset-0 z-30 lg:hidden" @click="sidebarOpen = false" aria-hidden="true"></div>

            <!-- Sidebar platform -->
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                   class="fixed inset-y-0 left-0 z-40 w-64 bg-card border-r border-[#E8EEF5] dark:border-white/10 flex flex-col transition-transform duration-200 shrink-0">
                <div class="h-16 flex items-center gap-3 px-4 shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="MEGADATA" class="h-11 w-11 object-contain select-none dark:hidden" draggable="false">
                    <img src="{{ asset('images/logo-light.png') }}" alt="MEGADATA" class="h-11 w-11 object-contain select-none hidden dark:block" draggable="false">
                    <div class="min-w-0 leading-tight">
                        <div class="font-display font-bold text-[17px] tracking-tight text-[#1E293B] dark:text-[#E6ECF5]">MEGADATA</div>
                        <div class="text-[10px] text-[#8B99AC] uppercase tracking-[0.18em] font-semibold">Platform</div>
                    </div>
                </div>
                <div class="mx-4 mb-2 soft-divider shrink-0"></div>

                <nav class="flex-1 overflow-y-auto px-2.5 pb-3 space-y-0.5">
                    <div class="pt-1 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Platform</div>
                    <a href="{{ route('platform.dashboard') }}" class="nav-item {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10"/></svg>
                        Dashboard Platform
                    </a>
                    <a href="{{ route('platform.tenants.index') }}" class="nav-item {{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        Perusahaan
                    </a>
                    <a href="{{ route('platform.plans.index') }}" class="nav-item {{ request()->routeIs('platform.plans.*') ? 'active' : '' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        Paket Langganan
                    </a>
                    <a href="{{ route('platform.activity-logs.index') }}" class="nav-item {{ request()->routeIs('platform.activity-logs.*') ? 'active' : '' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        Log Aktivitas
                    </a>

                    @if (session('tenant_context_id'))
                    <div class="pt-4 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Konteks Aktif</div>
                    <div class="mx-1 rounded-xl px-3 py-2.5 soft-inset">
                        <div class="text-[10px] text-[#8B99AC] uppercase tracking-wider">Sedang mengelola</div>
                        <div class="text-[13px] font-semibold text-[#2D3A4E] truncate">{{ \App\Models\Tenant::find(session('tenant_context_id'))?->name ?? '-' }}</div>
                        <form method="POST" action="{{ route('platform.exit') }}" class="mt-2">
                            @csrf
                            <button type="submit" class="btn-secondary w-full !py-1.5 text-[12px]">
                                Kembali ke Platform
                            </button>
                        </form>
                    </div>
                    @endif
                </nav>

                <div class="user-chip mx-3 mb-3 px-3.5 py-2.5 shrink-0 flex items-center gap-2.5">
                    <span class="avatar w-8 h-8 text-[13px] shrink-0">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="text-[13px] font-semibold text-[#2D3A4E] truncate">{{ Auth::user()->name }}</div>
                        <div class="text-[10px] text-[#8B99AC] uppercase tracking-wider truncate">Super Admin SaaS</div>
                    </div>
                </div>
            </aside>

            <div class="flex-1 flex flex-col min-w-0 transition-[margin] duration-200" :class="sidebarOpen ? 'lg:ml-64' : 'lg:ml-0'">
                <header class="sticky top-0 z-20">
                    <div class="topbar px-4 sm:px-6 gap-3">
                        <button @click="sidebarOpen = !sidebarOpen" class="icon-btn" aria-label="Sembunyikan/tampilkan menu" :title="sidebarOpen ? 'Sembunyikan menu' : 'Tampilkan menu'">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>

                        <div class="flex-1 min-w-0">
                            <h1 class="text-[16px] font-semibold text-brand-950 truncate">{{ $title ?? 'Platform' }}</h1>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" onclick="toggleTheme()" class="icon-btn" aria-label="Ganti tema gelap/terang" title="Ganti tema gelap/terang">
                                <svg class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                                <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </button>
                            <span class="chip hidden sm:inline-flex text-[11px] uppercase tracking-wide">Super Admin SaaS</span>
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

                <main class="flex-1 p-4 sm:p-6">
                    {{ $slot }}
                </main>

                <footer class="px-4 sm:px-6 pb-4 pt-2 text-[11px] text-[#6B7A90]">
                    MEGADATA Platform &mdash; {{ now()->format('Y') }}
                </footer>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
