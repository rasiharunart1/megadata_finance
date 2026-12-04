@php
    /** Shell aplikasi bersama (sidebar + topbar + konten). $platform = mode Super Admin SaaS. */
    $platform = $platform ?? false;
    $user = Auth::user();
    $brandName = $platform ? config('brand.name') : ($brandName ?? config('brand.name'));
    $brandSub = $platform ? 'Platform' : 'Finance';
    $groups = \App\Support\Navigation::groups($user, $platform);
    $dashboardItem = \App\Support\Navigation::dashboard($user, $platform);
    $crumb = \App\Support\Navigation::current($user, $platform);
    $contextTenant = $user->isSuperAdmin() && session('tenant_context_id')
        ? \App\Models\Tenant::find(session('tenant_context_id'))
        : null;

    $commandItems = collect($groups)
        ->flatMap(fn ($g) => collect($g['items'])->map(fn ($i) => ['label' => $i['label'], 'href' => $i['href'], 'group' => $g['title']]))
        ->when($dashboardItem, fn ($c) => $c->prepend(['label' => $dashboardItem['label'], 'href' => $dashboardItem['href'], 'group' => 'Umum']))
        ->push(['label' => 'Profil Saya', 'href' => route('profile.edit'), 'group' => 'Akun'])
        ->values()->all();
    $roleLabel = $platform ? 'Super Admin SaaS' : $user->roleLabel();
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow, noarchive">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $platform ? 'Platform — '.config('brand.name') : $brandName }}</title>

        @include('layouts.head')
        <script src="{{ asset('js/money-input.js') }}"></script>
        <script src="{{ asset('js/sheet-swipe.js') }}" defer></script>
    </head>
    <body class="font-sans antialiased bg-background text-foreground">
        <div class="min-h-screen flex"
             x-data="{ sidebarOpen: window.innerWidth >= 1024 }"
             x-init="window.matchMedia('(min-width: 1024px)').addEventListener('change', e => sidebarOpen = e.matches)"
             @keydown.escape.window="if (window.innerWidth < 1024) sidebarOpen = false">

            <!-- Overlay sidebar (mobile: Sheet) -->
            <div x-cloak x-show="sidebarOpen" x-transition.opacity class="backdrop fixed inset-0 z-30 lg:hidden" @click="sidebarOpen = false" aria-hidden="true"></div>

            <!-- Sidebar -->
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-[110%]'"
                   class="glass fixed inset-y-0 left-0 z-40 flex w-[17rem] shrink-0 flex-col rounded-r-3xl text-sidebar-foreground transition-transform duration-300 ease-out lg:inset-y-3 lg:left-3 lg:w-64 lg:rounded-3xl"
                   style="box-shadow: 0 20px 50px -20px rgb(10 16 40 / .35)"
                   aria-label="Navigasi utama">
                <div class="flex h-16 shrink-0 items-center gap-3 px-4">
                    @if (! $platform && ($brandHasCustomLogo ?? false))
                        <img src="{{ $brandLogoUrl }}" alt="" class="h-9 w-9 rounded-xl object-contain select-none" draggable="false">
                    @else
                        <img src="{{ ! $platform && ($brandLogoUrl ?? null) ? $brandLogoUrl : asset('images/logo.svg') }}" alt="" class="h-8 w-8 object-contain select-none dark:hidden" draggable="false">
                        <img src="{{ asset('images/logo-light.svg') }}" alt="" class="hidden h-8 w-8 object-contain select-none dark:block" draggable="false">
                    @endif
                    <div class="min-w-0 leading-tight">
                        <div class="truncate text-sm font-semibold tracking-tight">{{ $brandName }}</div>
                        <div class="text-[11px] text-muted-foreground">{{ $brandSub }}</div>
                    </div>
                    <button type="button" class="icon-btn ml-auto h-8 w-8 lg:hidden" @click="sidebarOpen = false" aria-label="Tutup menu"><x-icon name="x" /></button>
                </div>

                @if ($contextTenant)
                    <div class="soft-inset mx-3 mb-2 p-3">
                        <div class="text-[11px] text-muted-foreground">Mengelola perusahaan</div>
                        <div class="truncate text-sm font-medium">{{ $contextTenant->name ?? '-' }}</div>
                        <form method="POST" action="{{ route('platform.exit') }}" class="mt-2">
                            @csrf
                            <button type="submit" class="btn-secondary btn-sm w-full">Kembali ke Platform</button>
                        </form>
                    </div>
                @endif

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-3 pt-1" aria-label="Menu">
                    @if ($dashboardItem)
                        <a href="{{ $dashboardItem['href'] }}" class="nav-top {{ $dashboardItem['active'] ? 'active' : '' }}" @if ($dashboardItem['active']) aria-current="page" @endif>
                            <x-icon :name="$dashboardItem['icon']" /> {{ $dashboardItem['label'] }}
                        </a>
                    @endif

                    @foreach ($groups as $group)
                        <x-nav-group :title="$group['title']" :key="$group['key']" :active="collect($group['items'])->contains('active', true)" :default="$group['default']">
                            @foreach ($group['items'] as $item)
                                <a href="{{ $item['href'] }}" class="nav-sub {{ $item['active'] ? 'active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                                    <x-icon :name="$item['icon']" />
                                    <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                    @if ($item['badge'])
                                        <span class="rounded-full bg-destructive px-1.5 text-[10px] font-semibold text-destructive-foreground" data-testid="reset-badge">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </x-nav-group>
                    @endforeach
                </nav>

                <!-- Menu akun -->
                <div class="shrink-0 border-t border-sidebar-border/60 p-3">
                    <x-dropdown align="left" direction="up" width="w-56" contentClasses="p-1">
                        <x-slot name="trigger">
                            <button type="button" class="flex w-full items-center gap-2.5 rounded-xl p-2 text-left transition-colors hover:bg-card/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                <span class="avatar h-8 w-8 text-xs">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                <span class="min-w-0 flex-1 leading-tight">
                                    <span class="block truncate text-sm font-medium">{{ $user->name }}</span>
                                    <span class="block truncate text-xs text-muted-foreground">{{ $roleLabel }}</span>
                                </span>
                                <x-icon name="chevrons-up-down" class="text-muted-foreground" />
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="truncate px-2 py-1.5 text-xs text-muted-foreground">{{ $user->email }}</div>
                            <div class="-mx-1 my-1 h-px bg-border"></div>
                            <x-dropdown-link :href="route('profile.edit')"><x-icon name="user" /> Profil Saya</x-dropdown-link>
                            @if (config('security.two_factor.enabled') && Route::has('two-factor.show'))
                                <x-dropdown-link :href="route('two-factor.show')"><x-icon name="shield-check" /> Keamanan Akun (2FA)</x-dropdown-link>
                            @endif
                            <div class="-mx-1 my-1 h-px bg-border"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();"><x-icon name="log-out" /> Keluar</x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col transition-[margin] duration-300 ease-out" :class="sidebarOpen ? 'lg:ml-[17.5rem]' : 'lg:ml-0'">
                <!-- Topbar (kaca melayang) -->
                <header class="sticky top-0 z-20 px-3 pt-3 sm:px-4 lg:pl-3">
                    <div class="topbar gap-2 px-3 sm:px-4">
                        <button type="button" @click="sidebarOpen = !sidebarOpen" class="icon-btn -ml-2" aria-label="Tampilkan/sembunyikan menu" :aria-expanded="sidebarOpen.toString()">
                            <x-icon name="panel-left" class="h-[18px] w-[18px]" />
                        </button>
                        <div class="mx-1 hidden h-4 w-px bg-border sm:block"></div>

                        <!-- Breadcrumb -->
                        <nav aria-label="Breadcrumb" class="min-w-0 flex-1">
                            <ol class="flex items-center gap-1.5 text-sm">
                                @php
                                    $crumbHome = $dashboardItem['href'] ?? ($crumb['groupHref'] ?? route('platform.dashboard'));
                                    $crumbTitle = $title ?? ($platform ? 'Platform' : 'Dashboard');
                                    $crumbLink = 'rounded-sm text-muted-foreground transition-colors hover:text-foreground hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
                                @endphp
                                <li class="hidden sm:block"><a href="{{ $crumbHome }}" class="{{ $crumbLink }}">{{ $brandName }}</a></li>
                                <li class="hidden text-muted-foreground sm:block" aria-hidden="true"><x-icon name="chevron-right" class="h-3.5 w-3.5" /></li>
                                @if ($crumb['group'])
                                    <li class="hidden md:block"><a href="{{ $crumb['groupHref'] }}" class="{{ $crumbLink }}">{{ $crumb['group'] }}</a></li>
                                    <li class="hidden text-muted-foreground md:block" aria-hidden="true"><x-icon name="chevron-right" class="h-3.5 w-3.5" /></li>
                                @endif
                                @if ($crumb['label'] && $crumb['label'] !== $crumbTitle)
                                    <li class="hidden sm:block"><a href="{{ $crumb['href'] }}" class="{{ $crumbLink }}">{{ $crumb['label'] }}</a></li>
                                    <li class="hidden text-muted-foreground sm:block" aria-hidden="true"><x-icon name="chevron-right" class="h-3.5 w-3.5" /></li>
                                @endif
                                <li class="truncate font-medium" aria-current="page">{{ $crumbTitle }}</li>
                            </ol>
                        </nav>

                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="$dispatch('open-command')" class="btn-outline hidden h-8 w-56 justify-between px-2.5 text-xs font-normal text-muted-foreground md:inline-flex" aria-label="Cari halaman">
                                <span class="inline-flex items-center gap-2"><x-icon name="search" /> Cari halaman…</span>
                                <span class="kbd">Ctrl K</span>
                            </button>
                            <button type="button" @click="$dispatch('open-command')" class="icon-btn md:hidden" aria-label="Cari halaman"><x-icon name="search" class="h-[18px] w-[18px]" /></button>
                            @if ($contextTenant)
                                <span class="chip hidden lg:inline-flex" title="Perusahaan yang sedang dikelola"><x-icon name="building-2" class="h-3.5 w-3.5" /> {{ $contextTenant->name }}</span>
                            @endif
                            <button type="button" onclick="toggleTheme()" class="icon-btn" aria-label="Ganti tema gelap/terang" title="Ganti tema">
                                <x-icon name="moon" class="h-[18px] w-[18px] dark:hidden" />
                                <x-icon name="sun" class="hidden h-[18px] w-[18px] dark:block" />
                            </button>
                        </div>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-screen-2xl min-w-0 flex-1 px-3 pb-28 pt-5 sm:px-5 sm:pt-6 lg:pb-6 lg:pl-3">
                    {{ $slot }}
                </main>

                <footer class="hidden px-4 pb-4 pt-2 text-xs text-muted-foreground sm:px-6 lg:block">
                    {{ $brandName }}{{ $platform ? ' Platform' : '' }} &mdash; {{ now()->format('Y') }}
                </footer>
            </div>

            <!-- Navigasi bawah ponsel -->
            @php
                $journalsActive = request()->routeIs('journals.*');
                $reportsActive = request()->routeIs('reports.*', 'ledger.*');
            @endphp
            <nav class="bottom-nav" aria-label="Navigasi cepat">
                @if ($platform)
                    <a href="{{ route('platform.dashboard') }}" class="{{ request()->routeIs('platform.dashboard') ? 'active' : '' }}"><x-icon name="layout-dashboard" /> Ringkasan</a>
                    <a href="{{ route('platform.tenants.index') }}" class="{{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}"><x-icon name="building-2" /> Perusahaan</a>
                @elseif ($dashboardItem)
                    <a href="{{ $dashboardItem['href'] }}" class="{{ $dashboardItem['active'] ? 'active' : '' }}" @if ($dashboardItem['active']) aria-current="page" @endif><x-icon name="layout-dashboard" /> Beranda</a>
                    <a href="{{ route('journals.index') }}" class="{{ $journalsActive && ! request()->routeIs('journals.create') ? 'active' : '' }}"><x-icon name="book-open" /> Jurnal</a>
                    @if ($user->isAdmin() && Route::has('journals.create'))
                        <a href="{{ route('journals.create') }}" class="fab" aria-label="Buat jurnal baru"><x-icon name="plus" /></a>
                    @endif
                    <a href="{{ route('reports.index') }}" class="{{ $reportsActive ? 'active' : '' }}"><x-icon name="bar-chart" /> Laporan</a>
                @endif
                <button type="button" @click="sidebarOpen = true" :aria-expanded="sidebarOpen.toString()"><x-icon name="menu" /> Menu</button>
            </nav>

            <x-command-menu :items="$commandItems" />
            <x-toaster />
        </div>
        @stack('scripts')
    </body>
</html>
