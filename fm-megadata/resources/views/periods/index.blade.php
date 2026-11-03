@php
    $statusMeta = [
        'open' => ['label' => 'Open', 'class' => 'badge-approved'],
        'adjustment' => ['label' => 'Adjustment', 'class' => 'badge-adjustment'],
        'closed' => ['label' => 'Closed', 'class' => 'badge-rejected'],
        'archived' => ['label' => 'Archived', 'class' => 'badge-draft'],
    ];
    $months = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<x-app-layout :title="'Periode Akuntansi'">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-heading font-bold text-slate-900 tracking-tight">Periode Akuntansi</h1>
                <p class="text-sm text-slate-500">Kelola siklus bulanan pembukuan. Jurnal hanya bisa diinput pada periode open/adjustment.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="card border-l-4 border-emerald-500 text-sm text-emerald-700 p-4">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="card border-l-4 border-rose-500 text-sm text-rose-700 p-4">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="card border-l-4 border-rose-500 text-sm text-rose-700 p-4 space-y-1">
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

        <div class="card">
            <div class="overflow-x-auto">
            <table class="table-fin">
                <thead>
                    <tr>
                        <th class="rownum">#</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th class="num">Draft</th>
                        <th class="num">Approved</th>
                        <th class="num">Rejected</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($periods as $period)
                        <tr>
                            <td class="rownum">{{ $periods->firstItem() + $loop->index }}</td>
                            <td class="font-medium">{{ $months[$period->month] }} {{ $period->year }}</td>
                            <td><span class="{{ $statusMeta[$period->status]['class'] }}">{{ $statusMeta[$period->status]['label'] }}</span></td>
                            <td class="num font-mono text-xs">{{ $period->draft_count }}</td>
                            <td class="num font-mono text-xs">{{ $period->approved_count }}</td>
                            <td class="num font-mono text-xs">{{ $period->rejected_count }}</td>
                            <td class="text-right space-x-2">
                                @can('admin')
                                    @if ($period->status === 'open')
                                        <form method="POST" action="{{ route('periods.adjustment', $period) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-secondary text-xs">Mode Adjustment</button>
                                        </form>
                                        @if (auth()->user()->isSuperAdmin())
                                            <form method="POST" action="{{ route('periods.close-book', $period) }}" class="inline"
                                                  onsubmit="return confirm('Tutup buku periode ini? Jurnal penutup akan dibuat otomatis (pendapatan & beban dipindah ke ekuitas) dan periode menjadi CLOSED. Tindakan ini membuat jurnal penutup yang sudah approved.');">
                                                @csrf
                                                <button type="submit" class="btn-danger text-xs">Tutup Buku</button>
                                            </form>
                                        @endif
                                    @elseif ($period->status === 'adjustment')
                                        @if (auth()->user()->isSuperAdmin())
                                            <form method="POST" action="{{ route('periods.close-book', $period) }}" class="inline"
                                                  onsubmit="return confirm('Tutup buku periode ini? Jurnal penutup akan dibuat otomatis dan periode menjadi CLOSED.');">
                                                @csrf
                                                <button type="submit" class="btn-danger text-xs">Tutup Buku</button>
                                            </form>
                                        @endif
                                        @if (auth()->user()->isSuperAdmin())
                                            <form method="POST" action="{{ route('periods.close', $period) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="btn-secondary text-xs">Tutup (tanpa jurnal penutup)</button>
                                            </form>
                                        @endif
                                    @endif
                                    @if ($period->status === 'closed' && auth()->user()->isSuperAdmin())
                                        <form method="POST" action="{{ route('periods.archive', $period) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-secondary text-xs">Arsipkan</button>
                                        </form>
                                    @endif
                                @endcan
                                @if ($period->status === 'closed' && auth()->user()->isSuperAdmin())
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
                        <tr><td colspan="7" class="text-center text-slate-400 py-8">Belum ada periode. Buat periode pertama di atas.</td></tr>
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
