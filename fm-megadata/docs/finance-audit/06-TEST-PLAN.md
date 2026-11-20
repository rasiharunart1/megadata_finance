# 06 — Test Plan

Environment: Pest on SQLite in-memory (`phpunit.xml`), factories + hand-built fiktif fixtures; **no production or dev records used in automated tests**. Dev-database checks were read-only `SELECT` queries.

## 1. Existing suites (by area)

| Area | Test files |
|---|---|
| Authentication / 2FA / passwords | `Auth/*`, `TwoFactorAuthTest`, `TwoFactorSwitchTest`, `PasswordResetRequestTest`, `AccountRecoveryTest`, `ProfileTest` |
| Authorization / roles | `RoleHierarchyTest`, `SecurityTest`, `MasterAdminTest`, `UserManagementTest` |
| Tenant isolation | `TenantIsolationTest`, `RowLevelSecurityTest`, `SeoAndCompanyIsolationTest`, `PlatformLogIsolationTest` |
| Journals | `JournalEntryTest`, `JournalWorkflowTest`, `JournalReversalTest`, `JournalRefTest`, `JournalTemplateTest`, `BulkActionTest`, `BulkTest` |
| CoA & opening balances | `AccountManagementTest`, `AccountOpeningBalanceTest`, `AccountReportNoteTest`, `OpeningBalanceReportsTest`, `MasterDataTest` |
| Ledger / TB / reports | `LedgerTest`, `TrialBalanceAndJournalAuditTest`, `ReportTest`, `WorksheetTest`, `CashFlowAndLedgerTest`, `BookBoundaryTest`, `DashboardTest` |
| Periods & closing | `PeriodManagementTest`, `ClosingTest` |
| Assets | `DepreciationTest`, `AssetQuantityTest` |
| Tax | `TaxCalculationTest`, `TaxCalculationEndpointTest` |
| Exports | `ExportTest` |
| Filtering | `ListFilterTest` |
| API | `ApiTest` |
| Audit log | `AuditLogTest`, `ActivityLogArchiveTest`, `ActivityLogFilterTest` |

## 2. Audit scenarios added (`tests/Feature/Audit/AccountingAuditTest.php`)

| ID | Scenario | Expected result |
|---|---|---|
| AUD-A1 | Balanced journal (decimals) | Saved as draft, totals 150,000.50 |
| AUD-A2 | Unbalanced journal | ValidationException, nothing stored |
| AUD-A3 | Zero-value, single-line, two-sided line | All rejected |
| AUD-A4 | Negative amounts via HTTP | Validation errors, nothing stored |
| AUD-A5 | Negative amounts via service | Rejected |
| AUD-A6 | Approve the same draft twice | One approval, no duplicate amounts |
| AUD-A7 | Date outside selected period | Rejected |
| AUD-A8 | Creator approves own journal | Blocked (maker-checker) |
| AUD-B1 | Deactivate account with balance | TB and BS still balanced |
| AUD-C1 | TB balanced; ledger opening + movements = closing; drafts excluded | Holds |
| AUD-D1 | Assets = Liabilities + Equity | 75,000 = 75,000 |
| AUD-D2 | P&L nets sales return and expense refund | Revenue 900, opex 350, profit 550 |
| AUD-D3 | Net income ↔ equity roll-forward | Closing equity = BS equity |
| AUD-D4 | Cash flow closing = cash balance | Equal |
| AUD-D5 | Reversal approved | All reports net to zero |
| AUD-E1 | 30 × Rp 0.10 | Exactly 3.00, TB difference 0 |
| AUD-F1 | Edit approved journal | Change saved, logged with previous total |
| AUD-F2 | Guest / owner posts journal | Redirect to login / 403 |

## 3. Out of scope / blocked

* AR/AP, invoices, payments, budget, bank reconciliation scenarios: features do not exist.
* Browser (UI) automation: no Dusk/Playwright suite in the repo; UI checks during development were manual.
* Load/performance tests: not run (no production-size dataset; see 09).
