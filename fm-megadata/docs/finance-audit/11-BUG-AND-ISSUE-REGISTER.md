# 11 — Bug & Issue Register

Severity per the audit rubric (CRITICAL: incorrect financial calculations / corruption / unauthorized access; HIGH: broken workflows, wrong report totals, major authorization; MEDIUM: incomplete functionality, validation, performance; LOW: cosmetic). Only confirmed issues are listed as bugs; unconfirmed items are marked NEEDS VERIFICATION.

## Summary

| ID | Severity | Feature | Status |
|---|---|---|---|
| ACC-01 | CRITICAL | P&L / dashboard / API income totals | **Fixed** — `IncomeStatementService` (net, excludes closing journals); AUD-D2, AUD-D2b pass |
| ACC-02 | HIGH | Account deactivation vs reports | **Fixed** — deactivation blocked while balance or COA opening balance ≠ 0 (all 4 paths); AUD-B1, AUD-B1b pass |
| ACC-03 | HIGH | Journal date vs period | **Fixed** — `JournalService` rejects a date outside the period (create, edit, API); form auto-selects the period from the date; AUD-A7 passes |
| CTL-01 | HIGH | Maker-checker | **Accepted risk** — owner decided to keep self-approval (2026-11-20); AUD-A8 stays skipped |
| CTL-02 | MEDIUM | Editing approved journals | **Fixed** — log stores full before/after (date, type, description, every line); AUD-F1 passes. Editing itself stays allowed by design |
| ACC-07 | MEDIUM | Negative amounts in service layer | **Fixed** — `normalizeLines` rejects negatives; AUD-A5 passes |
| DATA-01 | MEDIUM | No DB constraints on line amounts; dirty dev data | **Fixed** — migration `2026_11_24_000001` nets the 14 rows (balances unchanged, old values logged) and adds PostgreSQL CHECK constraints |
| ACC-04 | LOW | "Laba/Rugi Tahun Berjalan" label | **Fixed** — balance sheet (web, PDF, API) splits unclosed prior-year profit from current-year profit; AUD-D6 passes |
| PERF-01 | MEDIUM | Missing `journal_lines.journal_id` index | **Fixed** — migration `2026_11_24_000002` |
| SEC-01 | LOW | SVG listed in logo upload types | **Fixed** — SVG removed from all three logo uploads and form hints; rejection test added |
| SEC-02 | MEDIUM | Postgres RLS must be enabled per environment | **Deployment step** — tooling verified (`tools/ops/postgres-roles.sql`, `rls:enable`, `rls:check`); console processes (migrate) keep platform access so data migrations work under RLS |
| DEP-01 | HIGH | 9 advisories in laravel/framework and symfony/* (composer audit) | **Fixed** — patch/minor update within composer.json constraints (owner approved); npm audit: 0 |
| CTL-03 | MEDIUM | No integrity gate before closing a period | **Fixed** — `ClosingService::integrityProblems` blocks closing on unbalanced TB, journal total ≠ lines, date outside period, inactive account with balance |

Fixed during this session before the audit (for traceability): reversal double-negation (`c338c7a`), equity statement treating closed-month profit as "other equity" (`8d1dc14`), CoA category filter returning nothing (`2faec6f`).

---

### ACC-01 — Income statement ignores contra entries (CRITICAL)
* **Description:** Revenue = Σ credit on revenue categories; expenses = Σ debit on expense categories. Debits to revenue (sales returns, discounts, corrections) and credits to expense accounts (refunds, reclassifications) are dropped.
* **Evidence:** AUD-D2 (revenue 1,000 instead of 900; profit 600 instead of 550). Dev tenant 2025: debits on revenue 445,000, credits on expense 750,000 → P&L loss 141,187,129.75 vs ledger/balance-sheet 140,882,129.75. The P&L PDF footnote attributes this 305,000 to "previous book periods", which is incorrect.
* **Reproduce:** post revenue 1,000 (Dr Kas / Cr Pendapatan); post a return 100 (Dr Pendapatan / Cr Kas); open Laba Rugi.
* **Expected:** revenue 900. **Actual:** 1,000.
* **Files:** `app/Http/Controllers/ReportController.php` (`incomeStatementData`, `incomeStatementDetails`, `index`), `app/Http/Controllers/DashboardController.php` (`incomeTotals`, trend, top expenses), `app/Http/Controllers/Api/ReportApiController.php` (lines ~39–47, 183–187).
* **Fix:** use net amounts — revenue: Σ(credit − debit); expense: Σ(debit − credit) — in one shared service used by web, PDF, dashboard and API; then remove the misleading footnote. Re-enable AUD-D2.

### ACC-02 — Deactivated accounts drop out of reports (HIGH)
* **Description:** Account deletion with history deactivates the account; trial balance, balance sheet, worksheet, ledger, cash flow and API filter `is_active = true`, so the remaining balance disappears.
* **Evidence:** AUD-B1: TB difference −20,000 after deactivating Peralatan (balance 20,000).
* **Files:** `LedgerController::trialBalance`, `ReportController::balanceSheet`, `WorksheetController`, `LedgerService`, `CashFlowService`, `ReportApiController`, `EquityChangeService::equityBalances`, `AccountController::destroy`.
* **Fix:** either (a) block deactivation while the balance ≠ 0, or (b) include inactive accounts with non-zero balances in every report. (a) is simpler and conservative.

### ACC-03 — Transaction date not validated against period (HIGH)
* **Description:** The period is chosen from `year`/`month` inputs; `transaction_date` can be any date. Reports that filter by date (ledger, P&L, balance sheet) and those that filter by `period_id` (dashboard, account ledger, closing) would then disagree.
* **Evidence:** AUD-A7 (date 2025-07-15 accepted into period 2026-03). Dev data currently has 0 such journals.
* **Files:** `app/Services/JournalService.php` (`create`, `updateDraft`), `app/Http/Controllers/Api/JournalApiController.php`.
* **Fix:** reject when the date's year/month differs from the period (or derive the period from the date).

### CTL-01 — Self-approval allowed for every approver (HIGH, decision needed)
* **Description:** `User::canSelfApprove()` returns `isAdmin()`; only admins can approve; therefore the maker-checker check never blocks anyone.
* **Evidence:** AUD-A8.
* **Files:** `app/Models/User.php:112`, `JournalController::approve`, `bulkApprove`, API approve.
* **Fix / decision:** for single-person companies self-approval is practical. Recommended: a per-company setting "require a second approver", default on when the company has ≥ 2 admins.

### CTL-02 — Approved journals can be edited (MEDIUM)
* **Description:** Admins may edit approved journals while the period is open/adjustment. The log keeps previous total, line count and date, not previous lines/accounts.
* **Evidence:** AUD-F1; `JournalController::abortUnlessEditable`.
* **Fix:** store the full previous line set in the activity log, or require reversal + correction for approved journals (correction helper already exists).

### ACC-07 — Service accepts negative amounts (MEDIUM)
* **Evidence:** AUD-A5. HTTP/API validation blocks it (AUD-A4); any other caller (imports, seeders, future code) does not.
* **Fix:** in `JournalService::normalizeLines` reject `debit < 0 || credit < 0`.

### DATA-01 — No database constraints on line amounts (MEDIUM)
* **Evidence:** dev tenant has 1 negative line and 13 two-sided lines from a direct import.
* **Fix:** CHECK constraints `debit >= 0`, `credit >= 0`, `NOT (debit > 0 AND credit > 0)` after cleaning existing rows; correct the 14 dev rows via reversal/correction journals.

### ACC-04 — "Laba/Rugi Tahun Berjalan" is cumulative (LOW)
* The balance-sheet line shows net nominal balance since book start; until prior years are closed it includes prior-year profit. Rename to "Laba/Rugi Belum Ditutup" or split prior-year retained earnings.

### PERF-01 — Missing index (MEDIUM)
* Add `journal_lines(journal_id)` index. See 09.

### SEC-01 — SVG in logo types (LOW, verify)
* Confirm `File::image()` still rejects SVG; if SVG is accepted, remove it from the list (stored XSS risk when opened directly).

### SEC-02 — RLS enablement (MEDIUM, verify)
* Ensure `php artisan rls:enable` is part of the production deployment.
