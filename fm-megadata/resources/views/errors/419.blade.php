@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Kedaluwarsa')

@section('glow-color', 'bg-amber-500/10 dark:bg-amber-400/10')
@section('badge-classes', 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800')
@section('dot-color', 'bg-amber-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200/80 dark:border-amber-800 flex items-center justify-center text-amber-600 dark:text-amber-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-3xl bg-amber-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
</div>
@endsection

@section('message')
Sesi penjelajahan Anda telah berakhir atau token keamanan formulir (CSRF Token) sudah kedaluwarsa karena halaman tidak aktif dalam beberapa waktu.
@endsection

@section('hint')
Data formulir sebelumnya mungkin tersimpan di peramban. Silakan muat ulang (refresh) halaman ini untuk memperbarui token keamanan dan coba kembali.
@endsection

@section('extra-action')
<button type="button" onclick="window.location.reload()" class="btn-primary w-full sm:w-auto inline-flex items-center justify-center gap-2 !px-4 !py-2.5 text-sm font-medium">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
    Muat Ulang Halaman
</button>
@endsection
