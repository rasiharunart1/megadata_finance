@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')

@section('glow-color', 'bg-brand-500/10 dark:bg-brand-400/10')
@section('badge-classes', 'bg-brand-50 text-brand-700 border-brand-200 dark:bg-brand-950/60 dark:text-brand-300 dark:border-brand-800')
@section('dot-color', 'bg-brand-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-brand-50 dark:bg-brand-950/60 border border-brand-200/80 dark:border-brand-800 flex items-center justify-center text-brand-600 dark:text-brand-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-3xl bg-brand-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6" />
    </svg>
</div>
@endsection

@section('message')
Halaman atau dokumen keuangan yang Anda cari tidak dapat ditemukan. Alamat tautan mungkin sudah dipindahkan, dihapus, atau terjadi kesalahan pengetikan URL.
@endsection

@section('hint')
Tips: Periksa kembali ejaan URL pada bilah alamat peramban Anda, atau gunakan menu navigasi untuk mengakses jurnal, akun, dan laporan keuangan.
@endsection
