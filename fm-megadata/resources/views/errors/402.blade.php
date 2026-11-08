@extends('errors.layout')

@section('code', '402')
@section('title', 'Langganan / Kuota Diperlukan')

@section('glow-color', 'bg-violet-500/10 dark:bg-violet-400/10')
@section('badge-classes', 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950/60 dark:text-violet-300 dark:border-violet-800')
@section('dot-color', 'bg-violet-500')

@section('icon')
<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl bg-violet-50 dark:bg-violet-950/60 border border-violet-200/80 dark:border-violet-800 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-sm relative group">
    <div class="absolute inset-0 rounded-3xl bg-violet-400/20 blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
    <svg class="w-10 h-10 sm:w-12 sm:h-12 relative z-10" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
    </svg>
</div>
@endsection

@section('message')
Fitur ini memerlukan paket langganan aktif atau batas kuota akun organisasi Anda untuk periode berjalan telah tercapai.
@endsection

@section('hint')
Untuk menambah kuota transaksi bulanan, menambah jumlah pengguna, atau memperbarui masa aktif lisensi, silakan hubungi <strong>Super Admin SaaS platform</strong>.
@endsection
