# Progress

_Terakhir diperbarui: 2026-12-08_

## Tujuan produk
1. **Sekarang:** siap dipakai untuk pencatatan keuangan **UMKM** (jurnal, laporan, arus kas, tutup buku).
2. **Nanti:** berkembang ke level **enterprise** dan mendukung **fitur/modul kustom**.
3. **Sesudah audit & perbaikan selesai:** redesign UI (lihat "Antrian").

## Sedang dikerjakan
**Audit finance bertahap** (branch `chore/finance-audit-docs`), panduan: `docs/finance-audit/MASTER_PROMPT_FINANCE_AUDIT.md`.

| Fase | Isi | Status |
|---|---|---|
| 0 | Discovery | ✅ selesai 2026-11-24 |
| 1 | Dokumentasi project (`CLAUDE.md`, `docs/*`, `.claude/commands/*`) | ✅ selesai 2026-11-24, menunggu review pemilik |
| 2 | Audit perhitungan & logika → `docs/audit/FINANCE_AUDIT_REPORT.md` | ✅ selesai 2026-11-24: 23 temuan (1 Critical, 5 High, 9 Medium, 8 Low), menunggu keputusan ❓Q1-Q8 |
| 3 | Test jaring pengaman (`tests/Feature/Finance`, `tests/Unit/Finance`) | ✅ selesai 2026-11-24: 69 test baru, 46 lulus, 16 bug terbukti (skip + ID), 7 todo. Lihat `docs/TESTING.md` |
| 4 | Perbaikan temuan (per temuan, setelah persetujuan) | 🟡 berjalan: FIN-001 ✅, FIN-003 ✅, FIN-002 ✅, FIN-005 ✅, FIN-006 ✅, FIN-023 ✅, FIN-008 ✅, FIN-004 ✅ (2026-11-25; migrasi dijalankan di DB dev 2026-11-28, produksi belum); FIN-009 ✅, FIN-010 ✅, FIN-014 ✅, FIN-013 ✅ (migrasi `tax_role` dijalankan di DB dev 2026-12-03, produksi belum), FIN-011 ✅, FIN-012 ✅ (2026-12-03); temuan Low FIN-016..022 ✅ (2026-12-03). FIN-007 ✅, FIN-015 ✅ (2026-12-04). Seluruh FIN-001..023 selesai. Tersisa: uji nominal sangat besar di PostgreSQL |

**Penyelarasan template Excel "Suhajji Suryo"** (branch `feat/excel-template-alignment`, acuan `docs/GAP_ANALYSIS.md`, catatan `docs/CHANGELOG_FINANCE.md`). Keputusan pemilik 2026-11-28: BKM/BKK/AJP/JU sebagai mode di form Jurnal (satu pintu tetap), Invoice halaman sendiri; tutup buku tahunan; nomor `PREFIX-YYYY-MM-NNN` reset tahunan; selisih saldo awal diserap Laba Ditahan + peringatan.

| Fase | Isi | Status |
|---|---|---|
| 0 | Gap analysis | ✅ 2026-11-28 |
| 1 | Master data: Kode Arus Kas, COA template, Laba Periode Berjalan, halaman Saldo Awal, format Rupiah/tanggal | ✅ 2026-11-28 (migrasi sudah dijalankan di DB dev 2026-11-28; produksi belum) |
| 2 | Jurnal inti: kode arus kas per baris, nomor voucher, mode Jenis Voucher | ✅ 2026-11-28 |
| 3 | Dokumen: Invoice, cetak BKM/BKK/AJP, Terbilang | ✅ 2026-11-28 |
| 4 | Laporan format template + rekonsiliasi kas | ✅ 2026-11-28 |
| 5 | Backfill kode arus kas data lama | ✅ 2026-11-28 (`finance:backfill-cash-flow-codes`; dijalankan di DB dev 2026-11-28: PT Puskomedia 321 baris operasi + 10 mutasi internal, 0 perlu manual; produksi belum) |
| 6 | Tutup buku tahunan | ✅ 2026-11-28 |
| + | Penutupan gap: laporan Jurnal Transaksi, bulan angka, field AJP, menu Profil Perusahaan, cek visual PDF/Excel | ✅ 2026-12-03 |

Audit Fase 4 (FIN-009/010/013/014) dilanjutkan setelah pekerjaan ini, kecuali menyentuh file yang sama.

## Pendaftaran mandiri + OTP Gmail (branch `feat/self-registration-otp`, 2026-12-06)
Selesai dan sudah di `main` (`a8139fb`). Keputusan pemilik: hanya @gmail.com; kirim lewat SMTP Gmail + App Password; OTP untuk verifikasi daftar & lupa password; perusahaan baru wajib disetujui super admin; tidak ada free trial di pendaftaran (hanya paket berbayar aktif). Sebelum dipakai di produksi: isi `MAIL_*` Gmail di `.env` server, `php artisan migrate --force`, pastikan queue worker jalan (lihat `docs/deploy/SETUP-UBUNTU-AAPANEL.md` 6a).

## Gerbang persetujuan + dashboard analitik (branch `feat/pending-gate-dashboard-analytics`, 2026-12-08)
Selesai. Perusahaan yang belum disetujui melihat pop-up "Menunggu persetujuan administrator" yang tidak bisa ditutup (semua route fitur tetap ditolak middleware). Dashboard: 4 KPI + perbandingan bulan lalu + sparkline, ringkasan otomatis, tren 12 bulan + tabel, rasio kunci (ambang umum UMKM, bisa disesuaikan pemilik), laba per bulan, posisi kas, komposisi pendapatan/beban, arus kas per aktivitas, struktur pendanaan, aktivitas pembukuan. Tanpa migration; di server cukup `npm run build`.

## Audit paritas template + dokumentasi + perbaikan bug (2026-12-08)
Paritas aplikasi vs template "Suhajji Suryo": 15/15 sheet tergantikan (`docs/AUDIT-PARITAS-TEMPLATE.md`). Dibuat `PANDUAN-DEVELOPER.md` dan `PANDUAN-SUPER-ADMIN.md`. Bug batas user paket (T1) dan dua teks UI diperbaiki. Terbuka: **G1** import jurnal historis dari Excel, **T2** restore backup dari aplikasi (keduanya fitur baru, menunggu keputusan pemilik), **G2** pastikan migrasi template + `finance:backfill-cash-flow-codes` sudah dijalankan di produksi. Berikutnya: manual book untuk admin/owner perusahaan (`docs/MANUAL_BOOK.md` lama sudah usang).

## Sudah ada sebelumnya (jangan diulang)
Audit lama `docs/finance-audit/01–13` dengan temuan ACC-01..07, CTL-01..03, DATA-01, PERF-01, SEC-01/02, DEP-01 (hampir semua Fixed; lihat `11-BUG-AND-ISSUE-REGISTER.md`). Audit baru memverifikasi ulang secara independen, bukan menimpa.

## Keputusan pemilik yang berlaku
- Self-approval jurnal diterima (CTL-01).
- Jurnal approved boleh diedit dengan log lengkap (CTL-02).
- Input hanya lewat Jurnal; fokus pembukuan & arus kas.

## Hal yang perlu diingat
- Baseline suite sebelum Fase 3: 566 test, 565 lulus, 1 dilewati, 72 detik. Jalankan lewat `run_in_background` (lebih dari 2 menit di terminal biasa tidak diperlukan, tetapi aman).
- Test berjalan di SQLite in-memory: CHECK constraint & RLS PostgreSQL tidak teruji di sana (FIN-003, FIN-007 punya sisi yang hanya tampak di PostgreSQL).

## Blocker
Tidak ada.

## Antrian berikutnya
1. Review dokumen Fase 1 oleh pemilik → lanjut Fase 2.
2. Setelah audit + perbaikan: **redesign UI** (Phase 1–6 dari master prompt UI; mulai dengan audit & kritik desain, tanpa ubah kode, lalu usulan arah desain untuk disetujui). Catatan: gunakan skill `impeccable`. Jangan ubah rumus/skema/route saat redesign.
3. Fondasi modul/enterprise: lihat `docs/ROADMAP.md`.
