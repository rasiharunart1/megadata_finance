# Modul & Fitur

Legenda status: ✅ stabil · 🟡 perlu review (belum diaudit Fase 2) · 🔴 bermasalah · ⬜ belum ada.
Per 2026-11-24 **belum ada modul yang diberi ✅ penuh**, karena audit Fase 2 dan test Fase 3 belum berjalan. Modul yang audit lamanya (`docs/finance-audit/`) menyatakan Fixed diberi 🟡 sampai diverifikasi ulang.

## Modul yang ada
| Modul | Tujuan | File utama | Route | Status |
|---|---|---|---|---|
| Chart of Accounts | master akun, saldo awal, bulk import | `AccountController`, `Account`, `AccountSecurityService` | `/accounts*` | 🟡 |
| Jurnal | input, approval, edit, reversal, bulk | `JournalController`, `JournalService`, `Journal`, `JournalLine` | `/journals*` | 🟡 |
| Template jurnal | transaksi berulang | `JournalTemplateController`, `JournalTemplate*` | `/journal-templates*` | 🟡 |
| Pajak | tarif per tanggal, hitung DPP/PPN, BHP-USO | `TaxRateController`, `TaxCalculationService`, `TaxRate` | `/tax-rates*`, `POST /journals/calculate` | 🟡 |
| Buku Besar & Neraca Saldo | saldo berjalan per akun | `LedgerController`, `LedgerService` | `/ledger*` | 🟡 |
| Laba Rugi | laporan kinerja (format template, Bulanan/Tahunan) | `FinancialReportController`, `Reports\IncomeStatementReport` | `/reports/income-statement` | 🟡 |
| Neraca | posisi keuangan + BALANCE/CEK ULANG | `FinancialReportController`, `Reports\BalanceSheetReport` | `/reports/balance-sheet` | 🟡 |
| Arus Kas | per Kode Arus Kas + rekonsiliasi + proyeksi | `FinancialReportController`, `Reports\CashFlowReport` | `/reports/cash-flow` | 🟡 |
| Perubahan Modal | per akun ekuitas | `Reports\EquityChangeReport` | `/reports/equity-changes` | 🟡 |
| Buku Besar per akun | template, rentang bulan | `Reports\GeneralLedgerReport` | `/reports/general-ledger` | 🟡 |
| Invoice | tagihan → jurnal INV, PDF | `InvoiceController`, `InvoiceService` | `/invoices*` | 🟡 |
| Kode Arus Kas | master kode | `CashFlowCodeController` | `/cash-flow-codes` | 🟡 |
| Saldo Awal | tabel saldo awal + cek D=K | `OpeningBalanceController` | `/opening-balances` | 🟡 |
| Kertas Kerja (Worksheet) | | `WorksheetController` | `/reports/worksheet` | 🟡 |
| Export Excel/PDF | | `ExportController`, `app/Exports/` | `/exports/*` | 🟡 |
| Periode & Tutup Buku | status periode, jurnal penutup | `PeriodController`, `ClosingService`, `Period` | `/periods*` | 🟡 |
| Saldo awal | migrasi saldo awal | `OpeningBalanceService` | via akun/periode | 🟡 |
| Aset & Penyusutan | register, garis lurus, pelepasan | `AssetController`, `DepreciationService`, `AssetDisposalService` | `/assets*` | 🟡 |
| Audit log | jejak perubahan, arsip | `AuditLogController`, `ArchiveActivityLogs` | `/audit-logs*` | 🟡 |
| Penandatangan | blok tanda tangan laporan | `SignatoryController` | `/signatories*` | 🟡 |
| Pengguna & role | | `UserController`, `EnsureRole` | `/users*` | 🟡 |
| Pendaftaran mandiri & OTP email | daftar perusahaan via Gmail + OTP, persetujuan super admin, lupa password via kode email | `Auth\TenantRegistrationController`, `Auth\PasswordOtpController`, `TenantRegistrationService`, `EmailOtpService`, `EmailOtp`, `app/Mail/*` | `/register*`, `/forgot-password/email*`, `/registration/status`, `POST /platform/tenants/{tenant}/approve\|reject` | 🟡 |
| 2FA & akun | TOTP, recovery, reset password | `TwoFactorController`, `TwoFactorService` | `/two-factor*` | 🟡 |
| Dashboard | KPI vs bulan lalu, tren, komposisi, rasio kunci, insight | `DashboardController`, `DashboardAnalyticsService`, `resources/js/dashboard.js` | `/dashboard*` | 🟡 |
| API v1 | token, jurnal, laporan ringkas | `Api/*` | `/api/v1/*` | 🟡 |
| SaaS platform | tenant, plan, backup/reset, branding, log platform | `TenantController`, `PlanController`, `TenantBackupService`, `TenantResetService`, `PlanLimitService` | `/platform/*` | 🟡 |
| Data management | reset & backup tenant | `DataManagementController` | `/data-management*` | 🟡 |
| Row Level Security | isolasi DB | `RowLevelSecurity`, `Rls*` commands | artisan | 🟡 |

## Fitur finance yang belum ada
| Fitur | Status | Catatan |
|---|---|---|
| Invoice / Piutang (AR) & aging | ⬜ | tabel `vendors` pernah ada lalu dihapus |
| Bill / Hutang (AP) & aging | ⬜ | |
| Pembayaran & alokasi | ⬜ | |
| Rekonsiliasi bank | ⬜ | pernah ada, dihapus 2026-11-20 |
| Multi-currency & selisih kurs | ⬜ | |
| Budget & variance | ⬜ | |
| Inventory / HPP / stok | ⬜ | rencana opsional (modul Stok & HPP) |
| Payroll / PPh 21 / BPJS | ⬜ | |
| Transaksi berulang otomatis | ⬜ | ada template manual, belum terjadwal |
| Tahun fiskal terkonfigurasi | ⬜ | periode = bulan kalender |
| Maker-checker (pemisahan pembuat/penyetuju) | ⬜ | self-approval diterima pemilik (CTL-01) |
| Penyusutan fiskal (terpisah dari komersial) | ⬜ | garis lurus & saldo menurun ganda sudah ada |
| Multi-entity (organisasi → banyak perusahaan) | ⬜ | lihat ROADMAP |
| Sistem modul/plugin | ⬜ | lihat ROADMAP |

Prinsip produk: semua input lewat Jurnal (satu pintu); fokus pembukuan & arus kas. Menambah modul di atas harus mengikuti prinsip ini kecuali pemilik memutuskan lain (catat sebagai ADR).
