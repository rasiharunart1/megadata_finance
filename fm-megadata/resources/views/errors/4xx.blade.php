@extends('errors.layout')

@section('code', $exception?->getStatusCode() ?? '4XX')
@section('title', 'Kendala Permintaan Klien')

@section('glow-color', 'bg-slate-500/10 dark:bg-slate-400/10')
@section('badge-classes', 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700')
@section('dot-color', 'bg-slate-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 shadow-sm relative group">
    <div class="absolute inset-0 rounded-3xl bg-slate-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M12 18h.01" />
    </svg>
</div>
@endsection

@section('message')
Terjadi kendala pada permintaan yang dikirimkan. Halaman atau aksi yang Anda minta tidak dapat diselesaikan oleh peramban.
@endsection

@section('hint')
Silakan periksa kembali tautan Anda atau gunakan tombol di bawah untuk kembali ke halaman sebelumnya.
@endsection
