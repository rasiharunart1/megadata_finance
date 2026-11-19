@extends('errors.layout')

@section('code', '503')
@section('title', 'Layanan Sedang Pemeliharaan')

@section('glow-color', 'bg-sky-500/10 dark:bg-sky-400/10')
@section('badge-classes', 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800')
@section('dot-color', 'bg-sky-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg bg-sky-50 dark:bg-sky-950/60 border border-sky-200/80 dark:border-sky-800 flex items-center justify-center text-sky-600 dark:text-sky-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-lg bg-sky-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.32l-3.27 3.27a1.5 1.5 0 01-2.122-2.122l3.27-3.27a4.5 4.5 0 00-6.32 4.486c.118.58.094 1.193-.07 1.743" />
    </svg>
</div>
@endsection

@section('message')
Sistem {{ config('brand.name') }} saat ini sedang menjalani proses pemeliharaan rutin, optimasi basis data, atau peningkatan versi aplikasi.
@endsection

@section('hint')
Proses ini biasanya memakan waktu beberapa menit. Semua data transaksi Anda tersimpan dengan aman dan dapat diakses kembali setelah pemeliharaan selesai.
@endsection

@section('extra-action')
<button type="button" onclick="window.location.reload()" class="btn-primary w-full sm:w-auto inline-flex items-center justify-center gap-2 !px-4 !py-2.5 text-sm font-medium">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
    Periksa Kembali
</button>
@endsection
