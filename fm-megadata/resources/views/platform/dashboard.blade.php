<x-platform-layout>
    <div class="space-y-6">
        <!-- KPI cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="card p-4 sm:p-5">
                <div class="text-xs text-muted-foreground font-semibold">Total Perusahaan</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-semibold font-mono text-foreground">{{ number_format($stats['total_tenants'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-muted-foreground">{{ $stats['active_tenants'] }} aktif &middot; {{ $stats['suspended_tenants'] }} suspended</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-xs text-muted-foreground font-semibold">Total User</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-semibold font-mono text-foreground">{{ number_format($stats['total_users'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-muted-foreground">di {{ $stats['total_tenants'] }} perusahaan</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-xs text-muted-foreground font-semibold">Total Jurnal</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-semibold font-mono text-foreground">{{ number_format($stats['total_journals'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-muted-foreground">semua perusahaan</div>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="text-xs text-muted-foreground font-semibold">MRR</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-semibold font-mono text-foreground">Rp {{ number_format($stats['mrr'], 0, ',', '.') }}</div>
                <div class="mt-1 text-[12px] text-muted-foreground">{{ $stats['trial_tenants'] }} perusahaan trial</div>
            </div>
        </div>

        <!-- Peta lokasi perusahaan -->
        <div class="card p-4 sm:p-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-[15px] font-semibold text-foreground">Peta Lokasi Perusahaan</h2>
                    <p class="text-[12px] text-muted-foreground">{{ $mapCompanies->count() }} dari {{ $tenants->count() }} perusahaan memiliki koordinat.</p>
                </div>
            </div>
            <div id="company-map" class="w-full rounded-md border border-border z-0" style="height: 380px;" data-companies="{{ $mapCompanies->values()->toJson() }}"></div>
            @if ($mapCompanies->isEmpty())
                <p class="text-[12px] text-muted-foreground mt-2">Belum ada perusahaan dengan koordinat. Isi alamat dan koordinat pada profil perusahaan.</p>
            @endif
        </div>

        <!-- Perusahaan terbaru -->
        <div class="card p-4 sm:p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-[15px] font-semibold text-foreground">Perusahaan Terbaru</h2>
                <a href="{{ route('platform.tenants.index') }}" class="btn-secondary !py-1.5 !px-3 text-[12px]">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto -mx-4 sm:-mx-5 px-4 sm:px-5">
                <table class="table-spread w-full text-[13px]">
                    <thead>
                        <tr>
                            <th class="text-left">Perusahaan</th>
                            <th class="text-left">Paket</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">User</th>
                            <th class="text-right">Jurnal</th>
                            <th class="text-left">Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTenants as $t)
                        <tr>
                            <td>
                                <a href="{{ route('platform.tenants.show', $t) }}" class="font-medium text-primary hover:underline">{{ $t->name }}</a>
                                <div class="text-xs text-muted-foreground font-mono">{{ $t->slug }}</div>
                            </td>
                            <td>{{ $t->plan?->name ?? '-' }}</td>
                            <td>
                                @if ($t->is_active)
                                    <span class="chip !text-xs text-success bg-emerald-100/70 dark:text-emerald-300 dark:bg-emerald-900/30">Aktif</span>
                                @else
                                    <span class="chip !text-xs text-destructive bg-rose-100/70 dark:text-rose-300 dark:bg-rose-900/30">Suspended</span>
                                @endif
                            </td>
                            <td class="text-right font-mono">{{ $t->users_count ?? 0 }}</td>
                            <td class="text-right font-mono">{{ $t->journals_count ?? 0 }}</td>
                            <td class="text-[12px] text-muted-foreground">{{ $t->created_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted-foreground py-6">Belum ada perusahaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            var el = document.getElementById('company-map');
            if (!el || typeof L === 'undefined') { return; }
            var companies = [];
            try { companies = JSON.parse(el.getAttribute('data-companies') || '[]'); } catch (e) { companies = []; }

            var map = L.map(el).setView([-2.5, 118], 5);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            var bounds = [];
            companies.forEach(function (c) {
                var marker = L.marker([c.latitude, c.longitude]).addTo(map);
                var box = document.createElement('div');
                var title = document.createElement('strong');
                title.textContent = c.name;
                box.appendChild(title);
                [c.address, c.city, c.is_active ? 'Aktif' : 'Suspended'].forEach(function (line) {
                    if (!line) { return; }
                    var p = document.createElement('div');
                    p.textContent = line;
                    box.appendChild(p);
                });
                var link = document.createElement('a');
                link.href = c.url;
                link.textContent = 'Lihat perusahaan';
                box.appendChild(link);
                marker.bindPopup(box);
                bounds.push([c.latitude, c.longitude]);
            });
            if (bounds.length === 1) { map.setView(bounds[0], 13); }
            else if (bounds.length > 1) { map.fitBounds(bounds, { padding: [30, 30] }); }
        })();
    </script>
</x-platform-layout>
