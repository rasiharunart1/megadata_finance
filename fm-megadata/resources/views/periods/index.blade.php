@php
    $statusMeta = [
        'open' => ['label' => 'Terbuka', 'class' => 'badge-approved'],
        'adjustment' => ['label' => 'Penyesuaian', 'class' => 'badge-adjustment'],
        'closed' => ['label' => 'Ditutup', 'class' => 'badge-rejected'],
        'archived' => ['label' => 'Diarsipkan', 'class' => 'badge-draft'],
    ];
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Periode Akuntansi'">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="page-title">Periode Akuntansi</h1>
                <p class="text-sm text-muted-foreground">Kelola siklus bulanan pembukuan. Jurnal hanya bisa diinput pada periode berstatus Terbuka atau Penyesuaian.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert-danger text-sm text-destructive p-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="card p-4 sm:p-5">
            <form method="POST" action="{{ route('periods.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="label" for="year">Tahun</label>
                    <input id="year" name="year" type="number" min="2000" max="2100" value="{{ old('year', now()->year) }}" class="input w-24" required>
                </div>
                <div>
                    <label class="label" for="month">Bulan</label>
                    <select id="month" name="month" class="input w-36" required>
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected(old('month', now()->month) == $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary">Buat Periode</button>
                </div>
            </form>
        </div>

        <div class="card p-5" data-testid="year-closing">
            <h2 class="font-semibold text-foreground">Tutup Buku Tahunan</h2>
            <p class="text-sm text-muted-foreground mt-1">
                Menutup bulan hanya mengunci periode. Di akhir tahun, <strong>Tutup Buku Tahun</strong> membuat satu jurnal penutup tanggal 31 Desember
                yang memindahkan Laba Periode Berjalan (seluruh pendapatan dan beban tahun itu) ke Laba Ditahan dan menutup semua bulan tahun itu.
                Saldo akhir otomatis menjadi saldo awal tahun berikutnya.
            </p>
            <div class="mt-3 overflow-x-auto">
                <table class="table-fin table-stack">
                    <thead><tr><th>Tahun</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($years as $item)
                            <tr>
                                <td class="stack-title font-mono">{{ $item['year'] }}</td>
                                <td data-label="Status">
                                    @if ($item['journal'])
                                        <span class="badge-approved">Sudah tutup buku</span>
                                        <a href="{{ route('journals.show', $item['journal']) }}" class="text-xs text-primary hover:underline font-mono ml-1">{{ $item['journal']->journal_no }}</a>
                                    @else
                                        <span class="badge-draft">Belum tutup buku</span>
                                        @if ($item['open_count'] > 0)
                                            <span class="text-xs text-muted-foreground ml-1">{{ $item['open_count'] }} bulan masih terbuka</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="stack-actions text-right">
                                    @if (auth()->user()->isAdmin())
                                        @if ($item['journal'])
                                            <form method="POST" action="{{ route('periods.reopen-year') }}" class="inline-flex items-center gap-1"
                                                  onsubmit="return confirm('Batalkan tutup buku tahun {{ $item['year'] }}? Jurnal penutup tahunan dihapus dan Desember dibuka kembali.');">
                                                @csrf
                                                <input type="hidden" name="year" value="{{ $item['year'] }}">
                                                <input type="text" name="reason" placeholder="Alasan" class="input text-xs w-36 py-1" required>
                                                <button type="submit" class="btn-secondary text-xs">Batalkan Tutup Buku</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('periods.close-year') }}" class="inline"
                                                  onsubmit="return confirm('Tutup Buku Tahun {{ $item['year'] }}? Semua pendapatan dan beban tahun ini dipindah ke Laba Ditahan lewat jurnal penutup 31 Desember, dan semua bulan {{ $item['year'] }} ditutup. Pastikan semua jurnal sudah disetujui.');">
                                                @csrf
                                                <input type="hidden" name="year" value="{{ $item['year'] }}">
                                                <button type="submit" class="btn-danger text-xs">Tutup Buku Tahun {{ $item['year'] }}</button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="overflow-x-auto">
            <table class="table-fin table-stack">
                <thead>
                    <tr>
                        <th class="rownum">#</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th class="num">Draft</th>
                        <th class="num">Disetujui</th>
                        <th class="num">Ditolak</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($periods as $period)
                        <tr>
                            <td class="rownum">{{ $periods->firstItem() + $loop->index }}</td>
                            <td class="stack-title font-medium">{{ $months[$period->month] }} {{ $period->year }}</td>
                            <td data-label="Status"><span class="{{ $statusMeta[$period->status]['class'] }}">{{ $statusMeta[$period->status]['label'] }}</span></td>
                            <td class="num font-mono text-xs" data-label="Draft">{{ $period->draft_count }}</td>
                            <td class="num font-mono text-xs" data-label="Disetujui">{{ $period->approved_count }}</td>
                            <td class="num font-mono text-xs" data-label="Ditolak">{{ $period->rejected_count }}</td>
                            <td class="stack-actions text-right space-x-2">
                                @can('admin')
                                    @if ($period->status === 'open')
                                        <form method="POST" action="{{ route('periods.adjustment', $period) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-secondary text-xs">Mode Adjustment</button>
                                        </form>
                                        @if (auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('periods.close-book', $period) }}" class="inline"
                                                  onsubmit="return confirm('Tutup periode ini? Data diperiksa lalu periode dikunci (CLOSED). Tidak ada jurnal penutup bulanan; laba dipindah ke Laba Ditahan saat Tutup Buku Tahunan.');">
                                                @csrf
                                                <button type="submit" class="btn-danger text-xs">Tutup Periode</button>
                                            </form>
                                        @endif
                                    @elseif ($period->status === 'adjustment')
                                        @if (auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('periods.close-book', $period) }}" class="inline"
                                                  onsubmit="return confirm('Tutup periode ini? Data diperiksa lalu periode dikunci (CLOSED).');">
                                                @csrf
                                                <button type="submit" class="btn-danger text-xs">Tutup Periode</button>
                                            </form>
                                        @endif
                                    @endif
                                    @if ($period->status === 'closed' && auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('periods.archive', $period) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-secondary text-xs">Arsipkan</button>
                                        </form>
                                    @endif
                                @endcan
                                @if ($period->status === 'closed' && auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('periods.reopen', $period) }}" class="inline-flex items-center gap-1"
                                          onsubmit="return confirm('Buka kembali periode ini? Jurnal bisa diubah lagi. Alasan wajib diisi dan tercatat di log aktivitas.');">
                                        @csrf
                                        <input type="text" name="reason" placeholder="Alasan buka kembali" class="input text-xs w-40 py-1" required>
                                        <button type="submit" class="btn-secondary text-xs">Buka Kembali</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="stack-empty text-center text-muted-foreground py-8">Belum ada periode. Buat periode pertama di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <div class="sheet-statusbar">
                <span>{{ $periods->total() }} periode</span>
                <span>Halaman {{ $periods->currentPage() }} dari {{ $periods->lastPage() }}</span>
            </div>
            {{ $periods->links() }}
        </div>
    </div>
</x-app-layout>
