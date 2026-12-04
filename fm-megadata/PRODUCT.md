# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Admin pembukuan UMKM** (role `admin`): menginput jurnal (BKM, BKK, AJP, JU), invoice, saldo awal, menyetujui jurnal, menutup periode, mencetak laporan.
- **Pemilik usaha** (role `owner`, hanya lihat): memantau Laba Rugi, Neraca, Arus Kas, dan saldo kas.
- **Super Admin platform** (`super_admin`): mengelola perusahaan (tenant), paket, dan pengguna; masuk ke satu perusahaan untuk melihat datanya.
- Pemakaian **seimbang antara desktop dan ponsel** (keputusan 2026-12-04): input dan membaca laporan harus sama nyaman di keduanya.
- Pengembang dan banyak pengguna **tidak berlatar belakang akuntansi**; istilah finance perlu dijelaskan sederhana.

## Product Purpose

Aplikasi pembukuan dan manajemen keuangan SaaS multi-tenant, hasil konversi workbook Excel "Template Laporan Keuangan". Mengubah transaksi harian menjadi laporan keuangan yang benar (Jurnal → Buku Besar → Neraca Saldo → Laba Rugi, Neraca, Perubahan Modal, Arus Kas) dan bisa dicetak PDF/Excel. Sukses = angka selalu benar dan seimbang, dan pengguna awam bisa mencatat transaksi tanpa takut salah.

## Positioning

Mengikuti persis struktur template Excel yang sudah dikenal pemilik (kode akun, Kode Arus Kas, voucher BKM/BKK/AJP/JU, format laporan), tetapi dengan aturan akuntansi yang dijaga sistem: jurnal wajib seimbang, periode terkunci, tutup buku tahunan, audit log, multi-perusahaan.

## Operating Context

- Satu pintu input: semua transaksi lewat form Jurnal (mode BKM/BKK/AJP/JU); Invoice punya halaman sendiri.
- Alur kerja: draft → approve → laporan; tutup periode bulanan (mengunci), tutup buku tahunan (jurnal penutup).
- Laporan dibaca di layar, dicetak PDF (dompdf), dan diexport Excel; tabel angka padat dengan kolom Debit/Kredit.
- Konteks perusahaan aktif selalu ada; super admin harus memilih perusahaan dulu.
- Bahasa UI: Indonesia. Uang: Rupiah, negatif dalam kurung, tanggal "22 Agustus 2026".

## Capabilities and Constraints

- Stack: Laravel 13, Blade + Alpine.js + Tailwind 3 (Vite), Chart.js, dompdf, maatwebsite/excel. Dark mode lewat CSS variable.
- Redesign tidak boleh mengubah skema database, rumus finance, route, atau autentikasi/otorisasi.
- Backend adalah sumber kebenaran angka; JS hanya tampilan.
- Tampilan PDF dirender dompdf (CSS terbatas); tampilan cetak tidak boleh bergantung pada efek layar.
- Modul: Dashboard, COA, Kode Arus Kas, Saldo Awal, Jurnal, Template Jurnal, Invoice, Buku Besar, Neraca Saldo, Kertas Kerja, laporan template, Periode & Tutup Buku, Pajak, Aset, Penandatangan, Pengguna, Audit Log, Manajemen Data, 2FA, Platform (tenant, paket).

## Brand Commitments

- **White-label** (keputusan 2026-12-04): nama dan logo bisa berganti per perusahaan/instalasi (`BRAND_NAME`, branding tenant). Desain tidak boleh bergantung pada satu merek atau satu warna logo.
- Logo bawaan saat ini: `public/images/logo.svg`, `logo-light.svg` (MEGADATA), bukan komitmen visual.

## Evidence on Hand

- Template Excel acuan: `docs/master template excel/Template Laporan Keuangan - Suhajji Suryo.xlsx`.
- Data contoh untuk dev: `php artisan db:seed --class=DevExcelSeeder`.
- Tidak ada testimoni, pelanggan, atau angka pemasaran; jangan dibuat-buat.

## Product Principles

1. Angka benar dan terlihat benar: status seimbang/tidak seimbang selalu jelas.
2. Satu pintu input, sedikit istilah: pengguna awam bisa mencatat tanpa paham akuntansi.
3. Padat tapi terbaca: tabel keuangan diutamakan untuk dipindai, di desktop maupun ponsel.
4. Netral merek: identitas perusahaan pengguna yang tampil, bukan identitas aplikasi.

## Accessibility & Inclusion

WCAG 2.2 AA: kontras teks cukup, bisa dipakai dengan keyboard, fokus terlihat, informasi tidak hanya lewat warna (debit/kredit, status), target sentuh memadai di ponsel.
