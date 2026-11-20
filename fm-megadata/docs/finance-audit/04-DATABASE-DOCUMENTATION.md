# 04 — Database Documentation

Engine: PostgreSQL (dev), SQLite (tests). Tables in dev DB (public schema): accounts, activity_log, assets, cache, cache_locks, failed_jobs, job_batches, jobs, journal_lines, journal_template_lines, journal_templates, journals, migrations, password_reset_requests, password_reset_tokens, periods, personal_access_tokens, plans, platform_settings, sessions, signatories, tax_rates, tenants, users.

## 1. Core financial tables

| Table | Key columns | Constraints / indexes |
|---|---|---|
| `journals` | tenant_id, journal_no, period_id, transaction_date, type (opening/transaction/adjustment/closing/depreciation), status (draft/approved/rejected/reversed), total_debit, total_credit `decimal(18,2)`, created_by, updated_by, approved_by, approved_at, reversed_journal_id | unique (tenant_id, journal_no); index (period_id, status), transaction_date, tenant_id; FK reversed_journal_id → journals (null on delete); CHECK on type (Postgres) |
| `journal_lines` | tenant_id, journal_id, account_id, debit, credit `decimal(18,2)`, ref, line_order | FK journal_id → journals **cascade on delete**; FK account_id → accounts **restrict on delete**; index (account_id, journal_id), tenant_id. **No index on journal_id alone** (PERF-01). **No CHECK** debit ≥ 0, credit ≥ 0, not both > 0 (DATA-01). |
| `accounts` | tenant_id, code, name, category, normal_balance, is_contra, opening_balance, is_retained_earnings, is_cash, cash_flow_activity, is_active, report_note | unique (tenant_id, code); index category, tenant_id. No parent_id (hierarchy removed). |
| `periods` | tenant_id, year, month, status (open/adjustment/closed/archived) | unique (tenant_id, year, month) |
| `assets` | code, acquisition_cost, salvage_value `decimal(15,2)`, method, depreciation_start_date, disposed_at, disposal_proceeds, disposal_journal_id, quantity, unit_price | unique (tenant_id, code) |
| `tax_rates` | name, rate `decimal(9,6)`, effective_from | unique (tenant_id, name, effective_from) |
| `activity_log` | log_name, description, subject, causer, properties (json), tenant_id, is_platform | index (tenant_id, is_platform, created_at) |

## 2. Relationships

```
tenants 1─* users, accounts, periods, journals, journal_lines, assets, ...
periods 1─* journals 1─* journal_lines *─1 accounts
journals 1─* journals (reversals via reversed_journal_id)
assets  ─► journals (depreciation / disposal journals)
```

## 3. Integrity observations

* **Money types:** all amounts are `decimal` (18,2 for journals) — good. PHP services cast sums to `float` for arithmetic and comparisons (tolerance 0.005); see 05 §E.
* **Deletes:** only draft journals can be deleted (lines cascade). Accounts with history cannot be deleted (FK restrict + controller deactivation). No soft deletes anywhere; deletions of drafts are recorded in the activity log.
* **History safety:** approved journals can still be edited by admins while the period is open (CTL-02); the activity log stores the previous total, line count and date, not the previous lines.
* **Tenant boundary:** `tenant_id` on every tenant table, global scope + optional Postgres RLS (`rls:enable`). Covered by `TenantIsolationTest`, `RowLevelSecurityTest`.

## 4. Dev-data checks (read-only queries, tenant "PT Puskomedia", 2026-11-20)

| Check | Result |
|---|---|
| Journals with total_debit ≠ total_credit | 0 |
| Journals whose lines do not sum to the stored totals or are unbalanced | 0 |
| Journals dated outside their period's month | 0 |
| Lines with a negative amount | **1** (credit −750,000 on 1-10200 Persediaan Barang) |
| Lines with both debit and credit > 0 | **13** |
| Debits on revenue accounts in 2025 | 445,000 |
| Credits on expense accounts in 2025 | 750,000 |

The negative and two-sided lines came from the Excel import performed directly against the database during development (bypassing `JournalService`). They are not producible through the UI or API, but nothing at database level prevents them (DATA-01).
