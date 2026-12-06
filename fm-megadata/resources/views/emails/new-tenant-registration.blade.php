@component('emails.layout', ['title' => 'Pendaftaran perusahaan baru', 'preheader' => "{$tenant->name} menunggu persetujuan Anda."])
    <h1 style="margin:0 0 8px 0;font-size:20px;line-height:1.3;color:#141b2d;">Pendaftaran perusahaan baru</h1>

    <p style="margin:0 0 16px 0;">Ada perusahaan baru yang mendaftar dan menunggu persetujuan Anda. Email pendaftar sudah terverifikasi lewat OTP.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #dde2ec;border-radius:12px;">
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:13px;color:#6b7387;width:40%;">Perusahaan</td>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:14px;color:#141b2d;font-weight:bold;">{{ $tenant->name }}</td>
        </tr>
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:13px;color:#6b7387;">Pendaftar</td>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:14px;color:#141b2d;">{{ $user->name }} &middot; {{ $user->email }}</td>
        </tr>
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:13px;color:#6b7387;">Telepon</td>
            <td style="padding:12px 16px;border-bottom:1px solid #dde2ec;font-size:14px;color:#141b2d;">{{ $tenant->contact_phone ?: '-' }}</td>
        </tr>
        <tr>
            <td style="padding:12px 16px;font-size:13px;color:#6b7387;">Paket dipilih</td>
            <td style="padding:12px 16px;font-size:14px;color:#141b2d;">{{ $tenant->plan?->name ?? '-' }}</td>
        </tr>
    </table>

    @include('emails.partials.button', ['url' => route('platform.tenants.show', $tenant), 'label' => 'Tinjau pendaftaran'])
@endcomponent
