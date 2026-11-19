@extends('errors.layout')

@section('code', $exception?->getStatusCode() ?? '5XX')
@section('title', 'Kendala Server Sistem')

@section('glow-color', 'bg-rose-500/10 dark:bg-rose-400/10')
@section('badge-classes', 'bg-rose-50 text-destructive border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800')
@section('dot-color', 'bg-rose-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200/80 dark:border-rose-800 flex items-center justify-center text-destructive dark:text-rose-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-lg bg-rose-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286zm0 13.036h.008v.008H12v-.008z" />
    </svg>
</div>
@endsection

@section('message')
Terjadi kendala pada pemrosesan internal di sisi server kami. Permintaan Anda tidak dapat diselesaikan saat ini.
@endsection

@section('hint')
Silakan coba beberapa saat lagi atau kembali ke dashboard untuk melanjutkan operasional Anda.
@endsection
