# AUDIT PARITAS: FM MEGADATA (Laravel) vs EXCEL PUSKO ISP

**Tanggal audit:** 2026-02-14 (Fase 1–3 selesai, laporan final Fase 4)
**Sumber kebenaran:** `DESEMBER 2025 NERACA LABA RUGI PUSKO ISP.xlsx VERSI BUMDES.xlsx`
**Metode:** Read-only. DB audit terpisah (`fm_megadata_audit`) hasil restore backup produksi, dibandingkan angka-per-angka dengan sheet Excel. Tidak ada kode/data produksi yang diubah selama audit.
**Test baseline:** 306/306 PASSED (829 assertions, Pest, 89 detik).

---

## 1. RINGKASAN EKSEKUTIF

**VERDICT: GO DENGAT SYARAT** — aplikasi siap menggantikan Excel untuk pengolahan COA, jurnal, buku besar, neraca saldo, neraca, dan laba rugi, dengan syarat 4 temuan HIGH diselesaikan sebelum go-live produksi.

- **BLOCKER: 0** | **HIGH: 4** | **MEDIUM: 7** | **LOW: 7** | **BUG-EXCEL: 1**
- Paritas angka nyaris sempurna: NERACA 44/44 akun 0 beda; LRD 56/57 akun 0 beda (1 beda terbukti bug Excel, bukan bug app); neraca saldo, jurnal 2023, jurnal ADJ 2025, dan PPN eksak.
- **5 risiko terbesar:**
  1. **Celah audit log ±21%** — 14 rute mutasi + 6 aksi baca-sensitif tidak tercatat di activity log (lihat §4).
  2. **Dua definisi laba berbeda Rp305.000** antara Laporan Laba Rugi (GROSS −141.187.129,75) dan NERACA (NET −140.882.129,75) — berisiko pertanyaan auditor eksternal.
  3. **JURNAL PUSKO System (Okt 2023, D=1.810.924.599) tidak dimigrasi** — data historis eksternal hanya ada di Excel.
  4. **Rekonsiliasi bank (akun 1-100xx) tidak ada** — modul rekonsiliasi app hanya menangani suspense 2-20601, sedangkan Excel kolom K–P NERACA DISESUAIKAN berisi rekonsiliasi bank manual.
  5. **Timezone log UTC** — semua timestamp activity log tampil UTC, bukan Asia/Jakarta (WIB), menyulitkan korelasi kejadian.

---

## 2. PARITAS ANGKA (FASE 1)

### 2.1 Tabel paritas utama

| Item | Excel | App | Selisih | Status |
|---|---|---|---|---|
| NERACA — Total Aktiva | 6.987.132.220,40 | 6.987.132.220,40 | 0 | ✅ SAMA |
| NERACA — Total Hutang | 7.128.673.339,24 | 7.128.673.339,24 | 0 | ✅ SAMA |
| NERACA — Laba (baris neraca) | −140.882.129,75 | −140.882.129,75 | 0 | ✅ SAMA |
| NERACA — 44 akun detail | per akun | per akun | 0 (44/44) | ✅ SAMA |
| LRD — 57 akun dicek | per akun | per akun | 1 akun beda | ⚠️ 1 BEDA (BUG-EXCEL, lihat §6) |
| LRD — 5-50202 | 3.217.043.615 | 3.216.293.615 | 750.000 | ⚠️ BUG-EXCEL |
| LRD — Total laba (GROSS) | −141.187.129,75 | −141.187.129,75 | 0 | ✅ SAMA |
| Neraca Saldo — Total Debit | 11.777.900.732,95 | 11.777.900.732,95 | 0 | ✅ SAMA |
| Neraca Saldo — Total Kredit | 11.918.782.862,70 | 11.918.782.862,70 | 0 | ✅ SAMA |
| Jurnal 2023 — D=K | 1.952.139.040,00 | 1.952.139.040,00 | 0 | ✅ SAMA |
| Jurnal ADJ 2025 — D=K | 2.544.208.065,82 | 2.544.208.065,82 | 0 | ✅ SAMA |
| PPN Keluaran (2-20500) | 1.217.486.563,24 | 1.217.486.563,24 | 0 | ✅ SAMA |
| Worksheet — TB | 31.375.498.596,84 | 31.375.498.596,84 | 0 | ✅ SAMA |
| Worksheet — Totals | 29.479.578.206,96 | 29.479.578.206,96 | 0 | ✅ SAMA |
| JURNAL PUSKO System — D | 1.810.924.599 | (tidak ada) | 1.810.924.599 | ❌ TIDAK DIMIGRASI (H-03) |

Catatan: neraca saldo app hanya memuat akun riil (memiliki saldo/mutasi) — by design, bukan discrepancy. Total D ≠ K pada neraca saldo karena laba rugi belum ditutup ke ekuitas pada periode berjalan — konsisten dengan Excel.

### 2.2 Dua definisi laba (temuan H-02)

| Definisi | Nilai | Sumber |
|---|---|---|
| GROSS (Laporan Laba Rugi) | −141.187.129,75 | `ReportController::incomeStatementData` |
| NET (NERACA + ClosingService) | −140.882.129,75 | `ReportController::netNominalBalance` / `ClosingService::netProfit` |

Selisih Rp305.000. Keduanya cocok dengan Excel pada masing-masing laporan (Excel juga memuat dua angka berbeda di dua sheet), sehingga bukan bug paritas — tetapi app perlu satu definisi kanonik atau penjelasan eksplisit di UI agar tidak membingungkan pengguna.

---

## 3. MATRIKS FITUR (FASE 2)

| Kegiatan Excel | Ada di App | Bukti / Catatan |
|---|---|---|
| Input COA (chart of accounts) | ✅ | CRUD + bulk paste TSV + bulk CRUD select-all |
| Input jurnal umum + ADJ | ✅ | CRUD draft, workflow approve/reject/revise/reverse, bulk approve/reject/destroy |
| Template jurnal berulang | ⚠️ Parsial | CRUD + bulk ada; **tidak ada flow "apply template → jurnal"** (L-05) |
| Buku besar per akun | ✅ | ReportController ledger |
| Neraca saldo | ✅ | ReportController trialBalance |
| NERACA (aktiva/hutang/ekuitas) | ✅ | Web + PDF, signatory, YoY (prevAccounts) |
| LABA RUGI | ✅ | Web + PDF, signatory, YoY (prevNet) |
| NERACA DISESUAIKAN (kolom K–P) | ❌ | Rekonsiliasi app hanya suspense 2-20601, **bukan rekonsiliasi bank 1-100xx** (H-04) |
| JURNAL PUSKO System (sheet eksternal Okt 2023) | ❌ | Tidak dimigrasi (H-03) — keputusan user diperlukan |
| Tutup buku / jurnal penutup | ✅ | PeriodController close/closeBook + ClosingService + archive + reopen dengan alasan |
| Penyesuaian periode (adjustment) | ✅ | PeriodController adjust |
| PPN keluaran | ✅ | TaxRate + report PPN |
| Depresiasi aset | ✅ | AssetController + generateDepreciation |
| Aging piutang | ❌ | Tidak ada (L-01) |
| Lampiran/bukti jurnal | ❌ | Tidak ada (L-02) |
| Jurnal recurring otomatis | ❌ | Tidak ada (L-03) |
| Import file Excel | ❌ By design | Pengganti = bulk paste TSV untuk 6 entitas |
| Multi-currency | ❌ | Tidak ada (L-04) — semua IDR |
| 2FA | ❌ | Tidak ada (L-04) |

### Excel-dependency yang tersisa setelah go-live

1. Sheet JURNAL PUSKO System (data Okt 2023) — satu-satunya data yang tidak ada di app.
2. Rekonsiliasi bank manual kolom K–P NERACA DISESUAIKAN — proses manual di Excel belum tergantikan.
3. Arsip Excel sebagai snapshot historis (disarankan tetap disimpan read-only, bukan diolah).

---

## 4. CAKUPAN AUDIT LOG (FASE 3)

**Total rute mutasi:** 67 (web.php 54: 39 POST + 5 PUT + 10 DELETE; auth.php 7; api.php 6).
**Rute mutasi tercatat:** 53 → **cakupan 79%**. Ditambah 6 rute baca-sensitif tanpa log (export/backup), cakupan aksi berdampak audit: **73% (53/73)**.

### 4.1 Matriks per controller

| Controller | Rute mutasi | Ter-log | Celah |
|---|---|---|---|
| JournalController | 9 | 8 | update (edit draft) |
| JournalTemplateController | 6 | 3 | store, update, bulkUpdate |
| AccountController | 6 | 4 | bulkUpdate, destroy single |
| UserController | 6 | 3 | store, update, destroy single |
| TenantController | 8 | 7 | exit |
| PeriodController | 7 | 7 | — |
| AssetController | 6 | 6 | — |
| VendorController | 6 | 6 | — |
| TaxRateController | 6 | 6 | — |
| SignatoryController | 5 | 5 | — |
| PlanController | 3 | 3 | — |
| ReconciliationController | 3 | 3 | — |
| DataManagementController | 1 | 1 (reset via TenantResetService) | downloadBackup (GET sensitif) |
| ProfileController | 2 | 0 | update, updatePassword |
| AuthenticatedSessionController (web) | 2 | 0 | login, logout |
| ExportController (GET sensitif) | 5 | 0 | semua export |
| API JournalApiController | 4 | 4 | — |
| API AuthController | 2 | 2 | — |

### 4.2 Kualitas log

- **Bulk CREATE = 1 baris summary** (jumlah + nama), bulk UPDATE/DESTROY = per-item — tidak konsisten (M-04).
- Login rate limit 5 attempts + event `Lockout` ✅ ada (`LoginRequest` L69–80).
- Kolom `tenant_id` di `activity_log` ✅ ada (migration 2026_10_30).
- **Timezone UTC** ❌ — `config/app.php` belum `Asia/Jakarta` (M-01).
- Tidak ada test isolasi log antar tenant (L-07).

---

## 5. DAFTAR TEMUAN

| ID | Severity | Judul | Bukti | Dampak | Saran | Usaha | Test baru |
|---|---|---|---|---|---|---|---|
| H-01 | HIGH | 14 rute mutasi + 6 rute sensitif tanpa activity log | §4.1; `UserController.php` L37+, `JournalTemplateController.php` L37–108, `AccountController.php` L277–309, `ProfileController.php`, `AuthenticatedSessionController.php`, `ExportController.php` (5 method), `TenantController::exit` | Jejak audit tidak lengkap; aksi admin/operator bisa tak terlacak | Tambah `activity()` di semua titik celah | M | `AuditLogTest`: test per rute celah |
| H-02 | HIGH | Dua definisi laba (GROSS vs NET) selisih 305.000 | `ReportController::incomeStatementData` vs `netNominalBalance`; LRD −141.187.129,75 vs NERACA −140.882.129,75 | Laporan tidak konsisten antar halaman; auditor eksternal bisa mempertanyakan | Tetapkan definisi kanonik + tampilkan footnote rekonsiliasi di kedua laporan | S | Test assert kedua laporan menyebut definisi yang sama |
| H-03 | HIGH | JURNAL PUSKO System (Okt 2023, D=1.810.924.599) tidak dimigrasi | Sheet Excel; DB app tidak punya jurnal periode 2023-10 | Data historis hilang dari sistem; Excel tetap dibutuhkan | Migrasi sebagai jurnal periode tersendari (read-only) ATAU dokumentasikan keputusan tidak dimigrasi | M | Test seeder migrasi (jika dipilih migrasi) |
| H-04 | HIGH | Rekonsiliasi bank (1-100xx) tidak ada | `ReconciliationController` hanya suspense 2-20601; Excel kolom K–P NERACA DISESUAIKAN | Proses rekonsiliasi bank tetap manual di Excel | Tambah modul bank reconciliation (mutasi bank vs buku) | L | Feature test bank rec |
| M-01 | MEDIUM | Timezone log UTC | `config/app.php` `'timezone' => 'UTC'` | Timestamp log/created_at tampil UTC, membingungkan | Set `Asia/Jakarta` + audit migrasi data timestamp | S | Test format timestamp WIB |
| M-02 | MEDIUM | Admin bisa self-approve jurnal (maker-checker lemah) | `JournalController::approve` hanya melarang operator | Satu orang admin bisa buat+setujui sendiri | Kebijakan: wajib approver ≠ maker untuk admin (opsi config) | S | Test admin self-approve ditolak |
| M-03 | MEDIUM | Export & download backup tanpa log | `ExportController` 5 method, `DataManagementController::downloadBackup` | Tidak ketahuan siapa mengunduh data keuangan | Log setiap export dengan filter/parameter | S | Test export tercatat |
| M-04 | MEDIUM | Bulk create = 1 baris summary, bukan per-item | `UserController::bulkStore` L170, `AccountController::bulkStore` | Detail item yang dibuat tidak bisa diaudit per-item | Per-item untuk semua bulk (konsisten dengan bulkUpdate/Destroy) | S | Test bulk store menghasilkan N baris |
| M-05 | MEDIUM | SESSION_SECURE_COOKIE tidak ada di .env.example | `.env.example` | Sesi bisa dikirim via HTTP jika salah konfigurasi | Tambah `SESSION_SECURE_COOKIE=true` default | S | — |
| M-06 | MEDIUM | Tidak ada forceScheme HTTPS | `bootstrap/app.php` (trustProxies ada, forceScheme tidak) | URL form bisa ter-generate http di belakang proxy tertentu | `$middleware->trustProxies(at:'*')` + `UrlGenerator::forceScheme('https')` saat APP_ENV=production | S | — |
| M-07 | MEDIUM | Login/logout web tidak tercatat | `AuthenticatedSessionController` | Tidak ada jejak siapa masuk/keluar | Log login sukses/gagal + logout | S | Test login tercatat |
| L-01 | LOW | Aging piutang tidak ada | — | Analisis umur piutang manual | Tambah laporan aging | M | — |
| L-02 | LOW | Lampiran jurnal tidak ada | — | Bukti fisik tidak terarsip digital | Upload lampiran per jurnal | M | — |
| L-03 | LOW | Jurnal recurring tidak ada | — | Entri rutin manual tiap bulan | Scheduler recurring | M | — |
| L-04 | LOW | 2FA & multi-currency tidak ada | — | Risiko akun admin dibajak; hanya IDR | 2FA TOTP untuk admin+ | M | — |
| L-05 | LOW | Flow "apply template → jurnal" tidak ada | `JournalTemplateController` hanya CRUD | Template tidak bisa langsung dipakai | Tombol apply di index template | S | Test apply template |
| L-06 | LOW | docs/PROGRESS.md stale | Klaim worksheet totals 18.557.935.539,57 vs aktual 29.479.578.206,96 | Dokumentasi menyesatkan | Update angka validasi | S | — |
| L-07 | LOW | Tidak ada test isolasi log antar tenant | `TenantIsolationTest` | Regresi isolasi log tidak terdeteksi | Test: log tenant A tak terlihat tenant B | S | Test baru di TenantIsolationTest |

---

## 6. BUG-EXCEL (temuan terpisah — Excel yang salah, app benar)

| ID | Judul | Bukti | Dampak | Saran |
|---|---|---|---|---|
| BUG-EXCEL-01 | Akun 5-50202 LRD: Excel 3.217.043.615 vs app 3.216.293.615 (selisih 750.000) | Excel mengabaikan kontra-entry kredit 750.000 pada akun parent di jurnal J-2025-0002-ADJ; app membukukan sesuai double-entry | Laporan Excel understated/overstated 750.000 untuk akun ini | Koreksi formula Excel atau migrasi ke app sebagai sumber tunggal; jangan "menyesuaikan" app ke angka Excel yang salah |

---

## 7. RENCANA PERBAIKAN (usulan urutan, menunggu persetujuan)

| # | Perbaikan | Temuan | Estimasi |
|---|---|---|---|
| 1 | Tambah activity log di 14 rute mutasi + 6 rute sensitif + bulk per-item | H-01, M-03, M-04, M-07 | 1 hari |
| 2 | Timezone Asia/Jakarta + migrasi tampilan timestamp | M-01 | 0,5 hari |
| 3 | Kebijakan definisi laba kanonik + footnote rekonsiliasi GROSS/NET | H-02 | 0,5 hari |
| 4 | Hardening sesi: SESSION_SECURE_COOKIE, forceScheme HTTPS | M-05, M-06 | 0,25 hari |
| 5 | Self-approve guard untuk admin (opsi config) | M-02 | 0,25 hari |
| 6 | Keputusan + (opsional) migrasi JURNAL PUSKO System | H-03 | 1–2 hari (jika migrasi) |
| 7 | Flow apply template → jurnal | L-05 | 0,5 hari |
| 8 | Modul rekonsiliasi bank | H-04 | 3–5 hari |
| 9 | Update docs/PROGRESS.md | L-06 | 0,25 hari |
| 10 | (Backlog) aging, lampiran, recurring, 2FA | L-01–L-04 | per fitur |

Total jalur kritis (1–5): **±2,5 hari** — cukup untuk go-live dengan risiko terkendali. Item 6–8 bisa menyusul pasca go-live kecuali user memutuskan lain.

---

## 8. DAFTAR TEST PEST BARU (disarankan)

1. `AuditLogTest::user_crud_is_logged` — store/update/destroy user menghasilkan baris activity.
2. `AuditLogTest::journal_template_crud_is_logged` — store/update/bulkUpdate template tercatat.
3. `AuditLogTest::account_update_and_destroy_is_logged` — bulkUpdate + destroy single akun tercatat.
4. `AuditLogTest::journal_draft_update_is_logged` — edit draft jurnal tercatat.
5. `AuditLogTest::profile_update_is_logged` — update profil & password tercatat.
6. `AuditLogTest::web_login_logout_is_logged` — login sukses/gagal + logout tercatat.
7. `AuditLogTest::exports_are_logged` — 5 export + download backup tercatat dengan parameter.
8. `AuditLogTest::bulk_store_logs_per_item` — bulk create menghasilkan N baris.
9. `AuditLogTest::tenant_exit_is_logged` — exit tenant tercatat.
10. `TenantIsolationTest::activity_logs_are_tenant_scoped` — log tenant A tidak terlihat dari tenant B.
11. `ReportTest::profit_definitions_are_documented` — kedua laporan menampilkan definisi laba yang sama/footnote.
12. `SecurityTest::session_cookie_secure_by_default` — SESSION_SECURE_COOKIE=true di .env.example.

---

## STATUS

**Audit selesai. Tidak ada perubahan kode dilakukan. Menunggu persetujuan user sebelum eksekusi rencana perbaikan §7.**

Keputusan yang dibutuhkan dari user:
1. Setujui/tolak rencana perbaikan §7 (urutan & prioritas).
2. **JURNAL PUSKO System (H-03):** migrasi data Okt 2023 ke app, atau biarkan di Excel sebagai arsip?
3. **Definisi laba (H-02):** GROSS atau NET yang menjadi kanonik?
