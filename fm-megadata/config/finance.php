<?php

return [
    /*
    | Periode reset penghitung nomor voucher (PREFIX-YYYY-MM-NNN).
    | 'yearly'  : INV-2026-08-009 lalu INV-2026-09-010 (penghitung berlanjut sepanjang tahun) — default, keputusan pemilik.
    | 'monthly' : penghitung mulai dari 001 lagi setiap bulan.
    */
    'voucher_reset' => env('FINANCE_VOUCHER_RESET', 'yearly'),
];
