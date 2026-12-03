@props(['carry' => null])

{{-- FIN-015: laba/rugi tahun lalu belum ditutup buku; di laporan ini sudah dipindah ke Laba Ditahan (tanpa jurnal). --}}
@if ($carry?->hasUnclosed())
    @php($profit = $carry->unclosedProfit())
    <div {{ $attributes->merge(['class' => 'rounded-md border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-foreground']) }} role="status">
        <strong>Tahun {{ $carry->previousYear() }} belum ditutup buku.</strong>
        {{ bccomp($profit, '0', 2) >= 0 ? 'Laba' : 'Rugi' }} tahun lalu sebesar <strong class="font-mono">{{ \App\Support\Money::format(ltrim($profit, '-')) }}</strong>
        masih tercatat di akun pendapatan &amp; beban. Di laporan ini nilainya ditampilkan di Laba Ditahan dan akun Laba Rugi dimulai dari nol per 1 Januari.
        Jalankan <strong>Tutup Buku Tahunan</strong> {{ $carry->previousYear() }} agar pembukuan resmi tercatat.
    </div>
@endif
