# Roadmap

Arah: **UMKM siap pakai → enterprise → modul/fitur kustom.** Urutan di bawah mengikuti prioritas. Item bertanda ❓ butuh keputusan pemilik sebelum dikerjakan.

## P0 — Kepercayaan angka (sedang berjalan)
- Audit finance Fase 2, test Fase 3, perbaikan Fase 4 (lihat `PROGRESS.md`).
- Standarkan perhitungan uang tanpa float (BCMath/helper) bila audit membuktikan ada selisih.
- Jalankan test suite di PostgreSQL (bukan hanya SQLite) agar CHECK & RLS ikut teruji.
- Opsional (usulan, belum disetujui): `php artisan finance:health-check {tenant?}` menjalankan semua invariant pada data nyata.

## P1 — Siap pakai UMKM
- Onboarding: COA bawaan UMKM (dagang/jasa) + template jurnal umum (jual tunai, beli, gaji, setor/tarik kas).
- Alur input paling umum tanpa istilah akuntansi, **tetap lewat Jurnal** (satu pintu) — mis. template "Terima kas", "Bayar biaya".
- Laporan inti rapi & bisa dicetak: Laba Rugi, Neraca, Arus Kas, Buku Besar (PDF/Excel sudah ada).
- Backup & restore tenant yang teruji (backup ada, restore ❓).
- Redesign UI (setelah audit & bugfix): audit → kritik desain → arah desain → implementasi per halaman. Hormati prinsip: tidak mengubah rumus, skema, route.
- Kebijakan retensi data/log (lihat memori "Data retention strategy").

## P2 — Fondasi modul & kustomisasi (sebelum enterprise)
Tujuan: menambah fitur tanpa mengutak-atik inti pembukuan.
- ❓ **Registry modul**: tiap modul mendaftarkan route, menu (`Navigation`), permission, dan migrasi sendiri. Bisa dinyalakan per paket/tenant (sudah ada `plans`; tambah *feature flags*).
- ❓ **Event domain** (`JournalApproved`, `PeriodClosed`, …) agar modul lain bereaksi tanpa mengubah `JournalService`.
- **Kontrak posting tunggal**: modul apa pun yang menghasilkan transaksi **harus** memanggil `JournalService` (jaga aturan balance, periode, audit). Dicatat sebagai ADR.
- Field kustom per tenant (mis. dimensi/tag di baris jurnal: proyek, departemen, cabang) — dasar laporan per segmen.
- API v1 distabilkan + versi, dokumentasi, webhook.
- Penamaan & struktur folder modul (mis. `app/Modules/<Nama>/`) ❓ — putuskan lewat ADR sebelum modul pertama dibuat.

## P3 — Naik ke enterprise
- **Maker-checker** terkonfigurasi per tenant (saat ini self-approval diterima untuk UMKM).
- **Permission granular** (bukan hanya 3 role): izin per aksi, role kustom.
- **Organisasi → banyak perusahaan** (multi-entity), konsolidasi, akun antar-perusahaan (lihat memori "Business flow roadmap").
- **Tahun fiskal terkonfigurasi** per tenant; kunci periode per modul.
- **Piutang/Hutang (AR/AP)** dengan aging, sub-ledger terekonsiliasi ke buku besar.
- **Rekonsiliasi bank**, impor mutasi.
- **Multi-currency**: kurs per transaksi, selisih kurs terealisasi/belum.
- **Budget & variance**, **dimensi/segmen**, **approval berjenjang**.
- Penyusutan fiskal; **Inventory/HPP** (lihat memori "Gold shop plan": modul stok opsional).
- **Payroll / PPh 21** ❓ (di luar fokus pembukuan; putuskan dulu).
- SSO/SAML, IP allowlist, log akses; skalabilitas: partisi tabel besar, antrian untuk laporan berat, retensi log berjenjang.

## Dikesampingkan sementara (sesuai keputusan pemilik)
Melebar ke modul aset/industri khusus tanpa diminta; jalur input paralel selain Jurnal.
