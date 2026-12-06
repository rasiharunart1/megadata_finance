@component('emails.layout', ['title' => $heading, 'preheader' => "Kode Anda: {$code}. Berlaku {$ttl} menit."])
    <h1 style="margin:0 0 8px 0;font-size:20px;line-height:1.3;color:#141b2d;">{{ $heading }}</h1>

    <p style="margin:0 0 4px 0;">Halo{{ $name ? ' '.$name : '' }},</p>
    <p style="margin:0;">{{ $intro }}</p>

    {{-- Kode OTP: besar, berjarak, mudah disalin. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;">
        <tr>
            <td align="center" style="background-color:#eef2fd;border:1px solid #cdd7f7;border-radius:12px;padding:20px 12px;">
                <div style="font-family:'Courier New',Courier,monospace;font-size:34px;line-height:1;font-weight:bold;letter-spacing:10px;color:#1a2f8f;">{{ $code }}</div>
                <div style="margin-top:10px;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#4a5570;">Berlaku {{ $ttl }} menit &middot; hanya bisa dipakai sekali</div>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 16px 0;">Masukkan kode tersebut di halaman yang sedang Anda buka.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td style="background-color:#fff7e8;border:1px solid #f1d9a6;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.55;color:#6b4b10;">
                <strong>Jangan berikan kode ini kepada siapa pun</strong>, termasuk yang mengaku petugas kami.
                Jika Anda tidak merasa {{ $purpose === \App\Models\EmailOtp::PURPOSE_REGISTER ? 'mendaftar' : 'meminta reset password' }}, abaikan email ini; tidak ada perubahan apa pun pada akun.
            </td>
        </tr>
    </table>
@endcomponent
