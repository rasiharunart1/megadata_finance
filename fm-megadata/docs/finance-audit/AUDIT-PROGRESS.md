# Audit Progress

| Phase | Status |
|---|---|
| A — Project & architecture discovery | Done (01) |
| B — Accounting reference repositories | Done with limitation: Cynco SKILL.md files not read (10) |
| C — Feature & workflow mapping | Done (02, 03) |
| D — Accounting & database integrity | Done (04, 05) |
| E — Functional / automated tests | Done: 18 audit tests added, full suite run (06, 07) |
| F — Security & performance | Done as code review; no pen-test, load test or dependency audit (08, 09) |
| G — Documentation | Done (01–13) |
| H — Final report & roadmap | Done (12, 13) |

Findings: ACC-01 (critical), ACC-02, ACC-03, CTL-01 (high), CTL-02, ACC-07, DATA-01, PERF-01, SEC-02 (medium), ACC-04, SEC-01 (low). See 11.

Files added: `docs/finance-audit/*.md`, `tests/Feature/Audit/AccountingAuditTest.php`. No application code changed during the audit.

Open blockers: none.

## Remediation

| ID | Status |
|---|---|
| ACC-01 | Fixed: shared `IncomeStatementService` (net amounts, closing journals excluded) for web, PDF, dashboard and API; dev tenant 2025 loss now 140,882,129.75 = ledger. AUD-D2 re-enabled, AUD-D2b added. |
| ACC-02 | Fixed: `Account::canBeDeactivated()` blocks deactivation (edit, delete, bulk deactivate, bulk delete) while the current-book balance or COA opening balance ≠ 0. This also stops the opening-balance sync from silently moving a deactivated account's opening balance into Laba Ditahan. Dev data: 0 inactive accounts with a balance. AUD-B1 re-enabled, AUD-B1b added. |
| ACC-03 | Fixed: `JournalService::create`/`updateDraft` reject a transaction date outside the journal's period month (covers web and API). The journal form now selects the matching open period when the date changes. AUD-A7 re-enabled with an edit case. |
| ACC-07 | Fixed: `JournalService::normalizeLines` rejects negative debit/credit. AUD-A5 re-enabled. |

Next: DATA-01 (clean the 14 dev rows, then DB CHECK constraints) — waiting for owner approval to change existing journal data. CTL-01 — owner decision.
