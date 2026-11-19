@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Kesalahan Server')

@section('glow-color', 'bg-rose-500/10 dark:bg-rose-400/10')
@section('badge-classes', 'bg-rose-50 text-destructive border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800')
@section('dot-color', 'bg-rose-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200/80 dark:border-rose-800 flex items-center justify-center text-destructive dark:text-rose-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-lg bg-rose-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a3 3 0 012.4-1.35h7.7a3 3 0 012.4 1.35l2.1 3.45a4.5 4.5 0 01.9 2.7m-13.5 3h.008v.008H6v-.008zm3 0h.008v.008H9v-.008zm3 0h.008v.008H12v-.008zm3 0h.008v.008H15v-.008z" />
    </svg>
</div>
@endsection

@section('message')
Mohon maaf, sistem mengalami kendala teknis internal saat mengeksekusi permintaan Anda. Catatan log kesalahan telah otomatis direkam oleh sistem.
@endsection

@section('hint')
Anda dapat mencoba memuat ulang halaman atau kembali ke dasbor utama. Jika masalah ini terus terulang pada transaksi yang sama, hubungi pengelola sistem.
@endsection

@section('extra-action')
<button type="button" onclick="window.location.reload()" class="btn-secondary w-full sm:w-auto inline-flex items-center justify-center gap-2 !px-4 !py-2.5 text-sm font-medium">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
    Muat Ulang
</button>
@endsection
