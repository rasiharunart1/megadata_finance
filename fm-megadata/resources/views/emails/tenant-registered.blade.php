@component('emails.layout', ['title' => 'Pendaftaran diterima', 'preheader' => "Pendaftaran {$tenant->name} sedang ditinjau."])
    <h1 style="margin:0 0 8px 0;font-size:20px;line-height:1.3;color:#141b2d;">Pendaftaran diterima</h1>

    <p style="margin:0 0 12px 0;">Halo {{ $user->name }},</p>
    <p style="margin:0 0 16px 0;">
        Terima kasih telah mendaftarkan <strong>{{ $tenant->name }}</strong>. Email Anda sudah terverifikasi.
        Saat ini pendaftaran sedang <strong>ditinjau oleh administrator</strong>. Anda akan menerima email lagi begitu perusahaan disetujui.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #dde2ec;border-radius:12px;">
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:13px;color:#6b7387;width:40%;">Perusahaan</td>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:14px;color:#141b2d;font-weight:bold;">{{ $tenant->name }}</td>
        </tr>
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:13px;color:#6b7387;">Paket</td>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:14px;color:#141b2d;">{{ $tenant->plan?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td style="padding:12px 16px;font-size:13px;color:#6b7387;">Email login</td>
            <td style="padding:12px 16px;font-size:14px;color:#141b2d;">{{ $user->email }}</td>
        </tr>
    </table>

    <p style="margin:16px 0 0 0;">Sambil menunggu, Anda tetap bisa masuk untuk melihat status pendaftaran.</p>

    @include('emails.partials.button', ['url' => route('registration.status'), 'label' => 'Lihat status pendaftaran'])
@endcomponent
