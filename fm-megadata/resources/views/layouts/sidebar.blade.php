<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-40 w-60 bg-card border-r border-[#E8EEF5] dark:border-white/10 flex flex-col transition-transform duration-200 shrink-0">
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
    <nav class="flex-1 overflow-y-auto px-2.5 pb-3 space-y-1" aria-label="Menu utama">
        @if (Auth::user()->isSuperAdmin() && ! session('tenant_context_id'))
        <x-nav-group title="Platform" key="platform" :active="request()->routeIs('platform.*')" :default="true">
            <a href="{{ route('platform.dashboard') }}" class="nav-sub {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}">Dashboard Platform</a>
            <a href="{{ route('platform.tenants.index') }}" class="nav-sub {{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}">Perusahaan</a>
            <a href="{{ route('platform.plans.index') }}" class="nav-sub {{ request()->routeIs('platform.plans.*') ? 'active' : '' }}">Paket Langganan</a>
            <a href="{{ route('platform.activity-logs.index') }}" class="nav-sub {{ request()->routeIs('platform.activity-logs.*') ? 'active' : '' }}">Log Aktivitas Platform</a>
            @php $pendingResets = \App\Models\PasswordResetRequest::openCount(); @endphp
            <a href="{{ route('platform.password-requests.index') }}" class="nav-sub flex items-center justify-between {{ request()->routeIs('platform.password-requests.*') ? 'active' : '' }}">
                <span>Permintaan Reset Password</span>
                @if ($pendingResets > 0)<span class="ml-2 rounded-full bg-rose-500 px-1.5 text-[10px] font-semibold text-white" data-testid="reset-badge">{{ $pendingResets }}</span>@endif
            </a>
        </x-nav-group>
        @endif

        @if (Auth::user()->isSuperAdmin() && session('tenant_context_id'))
        <div class="mx-1 mb-2 rounded-xl px-3 py-2.5 soft-inset">
            <div class="text-[10px] text-[#8B99AC] uppercase tracking-wider">Mengelola perusahaan</div>
            <div class="text-[13px] font-semibold text-[#2D3A4E] truncate">{{ \App\Models\Tenant::find(session('tenant_context_id'))?->name ?? '-' }}</div>
            <form method="POST" action="{{ route('platform.exit') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn-secondary w-full !py-1.5 text-[12px]">Kembali ke Platform</button>
            </form>
        </div>
        @endif

        <a href="{{ route('dashboard') }}" class="nav-top {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>

        <x-nav-group title="Transaksi" key="transaksi" :active="request()->routeIs('journals.*', 'journal-templates.*')" :default="true">
        @if (Route::has('journals.index'))
            <a href="{{ route('journals.index') }}" class="nav-sub {{ request()->routeIs('journals.*') ? 'active' : '' }}">Jurnal</a>
        @endif
        @if (Route::has('journal-templates.index'))
            <a href="{{ route('journal-templates.index') }}" class="nav-sub {{ request()->routeIs('journal-templates.*') ? 'active' : '' }}">Template Jurnal</a>
        @endif
        </x-nav-group>
        <x-nav-group title="Laporan" key="laporan" :active="request()->routeIs('ledger.*', 'reports.*')" :default="true">
        @if (Route::has('ledger.index'))
            <a href="{{ route('ledger.index') }}" class="nav-sub {{ request()->routeIs('ledger.index', 'ledger.account') ? 'active' : '' }}">Buku Besar</a>
        @endif
        @if (Route::has('ledger.trial-balance'))
            <a href="{{ route('ledger.trial-balance') }}" class="nav-sub {{ request()->routeIs('ledger.trial-balance') ? 'active' : '' }}">Neraca Saldo</a>
        @endif
        @if (Route::has('reports.cash-flow'))
            <a href="{{ route('reports.cash-flow') }}" class="nav-sub {{ request()->routeIs('reports.cash-flow') ? 'active' : '' }}">Arus Kas</a>
        @endif
        @if (Route::has('reports.index'))
            <a href="{{ route('reports.index') }}" class="nav-sub {{ request()->routeIs('reports.index', 'reports.income-statement', 'reports.balance-sheet') ? 'active' : '' }}">Laporan Keuangan</a>
        @endif
        @if (Route::has('reports.worksheet'))
            <a href="{{ route('reports.worksheet') }}" class="nav-sub {{ request()->routeIs('reports.worksheet') ? 'active' : '' }}">Kertas Kerja</a>
        @endif
        </x-nav-group>
        <x-nav-group title="Master Data" key="master" :active="request()->routeIs('accounts.*', 'tax-rates.*', 'periods.*', 'assets.*')">
        @if (Route::has('accounts.index'))
            <a href="{{ route('accounts.index') }}" class="nav-sub {{ request()->routeIs('accounts.*') ? 'active' : '' }}">Chart of Accounts</a>
        @endif
        @if (Route::has('tax-rates.index'))
            <a href="{{ route('tax-rates.index') }}" class="nav-sub {{ request()->routeIs('tax-rates.*') ? 'active' : '' }}">Tarif Pajak</a>
        @endif
        @if (Route::has('periods.index'))
            <a href="{{ route('periods.index') }}" class="nav-sub {{ request()->routeIs('periods.*') ? 'active' : '' }}">Periode</a>
        @endif
        @if (Route::has('assets.index') && auth()->user()->isAdmin())
            <a href="{{ route('assets.index') }}" class="nav-sub {{ request()->routeIs('assets.*') ? 'active' : '' }}">Aset &amp; Penyusutan</a>
        @endif
        </x-nav-group>
        @if (Auth::user()->isAdmin())
        <x-nav-group title="Administrasi" key="administrasi" :active="request()->routeIs('users.*', 'settings.*', 'signatories.*', 'data-management.*', 'audit-logs.*')">
        @if (Route::has('users.index') && Auth::user()->isSuperAdmin())
            <a href="{{ route('users.index') }}" class="nav-sub {{ request()->routeIs('users.*') ? 'active' : '' }}">Manajemen User</a>
        @endif
        @if (Route::has('settings.platform-branding') && Auth::user()->isSuperAdmin())
            <a href="{{ route('settings.platform-branding') }}" class="nav-sub {{ request()->routeIs('settings.platform-branding*') ? 'active' : '' }}">Branding Platform</a>
        @endif
        @if (Route::has('settings.branding') && Auth::user()->isAdmin() && ! Auth::user()->isSuperAdmin())
            <a href="{{ route('settings.branding') }}" class="nav-sub {{ request()->routeIs('settings.branding*') ? 'active' : '' }}">Profil Perusahaan</a>
        @endif
        @if (Route::has('signatories.index'))
            <a href="{{ route('signatories.index') }}" class="nav-sub {{ request()->routeIs('signatories.*') ? 'active' : '' }}">Pejabat TTD</a>
        @endif
        @if (Route::has('data-management.index') && ! Auth::user()->isSuperAdmin())
            <a href="{{ route('data-management.index') }}" class="nav-sub {{ request()->routeIs('data-management.*') ? 'active' : '' }}">Manajemen Data</a>
        @endif
        @if (Route::has('audit-logs.index'))
            <a href="{{ route('audit-logs.index') }}" class="nav-sub {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">Log Aktivitas</a>
        @endif
        </x-nav-group>
        @endif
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
