@php
    $statusMeta = [
        'draft' => ['label' => 'Draft', 'class' => 'badge-draft'],
        'approved' => ['label' => 'Disetujui', 'class' => 'badge-approved'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'badge-rejected'],
        'reversed' => ['label' => 'Reversed', 'class' => 'badge-reversed'],
    ];
    $d = $chartData;
@endphp
<x-app-layout :title="'Dashboard'">
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="page-title">Dashboard</h1>
                <p class="text-sm text-muted-foreground mt-1">Ringkasan keuangan periode {{ $d['periodLabel'] }} dan tahun berjalan ({{ $d['ytdLabel'] }}).</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($periods->isNotEmpty())
                    @php($monthNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'])
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <label for="dashboard-period" class="text-xs text-muted-foreground">Periode</label>
                        <select id="dashboard-period" class="input w-44" onchange="const [y, m] = this.value.split('-'); this.form.year.value = y; this.form.month.value = m; this.form.submit();">
                            @foreach ($periods as $p)
                                <option value="{{ $p->year }}-{{ $p->month }}" @selected($p->year == $d['year'] && $p->month == $d['month'])>{{ $monthNames[$p->month] }} {{ $p->year }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="year" value="{{ $d['year'] }}">
                        <input type="hidden" name="month" value="{{ $d['month'] }}">
                    </form>
                @endif
                <span class="chip hidden h-10 sm:inline-flex" title="Angka diperbarui otomatis tiap 30 detik">
                    <span id="live-dot" class="h-2 w-2 rounded-full bg-success"></span>
                    Diperbarui <span id="live-updated-at" class="tabular-nums">{{ $d['updatedAt'] }}</span>
                </span>
                @if (Route::has('journals.create') && auth()->user()->isAdmin())
                    <a href="{{ route('journals.create') }}" class="btn-primary hidden sm:inline-flex"><x-icon name="plus" /> Input Jurnal</a>
                @endif
            </div>
        </div>

        @if (! $d['hasPeriod'])
            <div class="rounded-xl border p-4" style="background: hsl(var(--warning) / .1); border-color: hsl(var(--warning) / .35)" role="status">
                <p class="font-semibold" style="color: hsl(var(--warning))">Belum ada periode aktif</p>
                <p class="mt-1 text-sm text-foreground">
                    Buat periode akuntansi dulu sebelum input jurnal.
                    @if (Route::has('periods.index') && auth()->user()->isAdmin())
                        <a href="{{ route('periods.index') }}" class="underline">Buka Periode Akuntansi</a>
                    @endif
                </p>
            </div>
        @endif

        {{-- KPI: angka besar = bulan terpilih, angka kecil = YTD; approval = semua periode --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card px-5 py-4">
                <p class="text-[13px] font-medium text-muted-foreground">Pendapatan ({{ $d['periodLabel'] }})</p>
                <p id="kpi-revenue" class="mt-2 whitespace-nowrap text-xl font-semibold tracking-tight 2xl:text-2xl text-success tabular-nums">{{ \App\Support\Money::format(\App\Support\Money::round((string) $d['kpi']['revenue'], 0)) }}</p>
                <p class="mt-1.5 text-xs text-muted-foreground">Tahun berjalan <span id="kpi-revenue-ytd" class="tabular-nums text-foreground">{{ \App\Support\Money::format(\App\Support\Money::round((string) $d['kpi']['revenueYtd'], 0)) }}</span></p>
            </div>
            <div class="card px-5 py-4">
                <p class="text-[13px] font-medium text-muted-foreground">Beban ({{ $d['periodLabel'] }})</p>
                <p id="kpi-expense" class="mt-2 whitespace-nowrap text-xl font-semibold tracking-tight 2xl:text-2xl text-destructive tabular-nums">{{ \App\Support\Money::format(\App\Support\Money::round((string) $d['kpi']['expense'], 0)) }}</p>
                <p class="mt-1.5 text-xs text-muted-foreground">Tahun berjalan <span id="kpi-expense-ytd" class="tabular-nums text-foreground">{{ \App\Support\Money::format(\App\Support\Money::round((string) $d['kpi']['expenseYtd'], 0)) }}</span></p>
            </div>
            <div class="card px-5 py-4">
                <p class="text-[13px] font-medium text-muted-foreground">Laba / Rugi ({{ $d['periodLabel'] }})</p>
                <p id="kpi-profit" class="mt-2 whitespace-nowrap text-xl font-semibold tracking-tight 2xl:text-2xl {{ $d['kpi']['profit'] >= 0 ? 'text-primary' : 'text-destructive' }} tabular-nums">{{ \App\Support\Money::format(\App\Support\Money::round((string) $d['kpi']['profit'], 0)) }}</p>
                <p class="mt-1.5 text-xs text-muted-foreground">Tahun berjalan <span id="kpi-profit-ytd" class="tabular-nums {{ $d['kpi']['profitYtd'] >= 0 ? 'text-foreground' : 'text-destructive' }}">{{ \App\Support\Money::format(\App\Support\Money::round((string) $d['kpi']['profitYtd'], 0)) }}</span></p>
            </div>
            <div class="card px-5 py-4">
                <p class="text-[13px] font-medium text-muted-foreground">Menunggu persetujuan</p>
                <p id="kpi-pending" class="mt-2 whitespace-nowrap text-xl font-semibold tracking-tight 2xl:text-2xl tabular-nums">{{ $d['kpi']['pending'] }} <span class="text-sm font-medium text-muted-foreground">jurnal</span></p>
                @if (auth()->user()->isAdmin() && $d['kpi']['pending'] > 0)
                    <a href="{{ route('journals.index', ['status' => 'draft']) }}" class="text-xs text-primary hover:underline mt-1 inline-block">Buka antrean persetujuan</a>
                @endif
            </div>
        </div>

        {{-- Charts: tren + status --}}
        <div class="grid gap-4 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="flex items-center justify-between px-5 pt-4 pb-1">
                    <h2 class="text-sm font-semibold text-foreground">Tren Pendapatan vs Beban</h2>
                    <span class="text-xs text-muted-foreground font-medium">{{ $d['scopeLabel'] }}</span>
                </div>
                <div class="p-4 h-72">
                    <canvas id="chart-trend"></canvas>
                </div>
            </div>
            <div class="card">
                <div class="flex items-center justify-between px-5 pt-4 pb-1">
                    <h2 class="text-sm font-semibold text-foreground">Status Jurnal</h2>
                    <span class="text-xs text-muted-foreground font-medium">{{ $d['scopeLabel'] }}</span>
                </div>
                <div class="p-4 h-72">
                    <canvas id="chart-status"></canvas>
                </div>
            </div>
        </div>

        {{-- Top 5 beban --}}
        <div class="card">
            <div class="flex items-center justify-between px-5 pt-4 pb-1">
                <h2 class="text-sm font-semibold text-foreground">Top 5 Beban</h2>
                <span class="text-xs text-muted-foreground font-medium">{{ $d['expensePeriodLabel'] }}</span>
            </div>
            <div class="p-4 h-64">
                <canvas id="chart-top-expenses"></canvas>
            </div>
        </div>

        {{-- Antrian approval (admin) â€” selalu dirender agar polling bisa unhide --}}
        @if (auth()->user()->isAdmin())
            <div class="card {{ count($d['pending']) ? '' : 'hidden' }}" data-pending-card>
                <div class="flex items-center justify-between mb-3 px-4 pt-3">
                    <h2 class="text-sm font-semibold text-foreground">Antrean persetujuan</h2>
                    <a href="{{ route('journals.index', ['status' => 'draft']) }}" class="text-sm text-primary hover:underline">Lihat semua</a>
                </div>
                <div class="divide-y divide-border px-5 pb-3" id="pending-queue">
                    @foreach ($d['pending'] as $j)
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5">
                            <div class="min-w-0">
                                <a href="{{ $j['url'] }}" class="font-mono text-primary hover:underline">{{ $j['journal_no'] }}</a>
                                <span class="text-sm text-muted-foreground ml-2">{{ $j['description'] }}</span>
                            </div>
                            <div class="text-sm tabular-nums text-muted-foreground">
                                {{ $j['creator'] }} &middot; {{ \App\Support\Money::format($j['total']) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Jurnal terbaru --}}
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between px-5 pt-4 pb-1">
                <h2 class="text-sm font-semibold text-foreground">Jurnal Terbaru</h2>
                <a href="{{ route('journals.index') }}" class="text-xs text-primary hover:underline font-medium">Lihat semua</a>
            </div>
            @if (count($d['recent']))
                <div class="overflow-x-auto">
                    <table class="table-fin">
                        <thead>
                            <tr>
                                <th class="rownum">#</th>
                                <th>No. Jurnal</th>
                                <th>Tanggal</th>
                                <th>Deskripsi</th>
                                <th class="num">Nilai</th>
                                <th>Status</th>
                                <th>Pembuat</th>
                            </tr>
                        </thead>
                        <tbody id="recent-journals-body">
                            @foreach ($d['recent'] as $j)
                                <tr>
                                    <td class="rownum">{{ $loop->iteration }}</td>
                                    <td><a href="{{ $j['url'] }}" class="font-mono text-primary hover:underline">{{ $j['journal_no'] }}</a></td>
                                    <td class="whitespace-nowrap">{{ $j['date'] }}</td>
                                    <td class="max-w-xs truncate">{{ $j['description'] }}</td>
                                    <td class="num">{{ \App\Support\Money::format($j['total']) }}</td>
                                    <td><span class="{{ $statusMeta[$j['status']]['class'] }}">{{ $statusMeta[$j['status']]['label'] }}</span></td>
                                    <td>{{ $j['creator'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="sheet-statusbar">
                    <span id="recent-count">{{ count($d['recent']) }} jurnal terakhir</span>
                </div>
            @else
                <div class="text-center py-8">
                    <p class="text-muted-foreground">Belum ada jurnal.</p>
                    @if (Route::has('journals.create') && auth()->user()->isAdmin())
                        <a href="{{ route('journals.create') }}" class="btn-primary inline-block mt-3">Input Jurnal Pertama</a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            window.dashboardData = @json($chartData);
        </script>
        @vite('resources/js/dashboard.js')
    @endpush
</x-app-layout>
