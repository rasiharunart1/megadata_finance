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

| DATA-01 | Fixed (owner chose option a): migration `2026_11_24_000001_normalize_journal_line_amounts` nets negative / two-sided lines to one side, removes zero-net lines, recomputes journal totals and logs the previous values on the journal; then adds CHECK constraints `debit >= 0`, `credit >= 0`, `debit = 0 OR credit = 0` (PostgreSQL). Dev run: 14 rows in J-2025-0002-ADJ fixed (11 netted, 1 negative flipped, 2 zero-net removed); per-account balances compared before/after: 0 differences; 0 unbalanced journals. |
| CTL-01 | Accepted by owner: self-approval stays. |

| CTL-02 | Fixed: editing an approved journal logs the full previous and new state (every line with account, debit, credit, ref). |
| CTL-03 | Fixed: close-book integrity gate (TB balanced, journal totals = lines, dates inside period, no inactive account with a balance). Dev open periods pass. |
| ACC-04 | Fixed: balance sheet splits Laba/Rugi Tahun Lalu (belum ditutup) and Laba/Rugi Tahun Berjalan; the latter equals the P&L net profit. |
| PERF-01 | Fixed: index on `journal_lines.journal_id`. |
| SEC-01 | Fixed: SVG logos rejected. |
| SEC-02 | Deployment step (see deployment notes in 12). |
| DEP-01 | Fixed: composer security updates (Laravel 13.43, Symfony 7.4.23); npm audit clean. |

Phases 1–3 complete. Remaining items are business-dependent features (Phase 4) and environment steps done at deployment.
