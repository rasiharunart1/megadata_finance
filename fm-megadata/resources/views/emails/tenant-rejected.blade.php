@component('emails.layout', ['title' => 'Pendaftaran belum disetujui', 'preheader' => "Pendaftaran {$tenant->name} belum dapat disetujui."])
    <h1 style="margin:0 0 8px 0;font-size:20px;line-height:1.3;color:#141b2d;">Pendaftaran belum dapat disetujui</h1>

    <p style="margin:0 0 16px 0;">Mohon maaf, pendaftaran <strong>{{ $tenant->name }}</strong> belum dapat kami setujui dengan alasan berikut:</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td style="background-color:#f7f8fb;border-left:3px solid #b3253d;border-radius:6px;padding:12px 16px;font-size:14px;line-height:1.6;color:#2a3246;">
                {!! nl2br(e($reason)) !!}
            </td>
        </tr>
    </table>

    <p style="margin:16px 0 0 0;">Jika menurut Anda ada kekeliruan atau data sudah dilengkapi, silakan hubungi administrator platform.</p>
@endcomponent
