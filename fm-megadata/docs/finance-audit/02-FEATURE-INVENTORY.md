# 02 — Feature Inventory

Status legend: **IMPLEMENTED** · **PARTIALLY IMPLEMENTED** · **BROKEN** · **NOT IMPLEMENTED** · **NEEDS VERIFICATION**.
"Min. role" = lowest role allowed (super_admin > admin > owner).

## A. Finance modules investigated

| # | Feature | Status | Route(s) | Controller / Service | Tables | Min. role | Notes / issues |
|---|---|---|---|---|---|---|---|
| 1 | Dashboard (KPI month + YTD, trend, status, top expenses, pending) | IMPLEMENTED, *calculation defect* | `/dashboard`, `/dashboard/data` | DashboardController | journals, journal_lines, accounts, periods | owner | Revenue/expense use gross credit/debit (ACC-01). Polls every 30 s. |
| 2 | Chart of Accounts | IMPLEMENTED (flat) | `/accounts*` | AccountController | accounts | owner (read), admin (write) | Auto code + lock after use, contra flag, cash flag, cash-flow activity override. **No parent/child hierarchy** (`parent_id` dropped in `2026_11_20_000001`). Deactivation issue ACC-02. |
| 3 | Journal entries (draft → approved / rejected, revise, reverse, correction) | IMPLEMENTED, *control gaps* | `/journals*`, API `/api/v1/journals*` | JournalController, JournalService, JournalApiController | journals, journal_lines | admin (write), owner (read) | Balanced-entry validation OK. ACC-03, ACC-07, CTL-01, CTL-02. |
| 4 | Journal templates | IMPLEMENTED | `/journal-templates*` | JournalTemplateController | journal_templates, journal_template_lines | admin | — |
| 5 | Tax helper (PPN incl./excl., BHP USO) | IMPLEMENTED (calculator only) | `/journals/calculate`, `/tax-rates*` | TaxCalculationService, TaxRateController | tax_rates | admin | Suggests journal lines; no tax reporting (SPT/e-Faktur). |
| 6 | General Ledger (all accounts, per account) | IMPLEMENTED | `/ledger`, `/ledger/accounts/{id}` | LedgerController, LedgerService | journal_lines, journals | owner | Opening = all approved before range (+ opening-type journals in range). |
| 7 | Trial Balance | IMPLEMENTED, *ACC-02* | `/ledger/trial-balance`, export xlsx | LedgerController::trialBalance, TrialBalanceExport | — | owner | Abnormal-balance flag. Only active accounts. |
| 8 | Worksheet (10-column) | IMPLEMENTED | `/reports/worksheet`, xlsx | WorksheetController | — | owner | Only active accounts (ACC-02). |
| 9 | Profit & Loss | IMPLEMENTED, *calculation defect* | `/reports/income-statement`, PDF | ReportController, ExportController | — | owner | YTD gross totals (ACC-01). Per-account detail. |
| 10 | Balance Sheet | IMPLEMENTED | `/reports/balance-sheet`, PDF | ReportController | — | owner | Equation holds when all accounts active (AUD-D1 pass). |
| 11 | Statement of changes in equity | IMPLEMENTED | `/reports/equity-changes`, PDF | EquityChangeService | — | owner | Reconciles to balance-sheet equity (AUD-D3 pass). Prive detected by account name. |
| 12 | Cash Flow (direct method + forecast) | IMPLEMENTED | `/reports/cash-flow` | CashFlowService | — | owner | Closing = cash account balance (AUD-D4 pass). |
| 13 | Periods (open / adjustment / closed / archived, close-book, reopen) | IMPLEMENTED | `/periods*` | PeriodController, ClosingService | periods | admin | Close blocked by drafts/rejected. Monthly closing journal to retained earnings. |
| 14 | Fixed assets & depreciation (SL, declining), disposal | IMPLEMENTED | `/assets*` | AssetController, DepreciationService, AssetDisposalService | assets | admin | Generates draft journals. |
| 15 | Opening balances | IMPLEMENTED | via CoA (opening_balance) | OpeningBalanceService | journals (type opening) | admin | Stored as `opening` journals. |
| 16 | Exports (Excel: journals, TB, worksheet, ledger; PDF: P&L, BS, equity, ledger) | IMPLEMENTED | `/exports/*` | ExportController, app/Exports | — | owner | Company branding per tenant. |
| 17 | Audit log (tenant) / platform log | IMPLEMENTED | `/audit-logs*`, `/platform/activity-logs*` | AuditLogController, PlatformActivityLogController | activity_log | admin / super_admin | Archive + verify commands scheduled. |
| 18 | Signatories (report sign-off names) | IMPLEMENTED | `/signatories*` | SignatoryController | signatories | admin | — |
| 19 | User & role management | IMPLEMENTED | `/users*` | UserController | users | super_admin | Reset password / 2FA. |
| 20 | Multi-tenant platform (tenants, plans, limits, backups, reset, suspend) | IMPLEMENTED | `/platform/*`, `/data-management*` | TenantController, PlanController, Tenant* services | tenants, plans | super_admin / admin | Plan limit on journals per month. |
| 21 | REST API v1 (journals, reports) | IMPLEMENTED | `/api/v1/*` | Api\* | — | token + role | Same gross P&L logic as web (ACC-01). |

## B. Investigated but not present

| Feature | Status | Evidence |
|---|---|---|
| Accounts Receivable / AR aging | NOT IMPLEMENTED | no model/table/route |
| Accounts Payable / AP aging | NOT IMPLEMENTED | — |
| Invoices, invoice items, payments, partial/over-payment | NOT IMPLEMENTED | — |
| Customers | NOT IMPLEMENTED | — |
| Vendors | NOT IMPLEMENTED (removed) | `vendors` table absent in dev DB; old migrations reference it |
| Bank reconciliation | NOT IMPLEMENTED (removed) | `2026_11_20_000007_drop_reconciliation_tables.php` |
| Budget / budget vs actual | NOT IMPLEMENTED | — |
| Cost centers / departments | NOT IMPLEMENTED | — |
| CoA hierarchy (parent-child) | NOT IMPLEMENTED (removed) | `parent_id` dropped |
| Tax reporting (PPN/PPh returns) | NOT IMPLEMENTED | calculator only |
| Revenue / expense summary reports | PARTIALLY IMPLEMENTED | P&L per-account detail and dashboard top-5 expenses only |

Totals: 21 implemented features in section A (4 with confirmed defects), 11 investigated features absent or partial in section B.
