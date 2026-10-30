# Capability Map: FM Megadata — MEGADATA ISP Finance Management

> Target: aplikasi jadi dalam **2 minggu (10 hari kerja, 28 Okt – 10 Nov 2026)**, akhir pekan = buffer. Scope = **semua fitur tanpa cut** dari brainstorming §10, termasuk export Excel + PDF semua laporan, kecuali integrasi payment gateway & tagihan pelanggan (ditunda per keputusan user). **Input transaksi 100% via form aplikasi** — import file Excel tidak dibangun (keputusan user 28 Okt).
> Database: **PostgreSQL 18** (dev = production). Frontend: **Blade + Breeze**. Bahasa UI: Indonesia.

| Module id | Responsibility | Depends on |
|---|---|---|
| `auth` | Login/logout, 3 role (super_admin/admin/operator), middleware role, user management CRUD | — |
| `coa` | Chart of Accounts: tree 154 akun, CRUD, validasi prefix kode, nonaktifkan akun | `auth` |
| `periods` | Periode akuntansi: open/adjustment/closed/archived, tutup buku | `auth` |
| `journals` | Jurnal umum: input multi-baris, validasi balanced, auto-numbering, draft→approve/reject→reversal, template transaksi, PPN | `auth`, `coa`, `periods` |
| `ledger` | Buku besar per akun + saldo berjalan; neraca saldo | `journals` |
| `reports` | Laba rugi, neraca (+disesuaikan), kertas kerja; export Excel (.xlsx) + PDF semua laporan | `ledger` |
| `dashboard` | Ringkasan kas/bank, P&L bulan berjalan, grafik pendapatan vs biaya | `ledger`, `reports` |
| `masters` | Vendor + rate pajak CRUD | `auth`, `coa` |
| `depreciation` | Register aset (seed dari Excel, agregat per kategori), jadwal penyusutan bulanan, jurnal penyusutan | `journals`, `coa`, `periods` |
| `api` | API v1 (Sanctum token) untuk mobile nanti: auth, jurnal read+draft+approve/reject/reverse, laporan ringkas | `auth`, `journals`, `reports` |
| `hardening` | Audit log, rate limit, backup/restore DB, testing Pest | semua |

**Build order**: `auth` → `coa`, `periods`, `masters` → `journals` → `ledger` → `reports` → `dashboard` → `depreciation` → `api` → `hardening`

**Sudah selesai (tidak perlu dibangun)**: skema database + migration (7 file), model Eloquent (7), seeder data Excel (8 seeder, 145 jurnal, tervalidasi eksak vs NERACA Excel), user seed 3 role.
