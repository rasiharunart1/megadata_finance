<?php

/*
|--------------------------------------------------------------------------
| Identitas merek aplikasi
|--------------------------------------------------------------------------
|
| Satu sumber untuk nama produk. Nama ini dipakai sebagai bawaan bila Super Admin
| SaaS (Branding Platform) atau perusahaan (Profil Perusahaan) belum mengaturnya.
|
*/

return [
    'name' => env('BRAND_NAME', 'NHMedia Finance'),
    'tagline' => env('BRAND_TAGLINE', 'Finance Management'),
];
