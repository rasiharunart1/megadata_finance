{{-- Tombol tahan-Outlook: tabel + latar sel. Variabel: $url, $label. --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0 8px 0;">
    <tr>
        <td style="background-color:#264AD9;border-radius:10px;">
            <a href="{{ $url }}" target="_blank" rel="noopener"
               style="display:inline-block;padding:12px 24px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:10px;">
                {{ $label }}
            </a>
        </td>
    </tr>
</table>
