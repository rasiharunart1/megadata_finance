@php
    $statusMeta = [
        'draft' => ['label' => 'Draft', 'class' => 'badge-draft'],
        'approved' => ['label' => 'Approved', 'class' => 'badge-approved'],
        'rejected' => ['label' => 'Rejected', 'class' => 'badge-rejected'],
        'reversed' => ['label' => 'Reversed', 'class' => 'badge-reversed'],
    ];
    $d = $chartData;
@endphp
<x-app-layout :title="'Dashboard'">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-brand-950">Dashboard</h1>
                <p class="text-sm text-slate-500 mt-1">Ringkasan keuangan periode {{ $d['periodLabel'] }}.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="chip hidden sm:inline-flex text-[11px]">
                    <span id="live-dot" class="w-2 h-2 rounded-full bg-debit"></span>
                    LIVE &middot; update <span id="live-updated-at" class="font-mono">{{ $d['updatedAt'] }}</span>
                </span>
                @if (Route::has('journals.create') && auth()->user()->isAdmin())
                    <a href="{{ route('journals.create') }}" class="btn-primary">+ Input Jurnal</a>
                @endif
            </div>
        </div>

        @if (! $d['hasPeriod'])
            <div class="card p-4 border-l-4 border-amber-500">
                <p class="font-semibold text-amber-800">Belum ada periode aktif</p>
                <p class="text-sm text-amber-700 mt-1">
                    Buat periode akuntansi dulu sebelum input jurnal.
                    @if (Route::has('periods.index') && auth()->user()->isAdmin())
                        <a href="{{ route('periods.index') }}" class="underline">Buka Periode Akuntansi</a>
                    @endif
                </p>
            </div>
        @endif

        {{-- KPI --}}
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Pendapatan ({{ $d['periodLabel'] }})</p>
                <p id="kpi-revenue" class="text-xl font-bold text-emerald-600 font-mono tabular-nums mt-1.5">Rp {{ number_format($d['kpi']['revenue'], 0, ',', '.') }}</p>
            </div>
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Beban ({{ $d['periodLabel'] }})</p>
                <p id="kpi-expense" class="text-xl font-bold text-rose-600 font-mono tabular-nums mt-1.5">Rp {{ number_format($d['kpi']['expense'], 0, ',', '.') }}</p>
            </div>
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Laba / Rugi ({{ $d['periodLabel'] }})</p>
                <p id="kpi-profit" class="text-xl font-bold {{ $d['kpi']['profit'] >= 0 ? 'text-brand-700' : 'text-rose-600' }} font-mono tabular-nums mt-1.5">Rp {{ number_format($d['kpi']['profit'], 0, ',', '.') }}</p>
            </div>
            <div class="card px-4 py-3">
                <p class="text-[11px] text-slate-500 uppercase tracking-wide font-semibold">Menunggu Approval</p>
                <p id="kpi-pending" class="text-xl font-bold text-amber-600 font-mono tabular-nums mt-1.5">{{ $d['kpi']['pending'] }}</p>
                @if (auth()->user()->isAdmin() && $d['kpi']['pending'] > 0)
                    <a href="{{ route('journals.index', ['status' => 'draft']) }}" class="text-xs text-brand-600 hover:underline mt-1 inline-block">Lihat antrian approval</a>
                @endif
            </div>
        </div>

        {{-- Charts: tren + status --}}
        <div class="grid gap-3 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="flex items-center justify-between px-4 py-2.5 mb-2">
                    <h2 class="text-[13px] font-semibold text-brand-900 uppercase tracking-wide">Tren Pendapatan vs Beban</h2>
                    <span class="text-[11px] text-[#6B7A90] font-medium">{{ $d['scopeLabel'] }}</span>
                </div>
                <div class="p-4 h-72">
                    <canvas id="chart-trend"></canvas>
                </div>
            </div>
            <div class="card">
                <div class="flex items-center justify-between px-4 py-2.5 mb-2">
                    <h2 class="text-[13px] font-semibold text-brand-900 uppercase tracking-wide">Status Jurnal</h2>
                    <span class="text-[11px] text-[#6B7A90] font-medium">{{ $d['scopeLabel'] }}</span>
                </div>
                <div class="p-4 h-72">
                    <canvas id="chart-status"></canvas>
                </div>
            </div>
        </div>

        {{-- Top 5 beban --}}
        <div class="card">
            <div class="flex items-center justify-between px-4 py-2.5 mb-2">
                <h2 class="text-[13px] font-semibold text-brand-900 uppercase tracking-wide">Top 5 Beban</h2>
                <span class="text-[11px] text-[#6B7A90] font-medium">{{ $d['expensePeriodLabel'] }}</span>
            </div>
            <div class="p-4 h-64">
                <canvas id="chart-top-expenses"></canvas>
            </div>
        </div>

        {{-- Antrian approval (admin) â€” selalu dirender agar polling bisa unhide --}}
        @if (auth()->user()->isAdmin())
            <div class="card {{ count($d['pending']) ? '' : 'hidden' }}" data-pending-card>
                <div class="flex items-center justify-between mb-3 px-4 pt-3">
                    <h2 class="font-semibold text-brand-950">Antrian Approval</h2>
                    <a href="{{ route('journals.index', ['status' => 'draft']) }}" class="text-sm text-brand-600 hover:underline">Lihat semua</a>
                </div>
                <div class="divide-y divide-slate-100 px-4 pb-3" id="pending-queue">
                    @foreach ($d['pending'] as $j)
                        <div class="flex items-center justify-between py-2">
                            <div>
                                <a href="{{ $j['url'] }}" class="font-mono text-brand-700 hover:underline">{{ $j['journal_no'] }}</a>
                                <span class="text-sm text-slate-500 ml-2">{{ $j['description'] }}</span>
                            </div>
                            <div class="text-sm text-slate-500">
                                {{ $j['creator'] }} &middot; Rp {{ number_format($j['total'], 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Jurnal terbaru --}}
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between px-4 py-2.5 mb-2">
                <h2 class="text-[13px] font-semibold text-brand-900 uppercase tracking-wide">Jurnal Terbaru</h2>
                <a href="{{ route('journals.index') }}" class="text-xs text-brand-600 hover:underline font-medium">Lihat semua</a>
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
                                    <td><a href="{{ $j['url'] }}" class="font-mono text-brand-600 hover:underline">{{ $j['journal_no'] }}</a></td>
                                    <td class="whitespace-nowrap">{{ $j['date'] }}</td>
                                    <td class="max-w-xs truncate">{{ $j['description'] }}</td>
                                    <td class="num font-mono">Rp {{ number_format($j['total'], 0, ',', '.') }}</td>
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
                    <p class="text-slate-400">Belum ada jurnal.</p>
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
