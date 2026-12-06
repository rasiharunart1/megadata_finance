{{--
    Layout email bersama. Klien email (Gmail, Outlook) tidak mendukung CSS eksternal, flexbox, atau SVG,
    jadi tata letak memakai tabel dan semua gaya ditulis inline. Merek diambil dari Branding Platform
    (white-label), bukan logo gambar, agar selalu tampil walau gambar diblokir.

    Variabel: $title (judul di <title>), $preheader (teks pratinjau di kotak masuk), $slot (isi).
--}}
@php
    $brand = \App\Models\PlatformSetting::platformName();
    $accent = '#264AD9';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $title ?? $brand }}</title>
</head>
<body style="margin:0;padding:0;background-color:#eef1f7;-webkit-text-size-adjust:100%;">
    {{-- Teks pratinjau (preheader): tampil di daftar kotak masuk, tersembunyi di isi email. --}}
    <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#eef1f7;">
        {{ $preheader ?? '' }}&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;&#8203;&nbsp;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#eef1f7;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">
                    {{-- Merek --}}
                    <tr>
                        <td style="padding:0 8px 20px 8px;font-family:Arial,Helvetica,sans-serif;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="width:36px;height:36px;background-color:{{ $accent }};border-radius:10px;text-align:center;vertical-align:middle;font-family:Arial,Helvetica,sans-serif;font-size:17px;font-weight:bold;color:#ffffff;">
                                        {{ mb_strtoupper(mb_substr($brand, 0, 1)) }}
                                    </td>
                                    <td style="padding-left:12px;font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#141b2d;">
                                        {{ $brand }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Kartu isi --}}
                    <tr>
                        <td style="background-color:#ffffff;border-radius:16px;border:1px solid #dde2ec;padding:32px 32px 28px 32px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#2a3246;">
                            {{ $slot }}
                        </td>
                    </tr>

                    {{-- Kaki --}}
                    <tr>
                        <td style="padding:20px 8px 0 8px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.6;color:#6b7387;">
                            Email ini dikirim otomatis oleh {{ $brand }}. Mohon tidak membalas email ini.<br>
                            &copy; {{ now()->year }} {{ $brand }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
