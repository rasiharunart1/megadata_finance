# 03 — Business Logic

All money movements are journals. Reports read only `journals.status = 'approved'`.

## 1. Journal lifecycle (`JournalService`, `JournalController`)

```
create (admin) ──► draft ──approve (admin)──► approved ──reverse──► (new draft reversal) ──approve──► net zero
                     │                          │
                     ├─reject──► rejected ──revise──► draft
                     └─delete (draft only)      └─edit (admin, period open/adjustment, no active reversal; logged)
```

Rules enforced (file: `app/Services/JournalService.php`):
* ≥ 2 non-empty lines; each line debit **or** credit, not both, not both zero; account must exist and be active.
* Σ debit = Σ credit (tolerance 0.005).
* Period chosen by `year`/`month` fields must exist and be `open` or `adjustment`. **The transaction date is not checked against that period** (ACC-03).
* HTTP and API validate `debit`/`credit` as `numeric|min:0`; the service itself does not (ACC-07).
* Journal number `J-{year}-{seq}` per tenant, generated inside the DB transaction with `lockForUpdate`; unique `(tenant_id, journal_no)`.
* Approve: admin only, draft only, balanced only; self-approval allowed when `canSelfApprove()` — which is `isAdmin()` (CTL-01).
* Owners (read-only role) cannot create; adjustment/closing/depreciation types restricted to admin.
* Reversal (fixed 2026-11-20, commit `c338c7a`): creates a draft mirror journal (type `adjustment`) dated inside the original period; the original stays approved; once the reversal is approved both net to zero; a rejected reversal leaves the original untouched; an approved journal with an active reversal can no longer be edited.
* Correction helper: "Buat Jurnal Koreksi" pre-fills the normal create form with the reversed journal's lines (no new posting path).

## 2. Chart of Accounts (`AccountController`, `Account`)

* Categories: `aset_lancar`, `aset_tidak_lancar`, `hutang`, `ekuitas`, `pendapatan`, `biaya_produksi`, `biaya_operasional`, `pendapatan_lain`, `beban_lain`.
* Normal balance must match category (D for assets/expenses, K otherwise) unless `is_contra`.
* Code suggested per category prefix; locked once the account has journal lines.
* Delete: if the account has journal lines or master-data use → deactivated instead (`is_active=false`). Reports then exclude it (ACC-02).
* `is_cash` drives the cash-flow report; `cash_flow_activity` overrides the default activity mapping.

## 3. Ledger & trial balance

* Ledger (`LedgerService::sections`): opening = Σ(debit−credit) of approved lines dated before the range plus `opening`-type journals dated up to range end; movements = approved non-opening journals in the date range; running balance signed by normal balance. Archived periods excluded via `Journal::applyBookBoundary`.
* Account ledger (`LedgerController::accountLedger`): same idea, but movements filtered by `period_id` (not by date).
* Trial balance: per active account, net debit/credit of approved lines up to month end.

## 4. Financial statements

* **P&L** (`ReportController::incomeStatementData`): YTD (1 Jan → month end). Revenue = Σ **credit** of revenue categories; expenses = Σ **debit** of expense categories (ACC-01: debits to revenue and credits to expenses are ignored). `netProfitCumulative` uses net (credit − debit) of all nominal accounts since book start.
* **Balance sheet**: per active balance-sheet account, cumulative net to month end; "Laba/Rugi Tahun Berjalan" = net nominal balance since book start (includes prior years until they are closed).
* **Equity changes** (`EquityChangeService`): opening equity (equity accounts + nominal net before 1 Jan) + YTD nominal flow excluding closing journals + other equity movements − prive (equity accounts named prive/penarikan/pengambilan) = closing equity (= balance-sheet equity).
* **Cash flow** (`CashFlowService::forMonth`): direct method over `is_cash` accounts; counter-account category decides operating/investing/financing unless overridden.

## 5. Period closing (`ClosingService`, `PeriodController`)

* `close`: blocked while draft/rejected journals exist in the period; sets status closed.
* `close-book`: same guard, then posts an approved `closing` journal moving every nominal balance of the period to the retained-earnings account, sets period closed.
* `reopen`: requires a reason; archived periods cannot reopen.
* `archive`: archived periods are excluded from running balances (book boundary).

## 6. Assets

Straight-line or declining-balance monthly depreciation from `depreciation_start_date`; generates draft depreciation journals; disposal generates a draft journal (cash, accumulated depreciation, gain/loss) and is blocked while depreciation drafts exist.

## 7. Dashboard

Selected period (default: latest period with approved journals) → month and YTD revenue/expense/profit by `period_id`; pending approvals counted across all periods.
