@component('emails.layout', ['title' => 'Perusahaan disetujui', 'preheader' => "{$tenant->name} sudah aktif. Silakan masuk."])
    <h1 style="margin:0 0 8px 0;font-size:20px;line-height:1.3;color:#141b2d;">Perusahaan Anda sudah aktif</h1>

    <p style="margin:0 0 12px 0;">
        Kabar baik: pendaftaran <strong>{{ $tenant->name }}</strong> telah <strong style="color:#0b6b4a;">disetujui</strong>
        dengan paket <strong>{{ $tenant->plan?->name ?? '-' }}</strong>.
    </p>
    <p style="margin:0;">Sekarang Anda bisa memakai semua fitur: mencatat jurnal, invoice, dan membuat laporan keuangan.</p>
    @if ($tenant->trial_ends_at && $tenant->plan?->isDefault())
        <p style="margin:12px 0 0 0;">Masa trial berlaku sampai <strong>{{ \App\Support\IndoDate::format($tenant->trial_ends_at) }}</strong>. Setelah itu fitur dikunci (data tetap tersimpan) sampai paket di-upgrade; hubungi kami untuk upgrade.</p>
    @endif

    @include('emails.partials.button', ['url' => route('login'), 'label' => 'Masuk sekarang'])

    <p style="margin:8px 0 0 0;font-size:13px;color:#6b7387;">Langkah pertama yang disarankan: lengkapi Profil Perusahaan, lalu isi Chart of Accounts dan Saldo Awal.</p>
@endcomponent
