# Database

> Dari migrasi di `database/migrations/` (per 2026-11-24). Skema final bisa dicek dengan `php artisan db:show` / Boost `database-schema`. DB produksi: PostgreSQL; dev/test: SQLite (CHECK constraint & RLS **tidak** berlaku di SQLite).

## Tipe data nominal
| Tabel.kolom | Tipe | Catatan |
|---|---|---|
| `journal_lines.debit`, `credit` | `DECIMAL(18,2)` | PG CHECK: `>=0` dan `debit=0 OR credit=0` |
| `journals.total_debit`, `total_credit` | `DECIMAL(18,2)` | denormalisasi dari baris |
| `accounts.opening_balance` | decimal | cast `decimal:2` |
| `assets.acquisition_cost`, `salvage_value`, `monthly_depreciation` | `DECIMAL(15,2)` | |
| `assets.quantity` / `unit_price` | `DECIMAL(12,2)` / `(15,2)` | |
| `tax_rates.rate` | `DECIMAL(9,6)` | fraksi (0.11) |
| `plans.price_monthly` | `DECIMAL(12,2)` | |

Tidak ada kolom `FLOAT/DOUBLE` untuk uang. ✅ (Risiko float ada di **kode PHP**, bukan di kolom; lihat audit.)

## Tabel utama
| Tabel | Isi | Kolom penting |
|---|---|---|
| `tenants` | perusahaan pelanggan | `name, slug, plan_id, is_active, trial_ends_at`, branding & profil |
| `plans` | paket langganan | `max_users, max_journals_per_month` (null = tanpa batas) |
| `users` | pengguna | `role` (`super_admin/admin/owner`), `tenant_id`, 2FA, flag password |
| `accounts` | Chart of Accounts | `code, name, category, normal_balance (D/K), is_contra, is_cash, cash_flow_activity, is_retained_earnings, is_current_earnings, tax_role (ppn_in/ppn_out/bhp_payable/bhp_expense, unik per tenant), opening_balance, is_active` |
| `periods` | bulan akuntansi | `year, month, status (open/adjustment/closed/archived)` |
| `journals` | header jurnal | `journal_no, period_id, transaction_date, type, voucher_type (JU/BKM/BKK/AJP/INV), counterparty, status, total_debit/credit, created_by, updated_by, approved_by, approved_at, reversed_journal_id, rejection_reason` |
| `journal_lines` | baris jurnal | `journal_id, account_id, cash_flow_code_id (wajib untuk akun kas), debit, credit, ref, description, line_order` |
| `journal_templates` + `_lines` | template transaksi berulang | |
| `invoices` + `invoice_items` | invoice & item (2026-11-28) | `invoice_no` (= nomor jurnal), `order_no`, `customer_name`, `receivable_account_id`, `total`, `status` (active/cancelled), `journal_id`; item: `quantity, unit_price, amount, account_id` |
| `voucher_sequences` | penghitung nomor voucher (2026-11-28) | `prefix, period_key (YYYY atau YYYY-MM), last_number`; unik per tenant |
| `cash_flow_codes` | master Kode Arus Kas (2026-11-28) | `code` (unik per tenant), `name`, `activity` (operasi/investasi/pendanaan/internal), `is_active`, `sort_order` |
| `tax_rates` | tarif pajak per tanggal berlaku | `name, rate, effective_from, is_active` |
| `assets` | aset tetap | akun aset/akumulasi/beban, `useful_life_months, method, depreciation_start_date`, kolom pelepasan |
| `signatories` | penandatangan laporan | |
| `activity_log` | audit log (spatie) | `tenant_id, log_name, event, properties, batch_uuid, is_platform` |
| `platform_settings`, `password_reset_requests`, `personal_access_tokens`, `cache`, `jobs` | pendukung | |

Tabel yang sudah **dihapus**: `vendors`, `reconciliations`/`bank_reconciliations`, `bumdes_adjustments` (fitur AR/AP & rekonsiliasi bank tidak ada).

## Kategori akun & saldo normal
| Kategori | Awalan kode | Normal | Kelompok |
|---|---|---|---|
| aset_lancar, aset_tidak_lancar | 1 | D | Neraca |
| hutang | 2 | K | Neraca |
| ekuitas | 3 | K | Neraca |
| pendapatan | 4 | K | Laba Rugi |
| biaya_produksi (HPP) | 5 | D | Laba Rugi |
| biaya_operasional | 6 | D | Laba Rugi |
| pendapatan_lain | 7 | K | Laba Rugi |
| beban_lain | 8 | D | Laba Rugi |

`is_contra = true` membalik saldo normal akun (mis. akumulasi penyusutan: bagian aset tapi normalnya Kredit).

## ERD
```mermaid
erDiagram
    TENANTS ||--o{ USERS : has
    TENANTS ||--o{ ACCOUNTS : has
    TENANTS ||--o{ PERIODS : has
    TENANTS ||--o{ JOURNALS : has
    PLANS ||--o{ TENANTS : subscribed
    PERIODS ||--o{ JOURNALS : contains
    JOURNALS ||--|{ JOURNAL_LINES : has
    ACCOUNTS ||--o{ JOURNAL_LINES : posted_to
    ACCOUNTS ||--o{ ACCOUNTS : parent
    JOURNALS ||--o| JOURNALS : reverses
    USERS ||--o{ JOURNALS : created_approved
    ACCOUNTS ||--o{ ASSETS : asset_accum_expense
    TENANTS ||--o{ TAX_RATES : has
    TENANTS ||--o{ JOURNAL_TEMPLATES : has
    JOURNAL_TEMPLATES ||--|{ JOURNAL_TEMPLATE_LINES : has
```

## Integritas yang ditegakkan DB
- FK `journal_lines.journal_id` cascade delete; `account_id` restrict.
- `journals.period_id` restrict.
- Unik per tenant (kode akun, no jurnal, periode, tarif, kode aset).
- Index: `journal_lines(account_id, journal_id)`, `journal_lines(journal_id)`, `journals(period_id, status)`, `journals(transaction_date)`, `tenant_id`.
- PG saja: CHECK nominal baris (migrasi `2026_11_24_000001`), RLS.

## ⏳ Belum ada / perlu keputusan
- Tidak ada constraint DB yang menjamin `total_debit = total_credit` atau total header = jumlah baris (hanya validasi aplikasi + gate tutup buku).
- Tidak ada soft delete di tabel keuangan; jurnal draft dihapus permanen.
- Tidak ada tabel tahun fiskal; periode = bulan kalender.
- Tidak ada kolom mata uang / kurs.
