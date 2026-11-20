# 05 — Accounting Audit

Conclusion first: the application **is a genuine double-entry system** (every movement is a balanced journal; reports are derived from journal lines, not typed in). The core ledger, trial balance, balance-sheet equation, equity roll-forward and cash-flow tie-out all hold in tests. Two report-level calculation defects and two control gaps were confirmed.

Test IDs refer to `tests/Feature/Audit/AccountingAuditTest.php`; finding IDs to `11-BUG-AND-ISSUE-REGISTER.md`.

## A. Double-entry bookkeeping

| Check | Result | Evidence |
|---|---|---|
| Every entry has debit and credit sides, ≥ 2 lines | PASS | AUD-A3; `normalizeLines()` |
| Σ debit = Σ credit enforced before save and before approve | PASS | AUD-A2, `validateBalanced()`, `Journal::isBalanced()` on approve |
| Unbalanced journal cannot be posted | PASS | AUD-A2 (nothing stored) |
| Zero / single / two-sided lines rejected | PASS | AUD-A3 |
| Negative amounts rejected at HTTP/API boundary | PASS | AUD-A4 |
| Negative amounts rejected by the service | **FAIL** (ACC-07) | AUD-A5 |
| Posting is atomic | PASS | `DB::transaction` in create/update/reverse/close-book |
| Duplicate posting (approve twice) | PASS | AUD-A6 (status guard) |
| Draft / approved / rejected / reversed distinguished | PASS (after fix `c338c7a`) | `JournalReversalTest` |
| Reversal nets the original to zero in every report | PASS | AUD-D5 |
| Transaction date inside the selected period | **FAIL** (ACC-03) | AUD-A7 |
| Posted transactions cannot silently change balances | PARTIAL (CTL-02) | approved journals editable in open periods; change logged (AUD-F1) |

## B. Chart of Accounts

* Codes unique per tenant, locked after first use; categories map to statements; normal balance validated against category with an explicit contra flag; abnormal balances flagged in trial balance and balance sheet. PASS.
* No parent-child hierarchy → statements are grouped by category only (NOT IMPLEMENTED, design gap).
* Deactivation of an account that still has a balance removes that balance from trial balance, balance sheet, worksheet and ledger: **FAIL** (ACC-02, AUD-B1: trial balance off by −20,000).

## C. General Ledger

* Opening + debit − credit = closing per account: PASS (AUD-C1).
* Only approved journals; drafts excluded: PASS (AUD-C1 includes a draft).
* Period / account filtering: PASS (`LedgerTest`, `ListFilterTest`).
* Inconsistency: the all-accounts ledger filters movements by **date**, the single-account ledger and the dashboard by **period_id**. Equivalent only while ACC-03 is not triggered.

## D. Financial reports & cross-ties

| Relationship | Result | Evidence |
|---|---|---|
| Trial balance balanced | PASS (all accounts active) / FAIL after deactivation | AUD-C1 / AUD-B1 |
| Assets = Liabilities + Equity | PASS | AUD-D1; dev tenant: 6,987,132,220.40 both sides |
| Net income ↔ equity movement | PASS | AUD-D3 (equity roll-forward = balance-sheet equity) |
| Cash-flow closing = cash account balance | PASS | AUD-D4 |
| P&L totals equal ledger net of nominal accounts | **FAIL** (ACC-01) | AUD-D2: revenue 1,000 vs 900 expected; dev tenant: P&L loss 141,187,129.75 vs ledger net 140,882,129.75 (difference 305,000 = 750,000 − 445,000) |
| AR / AP aging, budget vs actual, subledger ↔ control account | NOT APPLICABLE | modules not implemented |

ACC-01 also makes the P&L PDF footnote wrong: it attributes the YTD vs cumulative difference to "journals of a previous book period", while in the dev data the whole difference is contra entries inside 2025.

## E. Calculations & precision

* Storage: `decimal(18,2)` — PASS.
* Arithmetic: PHP `float` for sums and the balance check (tolerance 0.005). AUD-E1 (30 × 0.10) shows no drift; for amounts up to ~10¹³ double precision keeps cent accuracy. Risk LOW at current scale; recommendation: compare in integer cents or with `bcmath`.
* Tax: PPN/BHP USO calculator rounds per `TaxCalculationService` (covered by `TaxCalculationTest`). No PPh, e-Faktur or tax reporting.
* Partial payments, overpayments, outstanding balances, discounts: NOT APPLICABLE (no invoicing).

## F. Audit trail & internal controls

| Control | Result |
|---|---|
| Creator, editor, approver and timestamps stored on journals | PASS |
| All write actions logged (create, update incl. previous totals, approve, reject, reverse, delete, period actions, exports) | PASS (`AuditLogTest`, AUD-F1) |
| Previous **line-level** content of an edited approved journal | NOT kept (CTL-02) |
| Maker-checker (segregation of duties) | **Not enforced**: `User::canSelfApprove()` returns `isAdmin()`, and only admins can approve → every approver can approve own work (CTL-01, AUD-A8) |
| Owner role cannot write | PASS (AUD-F2, `RoleHierarchyTest`) |
| Closed / archived periods block new and edited journals | PASS (`PeriodManagementTest`, `ClosingTest`) |

## G. Indonesian context (not a compliance opinion)

* Currency IDR, formatted `1.234.567,89`; statements titled per Indonesian convention (Laporan Laba Rugi, Laporan Posisi Keuangan, Perubahan Modal, Arus Kas metode langsung).
* SAK EMKM/SAK EP/PSAK conformity was **not** assessed: there is not enough evidence (no notes to financial statements, no accrual/revenue-recognition policies in code). PPN at 11/12 % is configurable data, not hard-coded. No claim of regulatory compliance is made.
