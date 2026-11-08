@extends('errors.layout')

@section('code', '401')
@section('title', 'Autentikasi Diperlukan')

@section('glow-color', 'bg-indigo-500/10 dark:bg-indigo-400/10')
@section('badge-classes', 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800')
@section('dot-color', 'bg-indigo-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/80 dark:border-indigo-800 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-3xl bg-indigo-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
    </svg>
</div>
@endsection

@section('message')
Akses ke halaman ini memerlukan otentikasi. Anda belum masuk (login) atau kredensial yang diberikan tidak valid untuk melanjutkan.
@endsection

@section('hint')
Silakan masuk menggunakan akun resmi (Super Admin SaaS, Admin Tenant, atau Operator Tenant) untuk mulai mengelola keuangan.
@endsection

@section('extra-action')
<a href="{{ route('login') }}" class="btn-primary w-full sm:w-auto inline-flex items-center justify-center gap-2 !px-4 !py-2.5 text-sm font-medium">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
    Masuk Sekarang
</a>
@endsection
