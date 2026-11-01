# 2026-11-02 — Modul Rekonsiliasi Bank (H-04 selesai)

**Fitur:** Modul Rekonsiliasi Bank untuk akun 1-100xx, menutup temuan H-04 dari audit paritas Excel. Sebelumnya rekonsiliasi hanya menangani suspense 2-20601, sedangkan Excel kolom K–P NERACA DISESUAIKAN berisi rekonsiliasi bank manual.

- Model: `BankReconciliation` (recalculate difference = adjustedBank − adjustedBook, periodLabel) + `BankReconciliationItem` (typeLabels, sideLabels); multi-tenant via BelongsToTenant.
- Controller: `BankReconciliationController` — index/create/store/show/edit/update/confirm/destroy + endpoint JSON `book-balance` (hitung saldo buku dari jurnal approved). Guard: hanya admin+; confirm & edit & delete hanya untuk status draft.
- Views: `bank-reconciliations/index` (pagination, badge status, highlight selisih), `form` (tabel item dinamis + fetch saldo buku via AJAX), `show` (kartu saldo + tombol confirm + warning bila selisih ≠ 0).
- JS: `bank-reconciliation-form.js` (dinamis item + fetch book balance), diduplikasi ke `public/js/` sesuai konvensi.
- Route: `book-balance` didaftarkan SEBELUM resource agar tak tertangkap route `show`.
- Tests: `tests/Feature/BankReconciliationTest.php` (9 test). Full suite **317/317 PASSED** (855 assertions).
- Docs: `AUDIT-PARITAS-EXCEL.md` diperbarui — H-04 ditandai RESOLVED, HIGH kini 0.

# 2026-11-01 — Hapus fitur Penyesuaian BUMDes (selesai)

**Keputusan user:** fitur Penyesuaian BUMDes dihapus total. Fokus aplikasi = transformasi inti pengolahan data sesuai workbook Excel sumber: **COA, Jurnal, Buku Besar, Neraca, Laba Rugi**.

- Hapus: BumdesAdjustmentController, BumdesAdjustment (model), BumdesAdjustmentTest (6 test), views bumdes-adjustments/ (index+form), 6 route, menu sidebar, toggle "Versi BUMDes" di Laba Rugi & Neraca (web + PDF), logika version/adjustment di ReportController & ExportController.
- Migration: blok create `bumdes_adjustments` dihapus dari 2026_10_29; keluar dari `$domainTables` 2026_10_30; migration baru `2026_11_01_000000_drop_bumdes_adjustments_table` (dropIfExists) agar production aman drop tabel.
- Services: `bumdes_adjustments` keluar dari TenantBackupService::$tables & TenantResetService::wipe().
- Tests: BulkActionTest — import, 2 test bulk bumdes, 1 dataset dihapus.
- Docs: README (fokus inti), UAT-CHECKLIST, WORKFLOW-ROLES disesuaikan. Entry historis lain dibiarkan (log sejarah).
- Sisa referensi "bumdes" hanya data historis: tools/extract_excel.py (nama file Excel sumber), journals_2023.json (deskripsi jurnal asli), konteks sejarah di docs lama.

# 2026-10-28 â€” Dark / Light Mode (neumorphism theme-aware)

- `resources/css/app.css` di-rewrite penuh ke design system berbasis CSS variables: token `:root` (light) & `.dark` (dark) untuk surface, shadow neumorphic, teks, border tabel, badge, chip, flash, overlay.
- `tailwind.config.js`: `darkMode: 'class'` + surface diubah ke pola `rgb(var(--surface-rgb) / <alpha-value>)` agar `bg-surface` / `bg-surface-light/60` otomatis mengikuti tema.
- Toggle tema: tombol sun/moon di topbar (app layout) & fixed kanan-atas (guest layout); `window.toggleTheme` di `app.js` (toggle class `.dark` + simpan `localStorage.theme`).
- Anti-FOUC: inline script di `<head>` kedua layout memasang class `.dark` sebelum paint (localStorage > prefers-color-scheme).
- Logo swap: `logo-light.png` (wordmark putih) tampil di dark mode â€” sidebar, guest, `application-logo` component.
- Chart.js theme-aware: `applyChartTheme()` + `MutationObserver` di `dashboard.js` â€” warna bar/doughnut/grid/border chart berganti real-time saat tema berubah.
- Override `.dark .<utility>` untuk utility Tailwind & arbitrary hex yang dipakai views (text/bg/border) tanpa menyentuh puluhan file blade.
- Class baru menggantikan inline style: `.topbar`, `.chip`, `.flash-success`, `.flash-error`, `.user-chip`, `.dropdown-panel`, `.modal-panel`, `.backdrop`.
- Verifikasi: build Vite OK; browser (dashboard + audit-logs + login) dark/light toggle, persist localStorage, chart re-theme via pixel check; Pest 173/173 hijau.

# PROGRESS â€” FM Megadata

# 2026-10-30 - Bulk CRUD select & select-all (selesai)

**Fitur:** Semua halaman index (10 resource) kini punya bulk actions: checkbox per baris, select-all header, floating bulk bar, dan endpoint bulk update/destroy/approve/reject.

- Resource: journals (approve/reject/destroy draft), accounts (update/destroy), users (update/destroy), assets, vendors, tax-rates, journal-templates, signatories, bumdes-adjustments (destroy), platform tenants (update aktif/suspend).
- Trait HandlesBulkActions::validateBulkIds - required, array, min 1, max 500, integer.
- Guard mengikuti aksi tunggal: signatory & platform tenants super/master admin only; journal approve/reject admin+; user self-skip & last-super-admin guard; CoA parent-with-children skip & journal-lines jadi deactivate.
- Partial partials/bulk-bar.blade.php + fungsi JS global bulkToggleAll/updateBulkBar/bulkSubmit/bulkClear di app.js; checkbox per-row pakai attribute form=bulk-form.
- Fix route ordering: bulk routes wajib terdaftar SEBELUM resource/parameterized routes - DELETE /resource/bulk-destroy akan match DELETE /resource/{model} jika resource route terdaftar duluan (binding gagal, 404). Dipindah di grup users, signatories, accounts, journals, bumdes-adjustments.
- 29 feature tests baru (BulkActionTest.php) - total suite 286/286 hijau (785 assertions).

**File:** routes/web.php, app/Http/Controllers/Concerns/HandlesBulkActions.php, 10 controller, resources/views/partials/bulk-bar.blade.php, resources/js/app.js, 10 view index, tests/Feature/BulkActionTest.php, docs/WORKFLOW-ROLES.md (2.1), docs/UAT-CHECKLIST.md (I).


## 2026-10-28 â€” Visualisasi realtime dashboard (selesai)

**Fitur:** Dashboard kini punya 3 chart Chart.js + live update polling 30 detik.

- Endpoint JSON `/dashboard/data` (auth+verified) â€” dipakai render awal (embed `window.dashboardData`) dan polling.
- Chart tren: bar Pendapatan vs Beban, 12 periode terakhir yang ADA jurnal di DB (bukan window kalender â€” data historis 2023/2025 tetap tampil). Label header pakai `scopeLabel` ("4 periode terakhir").
- Chart status: doughnut Draft/Approved/Rejected/Reversed â€” window tren (align dengan antrian approval all-period).
- Chart Top 5 Beban: horizontal bar â€” periode berjalan, fallback ke periode tren terakhir bila kosong (label `expensePeriodLabel` menunjukkan periode data, mis. "Oktober 2025").
- KPI tetap periode berjalan (jurnal approved saja).
- LIVE indicator: dot hijau/abu + timestamp update tiap poll.
- Antrian approval card selalu dirender untuk admin (hidden bila kosong) agar polling bisa unhide.
- Fix XSS: helper `esc()` di dashboard.js untuk semua render innerHTML (description, creator, journal_no, url).
- `window.__dashboardPoll` diekspos untuk test manual.

**File:** DashboardController.php (index/data/buildDashboardData/topExpensesFor), routes/web.php, resources/js/dashboard.js (baru), vite.config.js, dashboard.blade.php, layouts/app.blade.php (@stack scripts).

**Verifikasi:** npm run build OK; browser: 3 canvas painted, doughnut 145 approved, top expenses Okt 2025, polling live-update (KPI pending 0->1->0 saat test jurnal draft dibuat/dihapus), XSS payload ter-escape; Pest 173/173 hijau (465 assertions).


> Memory project: update dokumen ini setiap selesai task / akhir hari. Sumber task: [../tasks/todo.md](../tasks/todo.md).

## Status Ringkas

| Fase | Status | Tanggal |
|---|---|---|
| Brainstorming + analisis Excel (8 sheet) | âœ… Selesai | â€” |
| Ekstraksi Excel -> 7 JSON (tools/extract_excel.py) | âœ… Selesai | â€” |
| Laravel scaffold + 7 migration + 7 model | âœ… Selesai | â€” |
| 8 Seeder + validasi NERACA eksak (SQLite) | âœ… Selesai | â€” |
| PRD/SPEC/PLAN/TODO (fase persiapan ini) | âœ… Selesai | 27 Okt 2026 |
| **Rombak planning -> 2 minggu (10 hari kerja)** | âœ… Selesai | 27 Okt 2026 (malam) |
| Hari 1: Setup & Fondasi | â¬œ Belum | target 28 Okt |
| Hari 2: Auth, Role & Layout | â¬œ Belum | target 29 Okt |
| Hari 3: Master Data | â¬œ Belum | target 30 Okt |
| Hari 4: Jurnal Core | â¬œ Belum | target 31 Okt |
| Hari 5: Reversal, Template & PPN â€” **CP M1** | â¬œ Belum | target 2 Nov |
| Hari 6: Buku Besar & Dashboard | â¬œ Belum | target 3 Nov |
| Hari 7: Laporan Keuangan | â¬œ Belum | target 4 Nov |
| Hari 8: Export Excel & PDF â€” **CP M2** | â¬œ Belum | target 5 Nov |
| Hari 9: Tutup Buku, Penyusutan & Audit | â¬œ Belum | target 6 Nov |
| Hari 10: API, Hardening & UAT | â¬œ Belum | target 10 Nov |

## Keputusan Penting (log)

| Tanggal | Keputusan | Alasan |
|---|---|---|
| â€” | Scope keuangan saja; payment gateway ditunda | User |
| â€” | Data Excel -> seeder (bukan fitur import) | User |
| 27 Okt 2026 | Database production: **PostgreSQL 18** | User |
| 27 Okt 2026 | Frontend: **Blade + Breeze** | User |
| 27 Okt 2026 | Scope 1 minggu: **semua fitur** (minus payment gateway & tagihan) | User |
| 27 Okt 2026 | API v1 scope: **full** (termasuk approve/reject/reverse) | User |
| 27 Okt 2026 | Hosting: **cloud (VPS cloud)** | User |
| 27 Okt 2026 | Template awal: **5+ template lengkap** dari pola jurnal Excel | User |
| 27 Okt 2026 | Penyusutan: **historis penuh** â€” âš ï¸ gap data perolehan aset, lihat SPEC Â§9 | User |
| 27 Okt 2026 | Role: enum users + Gate native (bukan spatie/permission) | Hemat waktu, 3 role statis |
| 27 Okt 2026 | Audit log: spatie/laravel-activitylog | Cepat implement |
| 28 Okt 2026 | **Import Excel DIHAPUS dari scope** â€” input transaksi 100% via form aplikasi; seeder = satu-satunya jalur migrasi data historis; export laporan xlsx+PDF tetap | User: karyawan tidak membuka Excel lagi |
| 28 Okt 2026 | **Audit log mencatat SEMUA mutasi data oleh SEMUA role** (jurnal create/update/submit/approve/reject/reverse, CoA/vendor/rate/template CRUD, periode open/close/tutup buku, user CRUD, pengaturan) | User: setiap perubahan tercatat |
| 28 Okt 2026 | **Approval by role dipertegas**: operator hanya draft; approve/reject/reversal = admin+ | User: sistem approval eksplisit |
| 27 Okt 2026 | Saldo selalu hitung dari journal_lines (SUM) | Single source of truth |
| 27 Okt 2026 (malam) | **Durasi: 2 minggu (10 hari kerja) TANPA cut fitur**; akhir pekan = buffer | User |
| 27 Okt 2026 (malam) | ~~Import/export Excel + PDF semua laporan WAJIB~~ â€” **import dicabut 28 Okt**; export xlsx+PDF semua laporan tetap WAJIB | User |
| 27 Okt 2026 (malam) | **Penyusutan: data dari file Excel yang ada â€” "anggap aja file excel tersebut adalah seeder"** (opsi B agregat, SPEC Â§9 RESOLVED) | User |

## Angka Validasi Kunci (jangan berubah saat development)

| Item | Nilai | Sumber |
|---|---|---|
| Total Aktiva NERACA 2025-10 | 6.987.132.220,40 | Excel r40 |
| Total Hutang (r51) | âˆ’7.128.673.339,24 | Excel r51 |
| P&L net (âˆ’r55) | +140.882.129,75 | Excel r55 |
| Jurnal 2023 total D=K | 1.952.139.040,00 | journals_2023.json |
| Penyesuaian 2025 D=K | 2.544.208.065,82 | adjustments_2025.json |
| Jumlah jurnal / baris / akun | 145 / 1.289 / 154 | Seeder |
| Persamaan akuntansi Î£ kategori 2025-10 | 0,00 | Tinker |

## Catatan Teknis Penting

- **Laravel 13 attribute style**: `#[Fillable([...])]`, `casts()` method â€” ikuti User.php.
- **PostgreSQL**: service `postgresql-x64-18` running; `pdo_pgsql` aktif. Buat DB `fm_megadata` + user di Hari 1.
- **6 bug Excel** didokumentasikan di [MVP-BRAINSTORMING.md Â§13.4](MVP-BRAINSTORMING.md) â€” jangan "perbaiki" angka Excel di seeder; angka sudah dikoreksi di ekstraksi.
- **Plug account 3-31999** menyerap residu float (âˆ’0,51 / +0,09) â€” jangan dihapus.
- **System movements** (kolom C/D JURNAL PUSKO) tidak di-seed â€” informasional.
- **Periode 2025-10 = Oktober 2025** (label "Desember" di Excel salah â€” bug #6).
- **Password seeder wajib diganti** sebelum production.
- Windows PowerShell: tanpa `&&`/`||`; pakai `;` dan `if ($?) { }`.

## Log Harian

### 27 Okt 2026 â€” Persiapan
- PRD/SPEC ([../tasks/SPEC.md](../tasks/SPEC.md)), capability map, plan 7 hari, task list 23 task dibuat.
- PostgreSQL 18 terdeteksi running + pdo_pgsql aktif.
- [UI-PROMPT.md](UI-PROMPT.md) dibuat: prompt master generate UI (19 halaman, design system, contoh data realistis).
- Keputusan user: matangkan planning dulu sebelum Hari 1; password PostgreSQL dikosongkan (trust/default); user = postgres.
- Next: kickoff Hari 1 (T1-T5) setelah planning dianggap matang.

### 27 Okt 2026 (16:54) â€” Review dokumen (fase pematangan planning)
- **3 ketidaksesuaian diperbaiki**:
  1. plan.md jadwal disinkronkan dengan todo.md/PRD.md: buku besar -> Hari 3, laporan+export -> Hari 4, penyesuaian+tutup buku -> Hari 5, penyusutan+audit -> Hari 6 (tutup buku pindah dari Hari 6).
  2. SPEC Â§8 no.7 audit log ditandai diputuskan (spatie/activitylog).
  3. SPEC Â§1 success criteria #1 dipresisikan: angka validasi eksak seeder (Î£ kategori = 0,00), menghapus klaim "Pasiva 6.987.132.220,49" yang tidak terbukti.
- plan.md Hari 1 dianotasi kredensial PostgreSQL (postgres, password kosong).
- Open questions tersisa yang butuh jawaban user sebelum/di Hari 1: template awal (default 3), titik awal penyusutan (default saldo saat ini), hosting (tidak memblokir).

### 27 Okt 2026 (17:00) â€” Keputusan open questions final
- User menjawab 4 open questions terakhir: template = 5+ lengkap; penyusutan = **historis penuh**; API = **full (termasuk approve)**; hosting = **cloud VPS**.
- âš ï¸ Temuan: "historis penuh" tidak didukung data Excel (tidak ada daftar perolehan aset â€” hanya saldo akumulasi 1-10751â€¦1-10760 + rate 602.083/bln di coretan). SPEC Â§9 dibuka: opsi A (user sediakan data) vs B (rekonstruksi agregat back-calculation, default).
- plan.md Â§2 diupdate (template 5+, penyusutan historis + gap, API full, hosting cloud).
- **Semua open questions SPEC Â§8 kini terjawab.** Planning menunggu 1 keputusan: opsi A/B penyusutan (SPEC Â§9).

### 27 Okt 2026 (22:02) â€” PIVOT: rencana 2 minggu (10 hari kerja)
- User memutuskan: **durasi 2 minggu tanpa cut fitur** (28 Okt - 10 Nov 2026; akhir pekan 31 Okt-1 Nov & 7-8 Nov = buffer), **import/export Excel + PDF semua laporan wajib**, **penyusutan dari data Excel yang ada** ("anggap aja file excel tersebut adalah seeder" -> opsi B agregat, SPEC Â§9 RESOLVED).
- [plan.md](../tasks/plan.md) dirombak penuh: judul, mermaid 10 hari (CP M1 Hari 5, CP M2 Hari 8, Final Hari 10), Â§2 keputusan (import Excel baru, penyusutan dari Excel, export semua laporan), Â§3 jadwal 10 hari, Â§4 "Prioritas jika molor" menggantikan cut lines (geser/sederhanakan, bukan buang), Â§5 risiko diperbarui.
- [todo.md](../tasks/todo.md) dirombak: 24 task (T1-T23 + T16b import Excel) dalam struktur 10 hari; T19 = aset di-seed dari Excel (agregat per kategori, saldo akumulasi Ã· rate).
- [SPEC.md](../tasks/SPEC.md) diupdate: judul 2 minggu, success criteria #5 (export semua laporan xlsx+PDF) & #6 (import Excel) baru, #11 durasi 10 hari; Â§2a asumsi #3 & #6 direvisi (import Excel dibangun; template & penyusutan penuh); Â§9 ditandai RESOLVED.
- Status: semua dokumen planning sinkron dengan keputusan 2 minggu. SPEC.md di-approve user 27 Okt (malam): "setuju, implementasi menunggu aba-aba dariku". **Kickoff Hari 1 menunggu go signal user.**

### 27 Okt 2026 (23:30) ï¿½ REBRAND: MEGADATA ISP Finance Management
- User memutuskan: aplikasi **rebrand jadi "MEGADATA ISP Finance Management"** ï¿½ sudah lepas dari PT Puskomedia Indonesia.
- **Aturan rebrand**: identitas aplikasi BERUBAH (nama app, judul dokumen, wordmark logo PUSKOMEDIA->MEGADATA, email/nama/password user seeder @megadata.local, slug file HTML); data historis/fakta sumber TETAP (nama file Excel, sheet "JURNAL PUSKO", 21 deskripsi transaksi journals_2023.json, komentar seeder, extract_excel.py).
- Palet cyan-biru (#2080C0 -> #48B8E8) TETAP dipakai untuk brand Megadata (tidak ada logo baru diberikan; wordmark SVG berubah teks saja).
- Diubah: [UI-ONE-PROMPT.md](UI-ONE-PROMPT.md) (nama app, wordmark, judul login, @megadata.local, slug megadata-finance-ui.html, + perbaikan akun contoh fiktif 1-10100 dll -> akun real seeder 1-10001/1-10004/4-40101/5-50202.6/2-20103/3-30001), [UsersSeeder.php](../fm-megadata/database/seeders/UsersSeeder.php) (email/nama/password Megadata#2025!...), [PRD.md](PRD.md) v2.1 (judul + owner Megadata), [SPEC.md](../tasks/SPEC.md) (judul, objective, pg_dump -U megadata), [CAPABILITY-MAP.md](../tasks/CAPABILITY-MAP.md) (judul), [MVP-BRAINSTORMING.md](MVP-BRAINSTORMING.md) (baris perusahaan -> Megadata + anotasi historis), [UI-PROMPT.md](UI-PROMPT.md) (judul + anotasi SUPERSEDED + akun contoh real), .env & .env.example (APP_NAME).
- Kredensial seeder baru: superadmin@megadata.local / Megadata#2025!SuperAdmin, admin@megadata.local / Megadata#2025!Admin, operator@megadata.local / Megadata#2025!Operator.
- Open: nama badan usaha resmi Megadata (PRD pakai "Megadata" generik dulu) & logo baru jika ada.

### 28 Okt 2026 â€” SCOPE CHANGE: import Excel dihapus, input via form
- User mengklarifikasi: tujuan aplikasi = **mengubah cara kerja karyawan dari input via Excel menjadi via form aplikasi** â€” bukan import file Excel. Karyawan tidak lagi membuka file Excel. Setiap perubahan data oleh semua role tercatat di activity log; sistem approval by role.
- **Import Excel DIHAPUS dari seluruh planning**: SPEC.md (objective, user story operator, SC#6 lama dihapus -> renumber 10 SC, asumsi #3 seeder = satu-satunya jalur migrasi), PRD.md (ringkasan, F16 dihapus, jadwal Hari 8, prioritas molor, risiko), plan.md (scope, mermaid, keputusan teknis, Hari 8 = export-only + waktu sisa untuk perkuat export & polish form, prioritas, risiko), todo.md (T16b dihapus -> 23 task; T20 audit log diperluas), CAPABILITY-MAP.md (module excel-import dihapus, build order), UI-ONE-PROMPT.md (H17 Import Excel dihapus -> 19 halaman, H17-H19 renumber, role matrix operator, menu Transaksi 2 item, tabel perbandingan), MVP-BRAINSTORMING.md (anotasi baris 271/365/34/111/202/672: import historis via seeder, fitur import dihapus).
- **Audit log diperluas**: SEMUA mutasi data oleh SEMUA role wajib tercatat (jurnal create/update/submit/approve/reject/reverse, CoA/vendor/rate/template CRUD, periode open/close/tutup buku, user CRUD, pengaturan) â€” SPEC SC#8, PRD F15, todo T20.
- **Approval by role dipertegas** di SPEC user story: operator hanya draft; approve/reject/reversal = admin+.
- Export laporan xlsx+PDF TETAP (output, bukan input).
- Status: semua dokumen sinkron. Kickoff Hari 1 tetap menunggu go signal user.

### 27 Okt 2026 (23:41) â€” DOKUMEN BARU: WORKFLOW-ROLES.md (validasi logika bisnis)
- User minta dokumen flow kerja & jobdesk per role untuk memastikan logika bisnis sudah sesuai.
- Dibuat [WORKFLOW-ROLES.md](WORKFLOW-ROLES.md): ringkasan 3 role + prinsip segregation of duties, matriks permission 21 baris (sumber PRD Â§3), jobdesk & rutinitas harian/bulanan per role, state machine jurnal (draft->approved/rejected/reversed) & periode (open->adjustment->closed->archived) dalam mermaid, flow tutup buku end-to-end, cakupan audit log SC#8, contoh skenario pembayaran upstream + PPN.
- **Ditemukan 2 KONFLIK antar-dokumen** (belum pernah terlihat sebelumnya):
  1. Tutup buku / open-close periode: SPEC user story admin = "tutup buku bulanan" (admin eksekusi), PRD Â§3 matriks = super admin eksekusi, admin "usul saja".
  2. Rate pajak: PRD baris "Vendor & rate pajak CRUD" = admin boleh, PRD baris "Rate pajak setting" = admin tidak boleh.
- **7 poin validasi user** di Â§9 dokumen: 2 konflik + 5 keputusan desain belum ditetapkan (rejected->draft revisi atau buat baru; edit draft hanya pembuat?; self-approval admin dilarang?; draft menggantung saat tutup buku; siapa input jurnal adjustment).
- Status: menunggu jawaban Â§9 WORKFLOW-ROLES.md -> sinkronkan SPEC/PRD -> go signal kickoff.

### 27 Okt 2026 (malam) - VALIDASI WORKFLOW: 7 keputusan final

User mengonfirmasi 7 poin validasi WORKFLOW-ROLES.md SS9 (2 putaran ask_user). Keputusan:

| # | Poin | Keputusan |
|---|---|---|
| 9.1 | Tutup buku | Super admin eksekusi (admin usul saja) |
| 9.2 | Rate pajak | Admin boleh CRUD/setting |
| 9.3 | Jurnal rejected | Bisa direvisi -> draft lagi, jejak di audit log |
| 9.4 | Edit draft | Semua operator boleh |
| 9.5 | Self-approval | Boleh semua role (tim 3 orang), hierarki tetap |
| 9.6 | Draft saat tutup buku | Wizard blokir - harus diproses dulu |
| 9.7 | Jurnal adjustment | Operator input, admin approve |

Disinkronkan ke: SPEC.md (6 edit: user stories, SC#2, SC#6, asumsi #8), PRD.md (matriks SS3 + baris jurnal penyesuaian + F5/F7/F11/F12), plan.md (workflow draft + tutup buku), todo.md (T10/T17/T18), WORKFLOW-ROLES.md (SS9 jadi KEPUTUSAN FINAL, matriks baris 12/14/15, SS3 rutinitas, SS4 state machine + self-approval, SS6 mermaid, SS7 audit log, SS8 skenario).

Status: semua dokumen planning konsisten. Menunggu go signal user untuk kickoff Hari 1 (T1-T2).
## 28 Okt 2026 - VERIFIKASI UI REFERENCE SELESAI

File: ui-reference/megadata_isp_finance_management_ui.html (4.382 baris, 254 KB)

Hasil verifikasi (browser test + static check):
- 19 halaman lengkap (login + 18 section) sesuai UI-ONE-PROMPT.md
- Stack sesuai: Tailwind CDN + config brand-600 #2080C0, Chart.js 4.4.1, Lucide, IBM Plex Sans/Mono
- 7 keputusan workflow final SEMUA terimplementasi:
  1. Tutup buku: tombol eksekusi hanya super admin, admin hanya "Usulkan Tutup Buku"
  2. Rate pajak: edit data-role-allow="superadmin,admin"
  3. Jurnal rejected: tombol "Revisi & Ajukan Ulang" tersedia
  4. Edit draft: semua role bisa
  5. Self-approval: role switcher konsisten
  6. Wizard tutup buku: blokir saat ada draft/rejected (kotak merah + tombol disabled)
  7. Jurnal adjustment: operator input, admin approve
- Role switcher applyRolePermissions() + data-role-allow bekerja (operator: menu periode & users tersembunyi, tombol approve/reject hidden)
- Data real Excel terpakai: Rp 6.987.132.220,40 / Rp 140.882.129,75 / J-2025-0002-ADJ
- Form jurnal: kalkulator PPN 11%, badge Seimbang/Selisih, template, multi-baris

Perbaikan yang dilakukan:
- Ikon invalid calendar-lock (4x) diganti lock (Lucide valid)
- Mojibake akibat edit PowerShell (em-dash/bullet/en-dash double-encoded) diperbaiki via Python
- File kini bersih: U+2014 x56, U+2022 x24, U+2013 x8, 0 warning Lucide

Status: UI reference SIAP dipakai sebagai acuan slicing Blade components (Hari 2).
Menunggu go signal kickoff Hari 1 (T1-T2).

## 28 Okt 2026 - COVERAGE AUDIT 8 TAB EXCEL + KEPUTUSAN KOMPARATIF YoY

Audit coverage CRUD per tab Excel selesai. Kesimpulan: SEMUA data input ter-cover
(CoA, Jurnal, Jurnal Penyesuaian); 5 tab lain murni report otomatis.

Gap ditemukan & keputusan user:
1. NERACA kolom SELISIH 2024 / PERUBAHAN 2025 (manual, hanya 4 baris terisi)
   -> KEPUTUSAN: TAMBAH fitur komparatif YoY otomatis (saldo tutup buku tahun
   sebelumnya dari DB, bukan input manual). Kolom: Tahun Lalu, Selisih, % Perubahan.
   Jika tahun lalu belum closed -> kolom kosong + hint.
2. Tanggal jurnal kosong di Excel (1.192/1.194 baris) -> KEPUTUSAN: pakai tanggal
   buku yang tersedia (ternyata tertanam di teks Keterangan, 761 baris; seeder
   sudah mengekstrak; 24 jurnal tanpa tanggal -> interpolasi periode).

Update dokumen: PRD.md F10, SPEC.md criteria 4a, plan.md Hari 7, todo.md T15,
UI-ONE-PROMPT.md H10, UI reference HTML (toggle Komparatif YoY + 48 kolom
komparatif + hint banner + fungsi toggleYoY JS). Verifikasi browser: toggle
bekerja, 48 kolom tampil, hint muncul, 109 ikon SVG render, 0 mojibake.

Status: semua persiapan selesai. Menunggu go signal kickoff Hari 1 (T1-T2).

## 2026-10-28 ? Implementasi T15-T20 (Laporan, Export, Kertas Kerja, Tutup Buku, Audit Log)

Test suite: 111/111 hijau (287 assertions). Production DB dimigrate lengkap
(termasuk tabel activity_log spatie). Data keuangan tetap KOSONG sesuai
requirement user (input manual via form).

T15 Laporan LR + Neraca:
- Fix sidebar: Route::has('ledger.trial-balance') (bukan ledger.index).
- ReportTest 5 test: angka tampil, exclude draft, neraca balance, laba
  ditahan, auth guard.

T16 Export Excel + PDF:
- JournalExport (FromQuery), TrialBalanceExport (FromCollection),
  ExportController (5 method), PDF views (dompdf, DejaVu Sans, id-ID).
- Routes: exports.journals / trial-balance / income-statement /
  balance-sheet / worksheet. Tombol export di 4 halaman.
- 3 bug maatwebsite/excel v4: return type query() wajib penuh;
  map(mixed $row) bukan typed model; Excel::download() return
  BinaryFileResponse.
- ExportTest 5 test. Verifikasi HTTP: semua endpoint 200 dengan
  content-type benar (xlsx + pdf).

T17 Kertas Kerja (worksheet):
- WorksheetController 10 kolom: NS D/K, Adjustment D/K, Saldo
  Disesuaikan D/K, LR D/K, Neraca D/K + baris laba bersih.
- Adjustment hanya jurnal type=adjustment approved pada bulan tsb.
- WorksheetExport reuse controller via app()->make.
- Bug: helper createJournal() name collision antar test file Pest ->
  rename createWorksheetJournal.

T18 Tutup Buku:
- ClosingService::closePeriod(): validasi (periode open/adjustment, tidak
  ada draft/rejected, belum ada jurnal penutup approved), hitung saldo
  nominal, jurnal penutup otomatis (pendapatan didebit, beban dikredit,
  laba/rugi ke ekuitas laba ditahan), auto-approve, set periode closed.
- PeriodController::closeBook() super admin only (403 admin).
- Tombol Tutup Buku (confirm dialog) + fallback Tutup tanpa jurnal.
- ClosingTest 5 test (admin 403, close twice ditolak, akun nominal nol).

T20 Audit Log UI:
- Publish 3 migration spatie activitylog, migrate production DB.
- AuditLogController (index filter search/log_name/causer + pagination,
  show detail properties), views audit-logs/index + show, routes
  audit-logs.index/show, sidebar menu Log Aktivitas (@can admin).
- Instrumentasi activity(): JournalController 6 titik (store, approve,
  reject, reverse, destroy, revise), VendorController + TaxRateController
  3 titik masing-masing, PeriodController 6 titik.
- Bug test "creating journal logs activity": activity() call di method
  store JournalController TIDAK pernah ditambahkan (hilang saat edit) ->
  ditambahkan -> 6/6 hijau.
- Verifikasi browser: /audit-logs tampil (kosong, benar), /reports/worksheet
  tampil dengan filter tahun/bulan + export.

Status task: t1-t18, t20 done. Pending: t19 (penyusutan aset ? ASK FIRST),
t21 (API v1 Sanctum), t22 (hardening), t23 (UAT + deploy prep).

T19 Aset & Penyusutan (28 Okt):
- Migration assets (code unique, 3 FK akun: aset/akumulasi/beban, cost,
  tanggal, umur bulan, residu, monthly_depreciation nullable, is_active)
  + migration ALTER pgsql tambah enum type 'depreciation' (DROP CONSTRAINT
  IF EXISTS journals_type_check dulu).
- Asset model: straightLineMonthly(), accumulatedDepreciation(?until)
  (query journal_lines join journals type=depreciation approved,
  description like %[KODE]%), bookValue().
- DepreciationService: createMonthlyJournal (guard aktif, periode
  open/adjustment, monthly>0, remaining>0, anti-duplikat via description
  like %[code]% di periode; amount = min(monthly, remaining); jurnal
  draft tanggal akhir bulan) + createMonthlyJournals batch (per aset).
- AssetController CRUD + generateDepreciation (POST year/month) +
  activity logging 4 titik. Views assets/index + create (form shared).
- Journal type 'depreciation' ditambahkan: migration asli (sqlite fresh),
  JournalController validation 2 tempat, typeLabels 3 views,
  WorksheetController adjustment columns whereIn ['adjustment',
  'depreciation'].
- Sidebar: @can('viewAny') tidak punya Policy (selalu false) -> ganti
  auth()->user()->isAdmin(); menu audit-logs + isAdmin().
- DepreciationTest 8/8 hijau. Full suite 119/119.
- Production DB migrated (assets + depreciation type). Browser verify
  /assets + /assets/create tampil benar.

T21 API v1 Sanctum (28 Okt):
- Migration personal_access_tokens (copy vendor sanctum), User model +
  HasApiTokens.
- AuthController: POST /api/v1/auth/token (email+password+device_name ->
  plainTextToken, cek is_active, activity log 'api'), GET /auth/me,
  DELETE /auth/token (revoke current).
- JournalApiController: GET /journals (filter+paginasi), GET /journals/
  {id}, GET /journals/meta (akun aktif + periode open + tipe), POST
  /journals (draft, validasi sama web), POST approve/reject/reverse
  (role check isAdmin() -> 403 operator; activity log via 'api').
- ReportApiController: GET /reports/summary (KPI periode berjalan),
  /reports/income-statement (YTD), /reports/balance-sheet.
- routes/api.php terdaftar di bootstrap/app.php (api:). Login token
  throttle:10,5.
- ApiTest 17 test hijau (token issue/reject inactive, 401 tanpa token,
  me, revoke, list, create draft, activity log API, operator 403 approve,
  admin approve/reject/reverse, meta, summary, LR+neraca, unbalanced 422).
- Full suite 136/136 (379 assertions). Production DB migrated.
- Verifikasi live curl: login token, me, journals, meta, summary, revoke
  -> 401 setelah revoke.

T22 Hardening (28 Okt):
- config/cors.php: paths api/* + sanctum/csrf-cookie, allowed_origins
  dari env CORS_ALLOWED_ORIGINS (default kosong = tertutup), supports
  credentials. .env + .env.example ditambah var.
- SecurityHeaders middleware (nosniff, X-Frame-Options DENY, Referrer
  strict, Permissions-Policy, HSTS saat HTTPS) -> append global di
  bootstrap/app.php.
- throttleApi('60,1') global untuk API.
- Login web rate limit sudah ada (Breeze LoginRequest 5 attempt +
  lockout).
- Verifikasi live: headers muncul di web+api, CORS preflight origin
  asing ditolak (tidak ada Access-Control-Allow-Origin), login API
  429 setelah beberapa attempt gagal.
- Full suite tetap 136/136.

T23 UAT + Deploy Prep (28 Okt):
- docs/DEPLOYMENT.md: requirements, setup, user default (WAJIB ganti
  password), urutan input data awal (CoA -> periode -> saldo awal ->
  vendor -> aset -> jurnal), backup/restore pg_dump + cron, reset
  migrate:fresh, tabel endpoint API mobile, keamanan, troubleshooting.
- docs/UAT-CHECKLIST.md: 9 kategori (auth, master data, jurnal operator,
  approval admin, laporan, tutup buku, audit log, API smoke, keamanan
  operasional) + sign-off 3 role.

Status task: SEMUA 23 task done (t1-t23). Full suite 136/136 hijau.
Production DB: schema lengkap, data keuangan KOSONG (user input manual).

## Bulk Input Feature (28 Okt 2026, sesi tambahan)

Fitur bulk adding (paste dari Excel) di tiap form input master data + jurnal.

**Yang dibangun:**
- app/Support/BulkParser.php: parser shared (split baris/kolom TAB, skip
  header, normalisasi angka format ID: 15.000.000 / 1.500.000 / 1,5).
- 5 endpoint bulkStore: /accounts/bulk, /vendors/bulk, /tax-rates/bulk,
  /assets/bulk, /users/bulk (JSON, validasi per baris, all-or-nothing,
  activity log 'Bulk input N <modul>').
- resources/views/partials/bulk-panel.blade.php + public/js/bulk-form.js:
  panel toggle single/bulk, textarea paste, preview tabel client-side,
  submit AJAX, error per baris.
- Integrasi di 5 create view (accounts, vendors, tax-rates, assets, users).
- Jurnal: paste-lines di form.blade.php + journal-form.js (kode_akun TAB
  debit TAB kredit, resolve kode via window.accountByCode, angka format ID).
- tests/Feature/BulkTest.php: 21 test (valid rows, format ID, header skip,
  duplikat, invalid rows, empty data, role 403).

**Bug yang ditemukan & difix saat verifikasi:**
1. normalizeNumber: '15.000.000' (multi-dot) tidak dinormalisasi -> fix
   PHP BulkParser + bulk-form.js + journal-form.js (public & resources).
   Juga '500.000' (< 1000) kini dianggap ribuan (konvensi ID), '0.5'
   tetap desimal.
2. vendors.type CHECK constraint lama (4 nilai) vs controller 6 nilai ->
   edit enum di create migration + migration PG-only
   2026_10_28_080000_update_vendor_type_enum.php (drop constraint, ALTER
   TYPE VARCHAR(20), ADD CONSTRAINT 6 nilai). Production migrated.
3. ConvertEmptyStringsToNull middleware: input('data','') return null ->
   cast (string) di 5 bulkStore.
4. sqlite date format: assertion effective_from / acquisition_date pakai
   'YYYY-MM-DD 00:00:00'.
5. AccountController bulkStore: kode induk yang ada di batch yang sama
   kini di-resolve (parent dibuat dulu, child dapat parent_id) - penting
   saat paste CoA lengkap dari Excel.
6. routes/web.php /dashboard: closure tanpa data -> ganti ke
   DashboardController@index (bug Undefined variable periodLabel).

**Verifikasi:**
- Full suite 157/157 (432 assertions) hijau.
- Browser: login superadmin, /accounts/create bulk toggle + paste 2 akun
  (parent in-batch) -> created + redirect + flash; /journals/create
  paste-lines '1.500.000' & '500.000' -> baris terisi benar + total +
  warning balance; audit log 'Bulk input 2 akun' tercatat.
- Data test di production DB dibersihkan kembali (0 accounts).


## 2026-10-28 ? SoD Hardening + 2 Bug Laten Ditemukan & Fixed

### 4 Fix Segregation of Duties (Maker-Checker-Approver)
1. **Gate type jurnal**: operator hanya boleh `opening`/`transaction`; `adjustment`/`closing`/`depreciation` = admin+ (JournalController web + JournalApiController API, 403 JSON)
2. **Periode**: close/closeBook/reopen/archive = super admin only; reopen wajib alasan (max:1000) yang tercatat di audit log
3. **Audit log**: akses admin + super admin (operator 403)
4. **Form jurnal operator**: select tipe hanya menampilkan Saldo Awal + Transaksi

### Bug laten #1: Gate `admin` tidak pernah didefinisikan
- `@can('admin')` di periods/index.blade.php selalu false sejak awal ? tombol Mode Adjustment/Tutup Buku/Arsipkan tidak pernah tampil untuk siapa pun
- Fix: `Gate::define('admin')` + `Gate::define('super_admin')` di AppServiceProvider::boot()

### Bug laten #2: ClosingService 404 saat akun kosong
- `resolveRetainedEarningsAccount()` pakai `firstOrFail()` ? ModelNotFoundException ? HTTP 404 membingungkan
- Fix: fallback `first()` + ValidationException dengan pesan Indonesia yang jelas

### Gap #3: Tidak ada view yang menampilkan $errors
- Controller closeBook pakai `withErrors()` tapi periods/index.blade.php hanya render session('success')/session('error')
- Fix: blok `@if ($errors->any())` di periods/index.blade.php

### Test
- +11 test baru (gate type jurnal, close 403 admin, reopen reason, audit log akses, API 403)
- Full suite: **168 test / 449 assertions, semua lulus** (setelah semua fix)

### Browser verification (port 8010)
- Tutup Buku tanpa akun ekuitas ? pesan error jelas tampil di UI
- Operator: form jurnal hanya 2 tipe, /periods 403, /audit-logs 403, sidebar bersih
- Super admin: tombol periode muncul (Gate fix terverifikasi)

## 2026-10-28 â€” Integrasi Data Excel + Fix Double-Count Neraca (SELESAI)

### Integrasi Data Excel
- Data Excel ter-seed ke DB production sebagai historis: 154 akun, 145 jurnal, 4 periode.
- Buku 2023 (versi BUMDes): periode 2023-07/08/09 **archived**, 143 jurnal (J-2023-0001-OB + 142 transaction).
- Buku 2025 (versi PUSKO): periode 2025-10 **closed**, 2 jurnal (J-2025-0001-OB opening + J-2025-0002-ADJ adjustment 61 baris).
- Periode kerja aktif: 2026-10 (open, kosong) untuk input manual baru.

### Fix Double-Count Neraca (bug kritis)
- **Akar masalah**: dua buku Excel terputus (2023 archived + 2025 closed) dijumlahkan kumulatif oleh query `transaction_date < nextMonth` â†’ neraca app 12,4 M vs seharusnya 6,99 M.
- **Solusi**: `Journal::applyBookBoundary($query, $period)` â€” mengecualikan jurnal dari periode archived saat menghitung saldo berjalan. Buku archived tetap bisa dilihat eksplisit (request periode archived itu sendiri tidak di-boundary).
- Diterapkan di: ReportController (neraca + laba rugi), ReportApiController (API mobile), LedgerController (buku besar + neraca saldo), WorksheetController (kertas kerja), ClosingService (tutup buku), TrialBalanceExport.

### Fix pendukung lainnya
- **Retained earnings neraca**: diganti dari YTD raw sums â†’ NET nominal balances kumulatif dari awal buku (immune terhadap jurnal closing; otomatis benar pre/post closing).
- **LedgerController::trialBalance**: bug string date `'<', $until . ' + 1 month'` (crash PostgreSQL) â†’ Carbon addMonth; zero-pad month.
- **LedgerController::accountLedger**: opening balance zero-pad month (bug month < 10) + boundary.
- **WorksheetController**: TB kini EXCLUDE jurnal adjustment/depreciation periode berjalan (sebelumnya adj terhitung dobel di saldo disesuaikan; final = TB + adj).
- **ClosingService**: empty-lines path kini `return null` + status closed (sebelumnya throw dalam transaction â†’ rollback status); closing journal transaction_date = endOfMonth (sebelumnya tanggal 1); return type `?Journal`.
- **JournalService::nextJournalNumber**: regex fix â€” `substr(-4)` rusak oleh suffix `-ADJ` (J-2025-0002-ADJ â†’ seq 0 â†’ duplikat).
- **PeriodController::closeBook**: handle `?Journal` null (activity log + flash tanpa journal_no).
- **Account::balance()**: dihapus (0 call sites, raw sums tanpa boundary).

### Verifikasi (semua hijau)
- 173 test Pest hijau (465 assertions), termasuk 5 test baru BookBoundaryTest.
- Neraca 2025-10: **Aktiva = 6.987.132.220,40** (target Excel), **LR = -140.882.129,75** (rugi, match NERACA sheet), identitas A = P + E (selisih 0,00).
- Neraca 2023-09 (archived, eksplisit): Aktiva = 5.423.512.462,83, identitas hold.
- Neraca saldo 2025-10: D = 11.777.900.732,95 / K = 11.918.782.862,70 (selisih = LR, by design akun riil saja).
- Kertas kerja 2025-10: TB seimbang 29.479.578.206,96 (setelah migrasi penuh jurnal Excel termasuk ADJ 2025); ADJ seimbang 791.631.770,82; FINAL konsisten neraca saldo; net profit -140.882.129,75.
- UI browser (superadmin, port 8010): neraca, neraca saldo, kertas kerja semua tampil benar.

## 2026-10-28 â€” UI Redesign: Spreadsheet Style + Hamburger Sidebar

**Status: SELESAI** â€” Semua halaman di-redesign gaya spreadsheet (bukan AI slop), 173 test hijau, angka laporan terverifikasi tidak berubah.

### Perubahan
- `resources/css/app.css` â€” rewrite total: card flat (rounded-sm, border tegas #CBD5E1, tanpa shadow), `.table-fin` grid border penuh (border-separate), `.rownum` kolom nomor baris, `.sticky-col`, `.sheet-scroll` (max-h-70vh + sticky thead), `.sheet-toolbar`, `.sheet-statusbar`, `.total-row` (double border), `.subtotal-row`, badge kotak bordered, tombol/input rounded-sm, `[x-cloak]`.
- `layouts/app.blade.php` â€” hamburger button selalu visible (semua ukuran layar) toggle sidebar; Alpine state `sidebarOpen` di wrapper; backdrop mobile; topbar sticky h-12.
- `layouts/sidebar.blade.php` â€” selalu fixed, translate-x conditional, tanpa x-data sendiri.
- `layouts/guest.blade.php` â€” login page flat (bg #F1F5F9, logo kotak, tanpa gradient).
- Halaman dengan chrome spreadsheet (toolbar + rownum + statusbar): dashboard, journals/index, ledger/trial-balance, ledger/account, reports/worksheet (sticky-col), reports/balance-sheet, reports/income-statement, accounts/index (tree CoA + rownum), vendors/index, tax-rates/index, users/index, periods/index, assets/index, audit-logs/index, journal-templates/index.

### Verifikasi
- `npm run build` sukses (app.css 59 KB).
- Browser: hamburger toggle hide/unhide bekerja; worksheet 2025-10 TB 29.479.578.206,96 / ADJ 791.631.770,82 / net -140.882.129,75; neraca BALANCE (Aset 6.987.132.220,40); trial-balance D 11.777.900.732,95 / K 11.918.782.862,70.
- Pest: 173 passed, 465 assertions.

## 2026-10-28 â€” Modal Add-Form + Fix Bug Kritis

### Fitur: Modal Add-Form (seamless input tanpa navigasi)
- Semua action "+ Baru" di 7 halaman index (vendors, accounts, tax-rates, users, assets, journal-templates, journals) kini membuka modal popup form, bukan navigasi ke halaman create terpisah.
- Form submit via fetch (modal-form.js) dengan error inline 422 per field; sukses -> navigate ke redirect + flash.
- Bulk input tetap tersedia via toggle di modal (bulk-form.js).
- Halaman create/edit terpisah dipertahankan sebagai fallback no-JS.

### Bug fixes
1. **[KRITIS] lines naming di journal-form.js & template-form.js**: `lines[][field]` di-parse PHP sebagai item flat terpisah (setiap field jadi baris sendiri), sehingga form jurnal/template via browser TIDAK PERNAH bisa submit benar. Fix: index eksplisit `lines[IDX][field]` saat render + re-index name attribute saat delete baris (renumber). Test Pest tidak mendeteksi karena pakai array PHP langsung.
2. **[KRITIS] Variable leak $journal di journals/index.blade.php**: `@foreach ($journals as $journal)` meninggalkan $journal terisi (jurnal terakhir), sehingga modal create include journals.form dalam mode EDIT (action PUT ke jurnal terakhir). Fix: `@php unset($journal); @endphp` sebelum include.
3. **reversalOf relationship tidak ada**: JournalController::show + JournalApiController::show + journals/show.blade.php memanggil `reversalOf` padahal relationship di model bernama `reversedJournal`. Fix: rename semua pemanggilan.
4. **Flash bulkStore tidak muncul**: bulkStore return JSON tanpa flash. Fix: statement `redirect()->route(...)->with('success', ...)` sebelum return JSON (flash tersimpan saat objek redirect dibuat).
5. **Assets 500 ParseError**: duplikat `@if (auth()->user()->isAdmin())` di assets/index.blade.php. Fix: hapus duplikat.

### Verifikasi
- Pest 173/173 hijau (465 assertions).
- Browser end-to-end: vendor (single+bulk+flash), account, tax-rate, user, asset, journal-template, journal modal submit semua bekerja.
- Data test dibersihkan; regression: 145 jurnal approved, TB balance, 4 periode berjurnal.

## 2026-10-29 ? Pengujian Fungsional End-to-End (tanpa seeder)

Skenario: input data manual via UI modal form, verifikasi approval workflow + audit logs.

**Hasil (semua PASS):**
- Operator: buat jurnal draft J-2026-0001 (Kas 500rb D / Pendapatan 500rb K) & J-2026-0002 (Listrik 350rb D / Kas 350rb K)
- Admin: approve J-2026-0001, reject J-2026-0002 (alasan wajib), revise J-2026-0002 ke draft
- Admin: buat vendor "PLN UP3 Area Test" via modal
- Admin: buat aset AST-TEST-001 (Router Core, 12jt, 48 bln, penyusutan otomatis 250rb/bln)
- Admin: generate jurnal penyusutan ? J-2026-0003 draft ? approve
- Admin: buat akun 6-60599 "Beban Uji Fungsional" via modal
- Superadmin: /audit-logs menampilkan 10 aksi test lengkap (causer, modul, deskripsi, properties)
- TB 2026-10: jurnal test masuk perhitungan benar (delta 750rb konsisten)
- Regression: 173 test hijau (465 assertions)

**Catatan TB:** selisih TB -140,6jt adalah rugi bersih berjalan yang belum ditutup (akun nominal
di-exclude dari TB by design; laba/rugi baru dipindah ke ekuitas saat tutup buku). Pre-existing
sejak data Excel, bukan bug.

**Data test yang tersisa:** jurnal J-2026-0001/0002/0003, vendor PLN UP3 Area Test, aset
AST-TEST-001, akun 6-60599 ? periode 2026-10 terpisah dari data Excel (2023/2025).

## 2026-10-29 ? Fix laporan keuangan kosong + verifikasi out-frame

**Root cause laporan kosong:** default periode laporan memakai `now()` (Okt 2026, hanya jurnal test), sedangkan 145 jurnal Excel berada di periode 2025-10. Fix: `Period::defaultReportPeriod()` otomatis memilih periode data terakhir yang ber-jurnal-approved; diterapkan di ReportController, WorksheetController, LedgerController, ExportController, ReportApiController. Empty state ditambahkan di blade Laba Rugi & Neraca.

**Verifikasi out-frame (programatik, semua viewport 1708/1367/1280/960/488 CSS px):** tidak ada elemen unclipped di /assets, /assets/2/edit, /reports, /reports/worksheet, /reports/balance-sheet, /reports/income-statement, /ledger/trial-balance. Tabel worksheet 1815px sengaja scrollable (spreadsheet) dengan kolom akun sticky; kolom terakhir terlihat penuh saat scroll.

**Upgrade:** tabel aset `overflow-x-auto` -> `sheet-scroll` (sticky header + scrollbar styled, konsisten worksheet). Regression: 173 test hijau (465 assertions).

## 2026-10-29 ? Fix: hub Laporan Keuangan empty + verifikasi outframe

**Akar masalah "laporan keuangan empty":** halaman hub `/reports` hanya berisi 4 kartu navigasi tanpa angka apa pun (route closure tanpa data). User membukanya dan melihat halaman kosong.

**Fix:**
- `ReportController::index()` baru: snapshot keuangan (Pendapatan YTD, Laba/Rugi Bersih, Total Aset, Total Hutang, Total Ekuitas) via `incomeStatementData()` + `balanceTotals()` baru (aggregate query tunggal + retained earnings via `netNominalBalance`).
- Route `/reports` diubah dari closure ke `[ReportController::class, 'index']`.
- `reports/index.blade.php` di-rewrite: filter periode (year/month GET) + 5 KPI snapshot card + kartu navigasi lama dipertahankan (link Laba Rugi/Neraca kini membawa periode terpilih).
- Konsistensi: `balanceTotals()` memfilter `accounts.is_active = true` (sama dengan `balanceSheet()`).

**Verifikasi:**
- Render default 2025-10: Pendapatan 7.290.466.656, Laba bersih -141.187.130, Total Aset 6.987.132.220, Hutang 7.128.673.339, Ekuitas -141.541.119 (cocok data terverifikasi).
- Filter 2026-10 bekerja (angka berbeda sesuai data).
- 0 overflow di viewport 1366/768/375, light & dark mode.
- Pest: 173 tests / 465 assertions passed.

**Outframe aset:** seluruh test otomatis (7 viewport + modal create + halaman edit, light & dark) bersih ? kemungkinan cache browser; user disarankan hard refresh (Ctrl+Shift+R).

## 2026-10-29 â€” Kalkulator otomatis PPN & BHP USO (by system)

**Fitur:** Operator cukup memasukkan nilai nota â€” sistem menghitung sendiri DPP/PPN/BHP/USO dan meng-generate baris jurnal seimbang. Padanan formula Excel: `L59=F59/1.11` (pecah nota inklusif), `M21=L21*1.11` (gross-up eksklusif), `K59=I58*0.0175` + `K60=I58*0.005` (BHP+USO).

**Backend:**
- `app/Services/TaxCalculationService.php` (baru): `rateFor()` date-aware dari tabel tax_rates (normalisasi defensif rate>1 -> /100), `splitInclusive()`, `addExclusive()`, `bhpUso()`, `activeRates()`, `accountIdByCode()`, `calculate()` 3 mode.
- `JournalController::taxConfig()` (GET /journals/tax-config) + `calculate()` (POST /journals/calculate, validasi mode/amount/date/direction/akun exists). Route statis diletakkan sebelum `/journals/{journal}`.

**Pola jurnal yang digenerate:**
- PPN masukan (nota belanja): D [akun utama] DPP + D 1-10500 PPN Masukan + K [akun pembayaran] total.
- PPN keluaran (nota penjualan): D [akun pembayaran] total + K [akun utama] DPP + K 2-20500 PPN Keluaran.
- BHP USO: D 9-90000 total + K 2-20400 total (breakdown BHP vs USO di preview).

**UI:** panel `<details>` "Kalkulator Otomatis (Nota PPN / BHP USO)" di form jurnal (create & edit): pilih mode, arah, nilai nota, akun utama & akun pembayaran; preview live (debounce 250ms, client-side pakai rates dari tax-config); tombol "Tambahkan ke Jurnal" -> POST calculate -> addLine per baris + recalc. Mode bhp_uso menyembunyikan arah & akun pembayaran.

**Test:** TaxCalculationTest (11 unit) + TaxCalculationEndpointTest (6 feature) â€” 17/17 lulus. Full suite 190/190 (522 assertions).

**Verifikasi browser (Playwright, superadmin):**
- POST calculate ppn_inclusive 1.110.000 -> DPP 1.000.000 + PPN 110.000, 3 lines balanced.
- POST calculate ppn_exclusive 1.000.000 keluaran -> total 1.110.000, PPN Keluaran 2-20500.
- POST calculate bhp_uso 100.000.000 -> BHP 1.750.000 + USO 500.000 = 2.250.000, 2 lines (9-90000 D / 2-20400 K).
- UI: preview live tampil, klik Tambahkan -> 3 baris masuk tabel, total D = K = 1.110.000,00.
- Submit -> J-2026-0004 (id 152) draft tersimpan; audit log "Membuat jurnal draft | Journal #152"; hapus -> audit log "Menghapus jurnal draft J-2026-0004". Data test dibersihkan.


## 2026-10-29 ? Excel Coverage 100%: 7 fitur gap terakhir + 27 test baru

**7 fitur coverage Excel (semua selesai):**
1. **YoY Neraca** (NERACA kolom E-F): saldo per akun tahun lalu + kolom PERUBAHAN di balance sheet.
2. **Blok TTD laporan** (NERACA r59-64, LABA RUGI r123-128): tabel `signatories` (maker/approver), blok "Menyetujui / Dibuat oleh" di income statement & balance sheet, PDF ikut.
3. **Ref baris jurnal** (Jurnal kolom F): kolom `journal_lines.ref` (mis. 1-10002-1), input di form jurnal, tampil di detail.
4. **Kuantitas aset** (JURNAL PUSKO kolom H-J): `assets.quantity/unit/unit_price` (53 km backbone, 7 km homepass), bulk format baru 15 kolom + auto-detect format lama 12 kolom.
5. **Rekonsiliasi dana belum konfirmasi** (NERACA DISESUAIKAN kolom L-N, akun 2-20601): halaman `/reconciliations` ? tandai baris jurnal approved akun 2-20601, konfirmasi pilih akun pendapatan target -> jurnal adjustment draft (D pendapatan, K 2-20601) via JournalService.
6. **Penyesuaian versi BUMDes** (LABA RUGI kolom G, NERACA kolom N/O): tabel `bumdes_adjustments` (per akun, per periode opsional), toggle "Versi BUMDes" di Laba Rugi & Neraca.
7. **Catatan laporan per akun** (LABA RUGI kolom K): kolom `accounts.report_note`, tampil di Neraca & Laba Rugi.

**Bug fix selama test:**
- `validated()` + wildcard rules: rule `lines.*.ref` saja menyebabkan `account_id/debit/credit` HILANG dari validated() ? wajib rules untuk SEMUA field nested. (JournalController store L131-135, update L208-211)
- Blade inline `@if(...)text@endif` sebelum `</p>` -> ParseError. Fix: `@if(...){{ 'text' }}@endif` (PDF templates).
- `applyBookBoundary` null target: return early bocorkan buku archived ke kolom YoY. Fix: hanya skip bila target sendiri archived.
- **UTF-8 BOM di SignatoryController.php** -> "Namespace declaration statement has to be the very first statement" -> semua route 500 "Class does not exist". Fix: strip BOM + tambah import `use App\Http\Controllers\...` di routes/web.php.
- `reconciliations.target_account_id` NOT NULL padahal diisi saat confirm (bukan saat store) -> nullable.
- Asset quantity `decimal:2` render "2.00" -> rtrim trailing zeros di view.

**Test:** 27 test baru (ReconciliationTest 6, BumdesAdjustmentTest 6, SignatoryTest 4, JournalRefTest 3, AssetQuantityTest 4, AccountReportNoteTest 4). **Full suite: 217/217 PASSED, 594 assertions.**

**Verifikasi browser (superadmin):** nav lengkap (Rekonsiliasi Dana, Penyesuaian BUMDes, Pejabat TTD), semua halaman render tanpa error.

## 2026-10-30 ? SaaS Multi-Tenant selesai (100%)

**Bug fix:**
- Unique constraint domain kini per-tenant (composite `tenant_id + kolom`): periods, accounts, journals, tax_rates, assets, vendors ? migration `2026_10_30_000002_make_uniques_per_tenant.php`
- Middleware priority: `SetTenantContext` + `EnsureTenantActive` kini jalan SEBELUM `SubstituteBindings` di bootstrap/app.php ? route model binding ter-scope tenant (jurnal tenant lain = 404, bukan 500/kebocoran)
- TenantContext leak antar test: beforeEach/afterEach `TenantContext::forget()` di tests/Pest.php
- TenantOnboardingService: `trial_days` null-safe; template jurnal pakai kode akun yang benar-benar ada di CoA (1-10001 Kas, 2-20103, 2-20500, 4-40101, 1-10500, 6-60101, 6-60217)

**Verifikasi:**
- 14/14 test SaaS lulus (TenantIsolation 5, MasterAdmin 6, PlanLimit 4)
- Full suite 231/231 lulus (217 existing + 14 baru)
- Browser E2E: login master admin -> platform dashboard -> buat tenant "ISP Nusantara Net" via form (CoA 154 akun + PPN + 5 template + periode ter-seed) -> switch tenant (data ter-scope) -> kembali ke platform. Data test dibersihkan setelahnya.
- Backfill production bersih: semua data domain tenant_id=1, master admin tanpa tenant

## 2026-10-30: Profil self-edit, guard super admin terakhir, hirarki role

- **Self-edit profil**: route `PUT /profile` + `ProfileController::update` (pakai `ProfileUpdateRequest` yang sudah ada). View profil kini form editable nama/email; role/status tetap read-only. Semua role bisa update data diri sendiri.
- **Guard super admin terakhir**: `UserController::update/destroy` memblokir demote/nonaktifkan/hapus super admin aktif terakhir di tenant (hitung super admin aktif LAIN di tenant yang sama = 0).
- **Hirarki role**: `EnsureRole` kini level-based (master_admin 0 > super_admin 1 > admin 2 > operator 3). Route menetapkan level minimum; role di atasnya otomatis lolos. Master admin tetap bypass.
- **Guard manajemen user**: `User::canManage()` (siapa boleh edit/hapus siapa) + `User::canAssignRole()` (role apa yang boleh ditetapkan) â€” defense-in-depth di controller selain middleware.
- **Test**: `ProfileTest` +3 (self-edit, email duplikat, role/status tak bisa diubah via self-edit), `RoleHierarchyTest` +14 (guard super admin terakhir, matriks hirarki, master bypass). Full suite 248/248 hijau.

## 2026-10-30: Master admin masuk UsersSeeder

- `UsersSeeder` kini membuat 4 user: master_admin (`master@megadata.local`, tenant_id NULL) + 3 user tenant. Environment baru (fresh migrate + seed) langsung punya akun platform SaaS.
- Seeder dijalankan ke production DB (idempotent via updateOrCreate) â€” terverifikasi: id=4, role=master_admin, tenant NULL, password match.

---

## 30 Okt 2026 (malam) â€” DOKUMENTASI DIPERBAIKI + PUSH GITHUB

### Dokumentasi (4 file)
- **fm-megadata/README.md**: rewrite total dari boilerplate Laravel â†’ project-specific (fitur, role & hirarki, tech stack, instalasi, akun default 4 user, testing, struktur repo, pointer DEPLOYMENT.md).
- **docs/DEPLOYMENT.md**: fix `UserSeeder` â†’ `UsersSeeder` + `db:seed --force` (DatabaseSeeder: users + tax rates + templates); tabel user 4 akun termasuk master admin; section baru Â§0 struktur repo (docroot = fm-megadata/public) & Â§4 SaaS multi-tenant (onboarding, trial 14 hari, plan limit, suspend, switch); pgsql wajib di .env; troubleshooting + blank page (asset build) & tenant suspended.
- **docs/WORKFLOW-ROLES.md**: 3 â†’ 4 role (master_admin level 0); Â§1.1 hirarki level-based (route role:X = level minimum, master bypass, canManage/canAssignRole, guard super admin terakhir); matriks permission + kolom Master Admin + baris 22 platform SaaS; Â§3.0 jobdesk master admin; audit log + platform SaaS; Â§10 tambahan SaaS 30 Okt.
- **docs/UAT-CHECKLIST.md**: 3 â†’ 4 akun; section A + self-edit profil (nama/email, role read-only, email duplikat) + guard super admin terakhir; section H baru Platform SaaS (master admin: buat tenant, trial, plan, switch, suspend, isolasi); sign-off 4 role; go-live Aâ€“H.

### Git & GitHub
- Root `.gitignore` baru: exclude `*.xlsx`/`*.xls` (data keuangan nyata BUMDes â€” PRIVASI), `images.jfif` (logo sudah di public/images/), Thumbs.db/.DS_Store.
- `git init` di project root â†’ 378 file staged (fm-megadata/.gitignore otomatis exclude .env, vendor, node_modules, database.sqlite, .codex, .zed) â†’ commit `4320549` "Initial commit: MEGADATA ISP Finance Management (SaaS multi-tenant)".
- Remote `origin` = https://github.com/rasiharunart1/megadata_finance.git; branch rename master â†’ main; force-push (remote sebelumnya hanya stub README 18 byte).
- **Repo diubah ke PRIVATE** (keputusan user) karena commit berisi JSON seeder data historis BUMDes (journals_2023.json dst.) â€” diverifikasi 404 dari akses anonim.
- Verifikasi push via GitHub API: root repo berisi .gitignore, docs/, fm-megadata/, tasks/, ui-reference/ â€” sesuai lokal.

**Status: siap deploy.** Langkah berikutnya: siapkan server (VPS/shared hosting), ikuti docs/DEPLOYMENT.md Â§0â€“Â§3.