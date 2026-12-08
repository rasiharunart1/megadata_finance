@php
    $statusMeta = [
        'draft' => ['label' => 'Draft', 'class' => 'badge-draft'],
        'approved' => ['label' => 'Disetujui', 'class' => 'badge-approved'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'badge-rejected'],
        'reversed' => ['label' => 'Dibalik', 'class' => 'badge-reversed'],
    ];
    $d = $chartData;
@endphp
<x-app-layout :title="'Dashboard'">
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="page-title">Dashboard</h1>
                <p class="text-sm text-muted-foreground mt-1">Ringkasan keuangan {{ $d['periodLabel'] }} dibanding bulan sebelumnya, dengan tren tahun berjalan ({{ $d['ytdLabel'] }}).</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($periods->isNotEmpty())
                    @php $monthNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember']; @endphp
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

        @if ($d['analytics'])
            {{-- KPI: nilai bulan terpilih + perubahan vs bulan lalu + sparkline 12 periode. Diisi dashboard.js dari data yang sama. --}}
            <section aria-label="Indikator utama" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" id="kpi-tiles">
                @foreach ([
                    'revenue' => ['Pendapatan', 'up'],
                    'expense' => ['Beban', 'down'],
                    'profit' => ['Laba bersih', 'up'],
                    'cash' => ['Saldo kas & bank', 'up'],
                ] as $key => [$label, $goodWhen])
                    <article class="card flex flex-col px-5 pt-4 pb-3" data-tile="{{ $key }}" data-good-when="{{ $goodWhen }}">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-[13px] font-medium text-muted-foreground">{{ $label }}</h2>
                            <span class="delta-chip" data-delta hidden></span>
                        </div>
                        <p class="mt-1.5 whitespace-nowrap text-2xl font-semibold tracking-tight text-foreground" data-value>{{ \App\Support\Money::format(\App\Support\Money::round((string) $d['analytics']['tiles'][$key]['value'], 0)) }}</p>
                        <p class="mt-0.5 min-h-[1.25rem] text-xs text-muted-foreground" data-sub>
                            @if ($key !== 'cash')
                                Tahun berjalan {{ \App\Support\Money::format(\App\Support\Money::round((string) $d['analytics']['ytd'][$key], 0)) }}
                            @endif
                        </p>
                        <div class="mt-2 h-10" aria-hidden="true"><canvas data-spark></canvas></div>
                    </article>
                @endforeach
            </section>

            {{-- Insight otomatis --}}
            <section class="card px-5 py-4" aria-labelledby="insight-title">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="insight-title" class="text-sm font-semibold text-foreground">Ringkasan cepat</h2>
                    <span class="text-xs text-muted-foreground">Dibuat otomatis dari jurnal approved · {{ $d['periodLabel'] }}</span>
                </div>
                <ul id="insights" class="mt-3 grid gap-x-6 gap-y-2.5 text-sm md:grid-cols-2"></ul>
            </section>

            {{-- Tren + rasio --}}
            <div class="grid gap-4 lg:grid-cols-3">
                <section class="card lg:col-span-2" aria-labelledby="trend-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 px-5 pt-4">
                        <h2 id="trend-title" class="text-sm font-semibold text-foreground">Pendapatan vs beban</h2>
                        <span class="text-xs text-muted-foreground">{{ $d['scopeLabel'] }}</span>
                    </div>
                    <div class="h-72 px-3 pb-2 pt-1"><canvas id="chart-trend" role="img" aria-label="Grafik garis pendapatan dan beban per bulan"></canvas></div>
                    <details class="border-t border-border px-5 py-3 text-xs">
                        <summary class="cursor-pointer select-none font-medium text-muted-foreground hover:text-foreground">Lihat tabel angka</summary>
                        <div class="mt-3 overflow-x-auto">
                            <table class="table-fin text-xs">
                                <thead><tr><th>Bulan</th><th class="num">Pendapatan</th><th class="num">Beban</th><th class="num">Laba bersih</th><th class="num">Margin</th><th class="num">Kas masuk</th><th class="num">Kas keluar</th><th class="num">Saldo kas</th></tr></thead>
                                <tbody id="trend-table"></tbody>
                            </table>
                        </div>
                    </details>
                </section>

                <section class="card px-5 py-4" aria-labelledby="ratio-title">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 id="ratio-title" class="text-sm font-semibold text-foreground">Rasio kunci</h2>
                        <span class="text-xs text-muted-foreground">{{ $d['periodLabel'] }}</span>
                    </div>
                    <ul id="ratios" class="mt-3 space-y-3.5"></ul>
                    <p class="mt-4 text-[11px] leading-snug text-muted-foreground">Batas sehat adalah panduan umum UMKM, bukan standar baku. Sesuaikan dengan jenis usaha Anda.</p>
                </section>
            </div>

            {{-- Laba bersih + posisi kas --}}
            <div class="grid gap-4 lg:grid-cols-2">
                <section class="card" aria-labelledby="profit-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 px-5 pt-4">
                        <h2 id="profit-title" class="text-sm font-semibold text-foreground">Laba bersih per bulan</h2>
                        <span class="text-xs text-muted-foreground">Biru = laba · Merah = rugi</span>
                    </div>
                    <div class="h-64 px-3 pb-3 pt-1"><canvas id="chart-profit" role="img" aria-label="Grafik batang laba bersih per bulan"></canvas></div>
                </section>
                <section class="card" aria-labelledby="cash-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 px-5 pt-4">
                        <h2 id="cash-title" class="text-sm font-semibold text-foreground">Posisi kas akhir bulan</h2>
                        <span class="text-xs text-muted-foreground">Saldo akun kas & bank</span>
                    </div>
                    <div class="relative h-64 px-3 pb-3 pt-1">
                        <canvas id="chart-cash" role="img" aria-label="Grafik saldo kas akhir bulan"></canvas>
                        <div id="cash-empty" class="absolute inset-0 hidden place-content-center px-8 text-center text-sm text-muted-foreground [&:not(.hidden)]:grid">
                            <p>Belum ada mutasi pada akun kas/bank.</p>
                            <p class="mt-1 text-xs">Tandai akun kas & bank sebagai <span class="font-medium text-foreground">akun kas</span> di Daftar Akun agar posisi kas terhitung.</p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Komposisi --}}
            <div class="grid gap-4 lg:grid-cols-2">
                <section class="card px-5 py-4" aria-labelledby="income-mix-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="income-mix-title" class="text-sm font-semibold text-foreground">Sumber pendapatan</h2>
                        <span class="text-xs text-muted-foreground">{{ $d['periodLabel'] }} · <span data-mix-total="incomeMix"></span></span>
                    </div>
                    <ol class="mt-3 space-y-2.5" data-mix="incomeMix" data-series="1"></ol>
                </section>
                <section class="card px-5 py-4" aria-labelledby="expense-mix-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="expense-mix-title" class="text-sm font-semibold text-foreground">Komposisi beban</h2>
                        <span class="text-xs text-muted-foreground">{{ $d['periodLabel'] }} · <span data-mix-total="expenseMix"></span></span>
                    </div>
                    <ol class="mt-3 space-y-2.5" data-mix="expenseMix" data-series="2"></ol>
                </section>
            </div>

            {{-- Arus kas per aktivitas, struktur pendanaan, aktivitas pembukuan --}}
            <div class="grid gap-4 lg:grid-cols-3">
                <section class="card px-5 py-4" aria-labelledby="activity-title">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 id="activity-title" class="text-sm font-semibold text-foreground">Arus kas bersih per aktivitas</h2>
                        <span class="text-xs text-muted-foreground">{{ $d['periodLabel'] }}</span>
                    </div>
                    <ul id="cash-activities" class="mt-4 space-y-3"></ul>
                </section>
                <section class="card px-5 py-4" aria-labelledby="structure-title">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 id="structure-title" class="text-sm font-semibold text-foreground">Struktur pendanaan aset</h2>
                        <span class="text-xs text-muted-foreground">Posisi akhir {{ $d['periodLabel'] }}</span>
                    </div>
                    <div id="structure" class="mt-4"></div>
                </section>
                <section class="card px-5 py-4" aria-labelledby="book-title">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 id="book-title" class="text-sm font-semibold text-foreground">Aktivitas pembukuan</h2>
                        <span class="text-xs text-muted-foreground">{{ $d['periodLabel'] }}</span>
                    </div>
                    <div id="bookkeeping" class="mt-4"></div>
                    @if (auth()->user()->isAdmin() && $d['kpi']['pending'] > 0)
                        <a href="{{ route('journals.index', ['status' => 'draft']) }}" class="mt-3 inline-block text-xs font-medium text-primary hover:underline">Buka antrean persetujuan ({{ $d['kpi']['pending'] }})</a>
                    @endif
                </section>
            </div>
        @endif

        {{-- Antrian approval (admin): selalu dirender agar polling bisa unhide --}}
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
