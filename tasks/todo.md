# Task List — FM Megadata (2 Minggu / 10 Hari Kerja)

> Sumber: [plan.md](plan.md). Tiap task ≤ 1 sesi fokus, ≤ 5 file. Centang + update [PROGRESS.md](../docs/PROGRESS.md) saat selesai. Akhir pekan (31 Okt–1 Nov, 7–8 Nov) = buffer, tanpa task terjadwal.

## Hari 1 — Setup & Fondasi (28 Okt)

- [x] T1: Install dependencies (boost, breeze, excel, dompdf, activitylog)
  - Acceptance: `composer show` memuat 5 package; `php artisan boost:install` selesai
  - Verify: `php artisan migrate` jalan tanpa error
  - Files: `composer.json`, `composer.lock`
- [x] T2: Setup PostgreSQL + re-seed + verifikasi angka NERACA
  - Acceptance: `.env` DB_CONNECTION=pgsql; `migrate:fresh --seed` sukses; saldo kategori 2025-10 = SQLite (Aset 6.987.132.220,40)
  - Verify: tinker query saldo kategori = angka Excel
  - Files: `.env`

## Hari 2 — Auth, Role & Layout (29 Okt)

- [x] T3: Breeze auth + bahasa Indonesia + layout sidebar
  - Acceptance: login/logout bekerja; UI Indonesia; sidebar 8 menu
  - Verify: manual login 3 user seeder
  - Files: `resources/views/` (auth, layouts), `app/View/Components/`
- [x] T4: Role gate + User management CRUD (super admin)
  - Acceptance: operator 403 di /users; super admin CRUD user; ganti password sendiri
  - Verify: Pest test role 403
  - Files: `app/Http/Middleware/EnsureRole.php`, `routes/web.php`, `app/Http/Controllers/UserController.php`
- [x] T5: Pest test fondasi (auth + role)
  - Acceptance: test login 3 role + 403 assertions lulus
  - Verify: `php artisan test`
  - Files: `tests/Feature/AuthTest.php`

## Hari 3 — Master Data (30 Okt)

- [x] T6: CoA tree view + CRUD + validasi prefix
  - Acceptance: tree 154 akun render; tambah/edit/nonaktif akun; kode prefix valid per kategori
  - Verify: manual + Pest test validasi prefix
  - Files: `app/Http/Controllers/AccountController.php`, `resources/views/accounts/`
- [x] T7: Vendor + rate pajak CRUD
  - Acceptance: CRUD 6 vendor & 3 tarif bekerja
  - Verify: manual
  - Files: `app/Http/Controllers/VendorController.php`, `TaxRateController.php`, views
- [x] T8: Periode list + open/close + guard
  - Acceptance: periode closed menolak jurnal baru (validasi)
  - Verify: Pest test guard
  - Files: `app/Http/Controllers/PeriodController.php`, `app/Http/Requests/JournalRequest.php`

## Hari 4 — Jurnal Core (31 Okt)

- [x] T9: Form jurnal multi-baris + auto-numbering + validasi balanced
  - Acceptance: input 2+ baris, D≠K ditolak server; journal_no auto J-YYYY-NNNN
  - Verify: Pest test balanced validation
  - Files: `app/Http/Controllers/JournalController.php`, `app/Services/JournalService.php`, `resources/views/journals/`
- [x] T10: Workflow draft → approve/reject
  - Acceptance: operator buat draft; admin approve; jurnal approved masuk saldo; reject kembali ke draft (operator revisi, jejak di audit log); draft bisa diedit semua operator; self-approval diperbolehkan
  - Verify: Pest test workflow
  - Files: `JournalController.php`, `app/Policies/JournalPolicy.php`

## Hari 5 — Reversal, Template & PPN — CP M1 (2 Nov)

- [x] T11: Reversal jurnal
  - Acceptance: tombol reverse → jurnal mirror D↔K; original status reversed
  - Verify: Pest test reversal
  - Files: `JournalService.php`
- [x] T12: Template transaksi (seed 5+ template) + kalkulator PPN
  - Acceptance: 5+ template ter-seed dari pola jurnal Excel (bayar upstream, PPN keluaran/masukan, gaji, listrik/operasional, pendapatan internet); pakai template mengisi form; PPN 11% DPP↔total
  - Verify: manual + Pest test template
  Tables: `journal_templates`, `journal_template_lines` (migration baru — ASK FIRST per SPEC)
  - Files: migration, `JournalTemplateController.php`, views

## Hari 6 — Buku Besar & Dashboard (3 Nov)

- [x] T13: Neraca saldo + buku besar
  - Acceptance: buku besar akun 1-10100 menampilkan mutasi seeder; neraca saldo total D=K
  - Verify: Pest test angka
  - Files: `app/Services/LedgerService.php`, `LedgerController.php`, views
- [x] T14: Dashboard (kas/bank, P&L berjalan, grafik 12 bulan)
  - Acceptance: kartu & grafik render dengan data seeder
  - Verify: manual
  - Files: `app/Http/Controllers/DashboardController.php`, views

## Hari 7 — Laporan Keuangan (4 Nov)

- [x] T15: Laba rugi + neraca + versi disesuaikan + komparatif YoY
  - Acceptance: LR & Neraca 2025-10 = angka Excel ±1 sen; neraca punya toggle komparatif (kolom Tahun Lalu, Selisih, % Perubahan; kosong + hint jika tahun lalu belum closed)
  - Verify: Pest test assert 6.987.132.220,40
  - Files: `app/Services/ReportService.php`, `ReportController.php`, views
- [x] T17: Jurnal penyesuaian (type=adjustment) + kertas kerja
  - Acceptance: form adjustment (input operator, approve admin); laporan disesuaikan memasukkan jurnal adjustment
  - Verify: manual + Pest
  - Files: `JournalController.php`, `ReportService.php`

## Hari 8 — Export Excel & PDF — CP M2 (5 Nov)

- [x] T16: Export Excel + PDF semua laporan
  - Acceptance: LR, neraca, buku besar, neraca saldo, kertas kerja bisa di-export xlsx + PDF (kop laporan, blok ttd, format angka)
  - Verify: file terunduh & terbuka
  - Files: `app/Exports/`, `ReportController.php`

## Hari 9 — Tutup Buku, Penyusutan & Audit (6 Nov)

- [x] T18: Tutup buku (jurnal penutup P&L → ekuitas)
  - Acceptance: tutup periode dummy → jurnal penutup dibuat; periode closed; eksekusi super admin saja (admin 403); wizard menolak jika masih ada draft/rejected
  - Verify: Pest test tutup buku
  - Files: `app/Services/ClosingService.php`, `PeriodController.php`
- [x] T19: Register aset dari Excel + jadwal penyusutan + jurnal bulanan
  - Acceptance: aset di-seed dari Excel (agregat per kategori: saldo akumulasi 1-10751…1-10760 ÷ rate bulanan ±602.083, tanggal perolehan estimasi); tombol buat jurnal penyusutan bulan X; akumulasi cocok dengan saldo akun
  - Verify: manual + Pest
  Tables: `assets` (migration baru — ASK FIRST)
  - Files: migration, `AssetsSeeder.php`, `AssetController.php`, `app/Services/DepreciationService.php`
- [x] T20: Audit log (spatie/activitylog) + halaman lihat
  - Acceptance: SEMUA mutasi data oleh SEMUA role tercatat (jurnal create/update/submit/approve/reject/reverse, CoA/vendor/rate/template CRUD, periode open/close/tutup buku, user CRUD, pengaturan); super admin bisa lihat semua, admin terbatas transaksi
  - Verify: manual + Pest (aktivitas approve jurnal tercatat)
  - Files: `config/activitylog.php`, `AuditLogController.php`, views

## Hari 10 — API, Hardening & UAT (10 Nov)

- [x] T21: API v1 Sanctum full scope (token, journals, approve/reject/reverse, reports, dashboard)
  - Acceptance: POST /api/v1/auth/token → token; GET /api/v1/journals 200; POST approve dengan token operator → 403, admin → 200
  - Verify: Pest test API
  - Files: `routes/api.php`, `app/Http/Controllers/Api/`
- [x] T22: Rate limit + CORS + final test suite
  - Acceptance: throttle aktif; semua test hijau
  - Verify: `php artisan test`
  - Files: `bootstrap/app.php`, `config/cors.php`
- [x] T23: UAT checklist + ganti password + deploy prep
  - Acceptance: 10 success criteria SPEC §1 hijau; password default diganti
  - Verify: checklist manual dengan user
  - Files: `docs/DEPLOYMENT.md`

## Definition of Done per Task

1. Acceptance criteria terpenuhi
2. `php artisan test` hijau (atau test baru ditambahkan)
3. Update PROGRESS.md
4. UI bahasa Indonesia

## Tambahan (28 Okt 2026) - Bulk Input

- [x] T24: Bulk adding di semua form input master data + jurnal
  - Acceptance: paste dari Excel (TAB-separated) di accounts, vendors,
    tax-rates, assets, users create form + jurnal paste-lines; preview
    client-side; error per baris; activity log tercatat
  - Verify: BulkTest 21/21 + full suite 157/157 + browser manual
  - Files: app/Support/BulkParser.php, 5 controller bulkStore,
    partials/bulk-panel.blade.php, public/js/bulk-form.js,
    public/js/journal-form.js, 5 create view, journals/form.blade.php,
    tests/Feature/BulkTest.php


## 2026-10-28 ? SoD Hardening Complete
- [x] Gate type jurnal operator (web + API)
- [x] Periode close/reopen/archive super-admin only + reason wajib
- [x] Audit log admin+super_admin only
- [x] Fix Gate admin tidak terdefinisi (AppServiceProvider)
- [x] Fix ClosingService 404 ? ValidationException pesan jelas
- [x] Tampilkan $errors di periods/index.blade.php
- [x] +11 test baru, full suite 168/168 hijau (449 assertions)
- [x] Browser verification: error tutup buku tampil, operator restricted

## Integrasi Data Excel + Fix Double-Count Neraca — SELESAI (2026-10-28)

- [x] Seed data Excel ke DB production (154 akun, 145 jurnal, 4 periode: 2023 archived, 2025 closed, 2026-10 open)
- [x] Journal::archivedPeriodIds() + applyBookBoundary() helper
- [x] Boundary di ReportController (neraca + laba rugi) & ReportApiController
- [x] Retained earnings neraca = NET nominal kumulatif (immune closing)
- [x] LedgerController: fix string date trial balance + zero-pad + boundary
- [x] WorksheetController: TB exclude adj/dep periode berjalan (fix adj dobel)
- [x] ClosingService: return ?Journal, empty-lines tanpa throw, endOfMonth
- [x] JournalService::nextJournalNumber regex fix (suffix -ADJ)
- [x] PeriodController::closeBook handle null journal
- [x] Account::balance() dihapus
- [x] BookBoundaryTest (5 test regression)
- [x] Full suite 173 test hijau
- [x] Verifikasi production: Aktiva 2025-10 = 6.987.132.220,40, LR = -140.882.129,75, identitas hold
- [x] Verifikasi UI superadmin: neraca, neraca saldo, kertas kerja
- [x] Redesign UI (spreadsheet style + hamburger sidebar) — selesai 2026-10-28: 15 halaman + login, 173 test hijau, angka laporan terverifikasi

- [x] Tambah visualisasi data realtime di dashboard (Chart.js + polling 30s, selesai 2026-10-28)

## 2026-10-28 — Modal Add-Form (DONE)
- [x] Konversi semua action tambah data ke modal popup form di halaman index (7 modul)
- [x] Fix bug kritis lines naming (journal-form.js, template-form.js) -> lines[IDX][field]
- [x] Fix variable leak $journal di journals/index (modal create jadi mode edit)
- [x] Fix reversalOf -> reversedJournal (controller web + api + view show)
- [x] Fix flash bulkStore (5 controller)
- [x] Fix assets/index duplikat @if (500 error)
- [x] Cleanup data test, regression check (TB balance, 145 jurnal approved)
- [x] npm run build
- [x] Pest 173/173 hijau

## [x] Fix laporan keuangan kosong + verifikasi out-frame (2026-10-29)
- [x] `Period::defaultReportPeriod()` ? default periode laporan otomatis ke periode data terakhir ber-jurnal-approved (bukan now())
- [x] Diterapkan di ReportController, WorksheetController, LedgerController, ExportController, ReportApiController
- [x] Empty state di blade Laba Rugi & Neraca
- [x] Verifikasi out-frame programatik: semua halaman bersih di 5 viewport (desktop/tablet/mobile)
- [x] Tabel aset di-upgrade ke `.sheet-scroll` (konsistensi spreadsheet)
- [x] Regression: 173 test hijau
- [x] Fix hub Laporan Keuangan empty: snapshot keuangan + filter periode (ReportController::index, balanceTotals, route, blade) ? verified 173 tests pass

## [x] Kalkulator otomatis PPN & BHP USO — by system (2026-10-29)
- [x] TaxCalculationService: rateFor date-aware, splitInclusive (L59=F59/1.11), addExclusive (M21=L21*1.11), bhpUso (K59=I58*0.0175, K60=I58*0.005)
- [x] Endpoint GET /journals/tax-config + POST /journals/calculate (validasi + auth)
- [x] Panel kalkulator di form jurnal (create & edit): 3 mode, preview live, tombol tambah ke jurnal
- [x] journal-form.js: fetch rates, debounce preview 250ms, addLine + recalc
- [x] 17 test baru (11 unit + 6 feature) lulus; full suite 190/190 (522 assertions)
- [x] Verifikasi browser E2E: 3 mode API benar, UI preview + generate lines, submit draft J-2026-0004, audit log create & delete tercatat, data test dibersihkan


## [x] Excel coverage 100% ? 7 fitur gap terakhir (2026-10-29)
- [x] YoY Neraca: saldo tahun lalu + kolom PERUBAHAN (NERACA kolom E-F)
- [x] Blok TTD laporan: signatories maker/approver di Laba Rugi, Neraca, PDF (r59-64, r123-128)
- [x] Ref baris jurnal: journal_lines.ref (Jurnal kolom F)
- [x] Kuantitas aset: quantity/unit/unit_price + bulk 15 kolom auto-detect (JURNAL PUSKO H-J)
- [x] Rekonsiliasi dana belum konfirmasi 2-20601: /reconciliations + jurnal adjustment draft (NERACA DISESUAIKAN L-N)
- [x] Penyesuaian versi BUMDes: bumdes_adjustments + toggle versi (LABA RUGI kolom G, NERACA N/O)
- [x] Catatan laporan per akun: accounts.report_note (LABA RUGI kolom K)
- [x] Bug fix: validated() wildcard rules, Blade inline @if, applyBookBoundary null, BOM SignatoryController, target_account_id nullable, quantity decimal render
- [x] 27 test baru; full suite 217/217 (594 assertions)
- [x] Verifikasi browser: nav + 3 halaman baru render bersih

## Profil & Hirarki Role (2026-10-30) — SELESAI

- [x] Self-edit profil: `PUT /profile` + form editable nama/email di halaman profil
- [x] Guard super admin terakhir: blokir demote/nonaktifkan/hapus super admin aktif terakhir di tenant
- [x] Hirarki role: EnsureRole level-based (master_admin > super_admin > admin > operator)
- [x] Guard manajemen user: canManage() + canAssignRole() di model User
- [x] Test: 17 test baru (ProfileTest +3, RoleHierarchyTest +14), full suite 248/248 hijau
