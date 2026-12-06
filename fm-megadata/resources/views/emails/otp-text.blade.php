{{ $heading }}

Halo{{ $name ? ' '.$name : '' }},

{{ $intro }}

Kode Anda: {{ $code }}
Berlaku {{ $ttl }} menit dan hanya bisa dipakai sekali.

Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku petugas kami.
Jika Anda tidak merasa {{ $purpose === \App\Models\EmailOtp::PURPOSE_REGISTER ? 'mendaftar' : 'meminta reset password' }}, abaikan email ini.

--
{{ \App\Models\PlatformSetting::platformName() }}
