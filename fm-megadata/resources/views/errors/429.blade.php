@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu Banyak Permintaan')

@section('glow-color', 'bg-orange-500/10 dark:bg-orange-400/10')
@section('badge-classes', 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/60 dark:text-orange-300 dark:border-orange-800')
@section('dot-color', 'bg-orange-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-orange-50 dark:bg-orange-950/60 border border-orange-200/80 dark:border-orange-800 flex items-center justify-center text-orange-600 dark:text-orange-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-3xl bg-orange-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
    </svg>
</div>
@endsection

@section('message')
Sistem mendeteksi aktivitas berulang yang melampaui batas wajar dalam waktu singkat (Rate Limit). Permintaan Anda ditunda sementara demi menjaga kestabilan sistem.
@endsection

@section('hint')
Silakan tunggu sekitar 30–60 detik sebelum memuat ulang halaman atau mengirimkan transaksi baru.
@endsection

@section('extra-action')
<button type="button" onclick="setTimeout(function(){ window.location.reload(); }, 1000)" class="btn-secondary w-full sm:w-auto inline-flex items-center justify-center gap-2 !px-4 !py-2.5 text-sm font-medium">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
    Coba Muat Ulang
</button>
@endsection
