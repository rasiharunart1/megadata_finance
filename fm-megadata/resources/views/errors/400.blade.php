@extends('errors.layout')

@section('code', '400')
@section('title', 'Permintaan Tidak Valid')

@section('glow-color', 'bg-amber-500/10 dark:bg-amber-400/10')
@section('badge-classes', 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800')
@section('dot-color', 'bg-amber-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200/80 dark:border-amber-800 flex items-center justify-center text-amber-600 dark:text-amber-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-3xl bg-amber-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
    </svg>
</div>
@endsection

@section('message')
Permintaan yang dikirim oleh peramban Anda tidak dapat dipahami atau memiliki parameter dan sintaks yang tidak sesuai format yang diharapkan oleh sistem.
@endsection

@section('hint')
Pastikan data yang dikirimkan memenuhi validasi, atau ulangi langkah Anda melalui tombol dan menu resmi pada antarmuka aplikasi.
@endsection
