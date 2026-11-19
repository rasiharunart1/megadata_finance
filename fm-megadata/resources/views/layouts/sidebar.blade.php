<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-40 w-64 bg-card border-r border-[#E8EEF5] dark:border-white/10 flex flex-col transition-transform duration-200 shrink-0">
    <!-- Logo -->
    <div class="h-16 flex items-center gap-3 px-4 shrink-0">
            @if ($brandHasCustomLogo ?? false)
            <img src="{{ $brandLogoUrl }}" alt="{{ $brandName ?? 'MEGADATA' }}" class="h-11 w-11 object-contain select-none" draggable="false">
            @else
            <img src="{{ $brandLogoUrl ?? asset('images/logo.png') }}" alt="{{ $brandName ?? 'MEGADATA' }}" class="h-11 w-11 object-contain select-none dark:hidden" draggable="false">
            <img src="{{ asset('images/logo-light.png') }}" alt="{{ $brandName ?? 'MEGADATA' }}" class="h-11 w-11 object-contain select-none hidden dark:block" draggable="false">
            @endif
            <div class="min-w-0 leading-tight">
                <div class="font-display font-bold text-[17px] tracking-tight text-[#1E293B] dark:text-[#E6ECF5]">{{ $brandName ?? 'MEGADATA' }}</div>
                <div class="text-[10px] text-[#8B99AC] uppercase tracking-[0.18em] font-semibold">Finance</div>
            </div>
        </div>
    <div class="mx-4 mb-2 soft-divider shrink-0"></div>

    <!-- Menu -->
    <nav class="flex-1 overflow-y-auto px-2.5 pb-3 space-y-0.5">
        @if (Auth::user()->isSuperAdmin() && ! session('tenant_context_id'))
        <div class="pt-1 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Platform</div>
        <a href="{{ route('platform.dashboard') }}" class="nav-item {{ request()->routeIs('platform.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10"/></svg>
            Dashboard Platform
        </a>
        <a href="{{ route('platform.tenants.index') }}" class="nav-item {{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Tenant
        </a>
        <a href="{{ route('platform.plans.index') }}" class="nav-item {{ request()->routeIs('platform.plans.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            Paket Langganan
        </a>
        <a href="{{ route('platform.activity-logs.index') }}" class="nav-item {{ request()->routeIs('platform.activity-logs.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            Log Aktivitas Platform
        </a>
        @endif

        @if (Auth::user()->isSuperAdmin() && session('tenant_context_id'))
        <div class="mx-1 mb-2 rounded-xl px-3 py-2.5 soft-inset">
            <div class="text-[10px] text-[#8B99AC] uppercase tracking-wider">Mengelola tenant</div>
            <div class="text-[13px] font-semibold text-[#2D3A4E] truncate">{{ \App\Models\Tenant::find(session('tenant_context_id'))?->name ?? '-' }}</div>
            <form method="POST" action="{{ route('platform.exit') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn-secondary w-full !py-1.5 text-[12px]">Kembali ke Platform</button>
            </form>
        </div>
        @endif

        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10"/></svg>
            Dashboard
        </a>

        <div class="pt-3 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Transaksi</div>
        @if (Route::has('journals.index'))
        <a href="{{ route('journals.index') }}" class="nav-item {{ request()->routeIs('journals.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Jurnal
        </a>
        @endif
        @if (Route::has('journal-templates.index'))
        <a href="{{ route('journal-templates.index') }}" class="nav-item {{ request()->routeIs('journal-templates.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            Template Jurnal
        </a>
        @endif

        <div class="pt-3 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Laporan</div>
        @if (Route::has('ledger.index'))
        <a href="{{ route('ledger.index') }}" class="nav-item {{ request()->routeIs('ledger.index', 'ledger.account') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            Buku Besar
        </a>
        @endif
        @if (Route::has('ledger.trial-balance'))
        <a href="{{ route('ledger.trial-balance') }}" class="nav-item {{ request()->routeIs('ledger.trial-balance') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            Neraca Saldo
        </a>
        @endif
        @if (Route::has('reports.cash-flow'))
        <a href="{{ route('reports.cash-flow') }}" class="nav-item {{ request()->routeIs('reports.cash-flow') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Arus Kas
        </a>
        @endif
        @if (Route::has('reports.index'))
        <a href="{{ route('reports.index') }}" class="nav-item {{ request()->routeIs('reports.index') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6h13M9 11V5h13M4 7h.01M4 12h.01M4 17h.01"/></svg>
            Laporan Keuangan
        </a>
        @endif
        @if (Route::has('reports.worksheet'))
        <a href="{{ route('reports.worksheet') }}" class="nav-item {{ request()->routeIs('reports.worksheet') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h10M4 18h7"/></svg>
            Kertas Kerja
        </a>
        @endif
        @if (Route::has('reconciliations.index') && auth()->user()->isAdmin())
        <a href="{{ route('reconciliations.index') }}" class="nav-item {{ request()->routeIs('reconciliations.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            Rekonsiliasi Dana
        </a>
        @endif
        @if (Route::has('bank-reconciliations.index') && auth()->user()->isAdmin())
        <a href="{{ route('bank-reconciliations.index') }}" class="nav-item {{ request()->routeIs('bank-reconciliations.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 6h18M3 14h18M3 18h18M8 6v12"/></svg>
            Rekonsiliasi Bank
        </a>
        @endif

        <div class="pt-3 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Master Data</div>
        @if (Route::has('accounts.index'))
        <a href="{{ route('accounts.index') }}" class="nav-item {{ request()->routeIs('accounts.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v14H4zM8 9h8M8 13h8M8 17h5"/></svg>
            Chart of Accounts
        </a>
        @endif
        @if (Route::has('vendors.index'))
        <a href="{{ route('vendors.index') }}" class="nav-item {{ request()->routeIs('vendors.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3"/></svg>
            Vendor
        </a>
        @endif
        @if (Route::has('tax-rates.index'))
        <a href="{{ route('tax-rates.index') }}" class="nav-item {{ request()->routeIs('tax-rates.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2z"/></svg>
            Tarif Pajak
        </a>
        @endif
        @if (Route::has('periods.index'))
        <a href="{{ route('periods.index') }}" class="nav-item {{ request()->routeIs('periods.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Periode
        </a>
        @endif

        @if (Route::has('assets.index') && auth()->user()->isAdmin())
        <a href="{{ route('assets.index') }}" class="nav-item {{ request()->routeIs('assets.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            Aset &amp; Penyusutan
        </a>
        @endif
        @if (Auth::user()->isAdmin())
                <div class="pt-3 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Administrasi</div>
                @if (Route::has('users.index') && Auth::user()->isSuperAdmin())
        <a href="{{ route('users.index') }}" class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Manajemen User
        </a>
        @endif
                @if (Route::has('settings.platform-branding') && Auth::user()->isSuperAdmin())
                        <a href="{{ route('settings.platform-branding') }}" class="nav-item {{ request()->routeIs('settings.platform-branding*') ? 'active' : '' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2zM9 7l2 2 4-4"/></svg>
                            Branding Platform
                        </a>
                @endif
                @if (Route::has('settings.branding') && Auth::user()->isAdmin() && ! Auth::user()->isSuperAdmin())
                        <a href="{{ route('settings.branding') }}" class="nav-item {{ request()->routeIs('settings.branding*') ? 'active' : '' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2zM9 7l2 2 4-4"/></svg>
                            Branding Perusahaan
                        </a>
                        @endif
        @if (Route::has('signatories.index'))
        <a href="{{ route('signatories.index') }}" class="nav-item {{ request()->routeIs('signatories.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Pejabat TTD
        </a>
        @endif
        @if (Route::has('data-management.index') && ! Auth::user()->isSuperAdmin())
                <a href="{{ route('data-management.index') }}" class="nav-item {{ request()->routeIs('data-management.*') ? 'active' : '' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 1.1.9 2 2 2h12a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H6a2 2 0 00-2 2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2 2 4-4"/></svg>
                    Manajemen Data
                </a>
                @endif
                @if (Route::has('audit-logs.index') && Auth::user()->isAdmin())
        <a href="{{ route('audit-logs.index') }}" class="nav-item {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            Log Aktivitas
        </a>
        @endif
        @endif

        <div class="pt-3 pb-1 px-3 text-[10px] font-semibold uppercase tracking-wider text-[#8B99AC]">Bantuan</div>
        <a href="{{ route('docs.index') }}" class="nav-item {{ request()->routeIs('docs.*') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Panduan Pengguna
        </a>
    </nav>

    <!-- User info bottom -->
    <div class="user-chip mx-3 mb-3 px-3.5 py-2.5 shrink-0 flex items-center gap-2.5">
        <span class="avatar w-8 h-8 text-[13px] shrink-0">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
        <div class="min-w-0">
            <div class="text-[13px] font-semibold text-[#2D3A4E] truncate">{{ Auth::user()->name }}</div>
            <div class="text-[10px] text-[#8B99AC] uppercase tracking-wider truncate">{{ Auth::user()->roleLabel() }}</div>
        </div>
    </div>
</aside>
