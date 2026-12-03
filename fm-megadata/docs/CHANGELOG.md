# Changelog

Format [Keep a Changelog](https://keepachangelog.com/id/1.1.0/). Tanggal `YYYY-MM-DD`.

## [Belum dirilis]

### Added
- 2026-11-24: Dokumentasi project untuk AI & developer: bagian project/aturan emas di `CLAUDE.md`; `docs/ARCHITECTURE.md`, `DATABASE.md`, `MODULES.md`, `FINANCE_RULES.md`, `FINANCE_GLOSSARY.md`, `PROGRESS.md`, `ROADMAP.md`, `TESTING.md`, `CHANGELOG.md`, `decisions/0001-template.md`.
- 2026-11-24: `docs/audit/FINANCE_AUDIT_REPORT.md` (Fase 2: FIN-001..FIN-023, belum ada yang diperbaiki).
- 2026-11-24: Test finance Fase 3: `tests/Unit/Finance/GoldenFormulasTest.php`, `tests/Feature/Finance/{FinanceFixtures,InvariantsTest,GoldenAndEdgeCasesTest,TenantIsolationFinanceTest,AuditFindingsTest}.php` (69 test; 16 bug terbukti ditandai `skip` dengan ID FIN-xxx).
- 2026-11-24: Slash command `.claude/commands/`: `start-session`, `end-session`, `finance-check`, `new-feature`.

### Changed
- _(belum ada)_

### Fixed
- 2026-11-25: **FIN-004** jurnal penyusutan ditautkan ke aset lewat kolom baru `journals.asset_id` (migrasi `2026_11_25_000002`, backfill by kode `[KODE]` hanya bila tepat satu aset cocok). Akumulasi/bulan penyusutan dan cek duplikasi kini memakai `asset_id`, bukan teks keterangan.
- 2026-11-25: FIN-008 — menolak atau menghapus draft jurnal pelepasan aset otomatis mencabut status "dilepas" aset (event model `Journal`).
- 2026-12-03: **FIN-009** kuota jurnal paket hanya menghitung jurnal pengguna bertipe transaksi/penyesuaian (termasuk invoice, tanpa reversal); jurnal sistem (saldo awal, penutup, penyusutan) tidak pernah diblokir. Pengecekan kuota mengunci baris perusahaan di dalam transaksi agar simpan bersamaan tidak melewati batas.
- 2026-12-03: **FIN-010** rute lama `POST /periods/{id}/close` kini lewat gerbang integritas yang sama dengan Tutup Periode (`ClosingService::closePeriod`).
- 2026-12-03: **FIN-013 (sebagian)** tarif BHP USO/USO tidak lagi punya nilai cadangan 1,75%/0,5% (di server maupun pratinjau form); tanpa tarif terdaftar perhitungan ditolak dengan pesan jelas. Pemetaan akun pajak per perusahaan: lihat entri FIN-013 di bawah.
- 2026-12-03: **FIN-013** kolom baru `accounts.tax_role` (migrasi `2026_12_03_000001`, unik per perusahaan): PPN Masukan, PPN Keluaran, Hutang BHP USO, Beban BHP USO dipilih di form akun (Peran Pajak), harus cocok kategorinya. Kalkulator pajak tidak lagi memakai kode akun tetap. Migrasi menandai otomatis akun berkode lama 1-10500 / 2-20500 / 2-20400 / 9-90000 untuk perusahaan yang sudah ada.
- 2026-12-03: **FIN-011** (Q3) periode dibuka kembali berurutan dari yang terbaru; membuka periode bila periode sesudahnya masih ditutup ditolak dengan daftar periode yang harus dibuka dulu. Periode yang dibuka lagi bisa ditutup ulang (sejak tutup buku tahunan tidak ada jurnal penutup bulanan yang menghalangi).
- 2026-12-03: **FIN-012** perlindungan klik ganda (`App\Support\IdempotencyGuard`): form Jurnal dan Invoice membawa token sekali pakai (`submission_token`), API jurnal menerima header `Idempotency-Key`. Token diklaim atomik per perusahaan/pengguna/aksi; kiriman ulang diarahkan ke data yang sudah dibuat (API: 200 + `Idempotent-Replayed: true`), kiriman yang masih diproses dijawab 409. Kiriman yang gagal validasi melepas token. Tombol simpan invoice dinonaktifkan saat dikirim.
- 2026-12-04: **FIN-007** aritmetika uang tanpa float: `App\Support\Money` mendapat `add/sub/mul/div/round/cmp/min/max/abs/toFloat` (BCMath, pembulatan setengah menjauhi nol = `round()` PHP sehingga angka golden tidak bergeser). Dikonversi: kalkulator pajak (DPP/PPN/BHP/USO), penyusutan & nilai buku aset (`*Amount()` string), pelepasan aset, pemeriksaan tutup buku, saldo akun (`bookBalanceAmount`), Buku Besar & Neraca Saldo (saldo berjalan & total), Kertas Kerja, Arus Kas lama + proyeksi, Perubahan Modal lama, Laba Rugi dashboard, export Neraca Saldo. Signature publik yang dipakai dashboard/API/test tetap mengembalikan float, tetapi nilainya berasal dari hasil BCMath (aman sampai ±90 triliun). Sisa `(float)` hanya konversi keluaran satu nilai (API, dashboard, export) dan MRR platform (harga paket, bukan pembukuan).
- 2026-12-03: **Temuan Low.** Setujui/tolak/hapus jurnal draft dipusatkan di `JournalService::approve/reject/deleteDraft` (web, bulk, API): atomik dengan kunci baris, cek status + periode terbuka, approve juga memeriksa total header = jumlah baris (FIN-021). Jurnal ditolak tidak lagi mengisi `approved_by/approved_at`; penolak tercatat di log (FIN-016). Status `reversed` dihapus dari filter jurnal dan grafik dashboard karena tidak pernah dipakai (FIN-017). Filter `period` web/API divalidasi; aturan `App\Rules\TenantAccount` menggantikan `exists:accounts,id` di kalkulator pajak, aset, dan template jurnal sehingga akun perusahaan lain ditolak (FIN-018). API Neraca memakai `BalanceSheetReport` + field `balanced`/`difference` (FIN-022). FIN-019 sesuai desain (Arus Kas per kode), FIN-020 sudah diperbaiki 2026-11-28. Perbaikan tambahan: bulk hapus kini melewati jurnal invoice (dulu bisa terhapus), bulk tolak tidak lagi melewatinya.
- 2026-12-03: **FIN-014** middleware `company` (`EnsureCompanyContext`): Super Admin yang belum masuk ke perusahaan tidak bisa membuka halaman/API data keuangan (web diarahkan ke daftar perusahaan, API 409). Helper test `enterCompanyAsSuperAdmin()` untuk test yang bertindak sebagai super admin di data perusahaan.
- 2026-12-04: **FIN-015** akun Laba Rugi di Buku Besar, Neraca Saldo, dan Kertas Kerja mulai dari nol per 1 Januari. Laba/rugi tahun lalu yang belum ditutup tampil di Laba Ditahan (tanpa jurnal, sama seperti Neraca) beserta peringatan "Tahun X belum ditutup buku"; Neraca Saldo tetap seimbang (baris virtual bila belum ada akun Laba Ditahan). Hitungan Neraca Saldo halaman + Excel disatukan di `TrialBalanceReport`.
- 2026-11-25: **FIN-023** bulan terakhir umur aset menyerap sisa pembulatan penyusutan; tidak ada jurnal Rp 0,01 di bulan ke-(umur+1).
- 2026-11-25: **FIN-006** penomoran jurnal dihitung numerik (aman melewati 9.999/tahun), nomor bersuffix ikut dihitung, dan kunci advisory PostgreSQL per (perusahaan, tahun) mencegah nomor kembar saat input bersamaan.
- 2026-11-25: **FIN-005** mengubah saldo awal akun ditolak bila sudah ada periode ditutup; perubahan yang diizinkan dicatat sebelum/sesudah di log jurnal saldo awal; jurnal tidak ditulis ulang bila isinya tidak berubah.
- 2026-11-25: **FIN-002** satuan tarif pajak tunggal = pecahan (0.11 = 11%); form/bulk menerima persen dan mengonversi; tebakan `> 1` dihapus; migrasi `2026_11_25_000001` menormalkan nilai > 1 (nilai ambigu 0.2–1 dicatat di log untuk dicek manual).
- 2026-11-25: **FIN-003** nominal jurnal maksimal 2 desimal (ditolak, bukan dibulatkan diam-diam); pemeriksaan seimbang memakai BCMath eksak tanpa toleransi 0,005.
- 2026-11-25: **FIN-001** tipe jurnal `opening`/`closing` tidak lagi bisa dipilih manual (web & API) dan tidak bisa diubah lewat edit; Laba Rugi tidak bisa lagi berbeda dari Neraca karena salah tipe.

### Removed
- _(belum ada)_

## Riwayat sebelum dokumen ini
Lihat `git log` dan `docs/finance-audit/11-BUG-AND-ISSUE-REGISTER.md` (perbaikan ACC/CTL/DATA/PERF/SEC/DEP, termasuk migrasi `2026_11_24_000001` dan `000002`).
