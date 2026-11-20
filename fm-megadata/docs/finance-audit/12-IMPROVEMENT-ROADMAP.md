# 12 — Improvement Roadmap

Ordered by financial risk, then effort. Each step should re-enable the related skipped audit test.

## Phase 1 — Correctness (before real customers rely on reports)

1. **ACC-01** Net P&L totals in one shared calculation (web, PDF, dashboard, API); remove the misleading footnote. → AUD-D2.
2. **ACC-02** Block deactivating accounts with a non-zero balance (or include them in reports). → AUD-B1.
3. **ACC-03** Validate transaction date against the period in create/update/API. → AUD-A7.
4. **ACC-07 + DATA-01** Reject negative amounts in `JournalService`; clean the 14 dev rows; add DB CHECK constraints. → AUD-A5.

## Phase 2 — Controls

5. **CTL-01** Company setting "require second approver" (decision for the owner).
6. **CTL-02** Log full previous line set when editing approved journals, or restrict to reversal + correction.
7. Close-book QC gate: before closing, automatically check TB balanced, A = L + E, P&L net = nominal ledger net, and no abnormal balances; block or warn.

## Phase 3 — Operations

8. **PERF-01** index on `journal_lines.journal_id`; enable OPcache; confirm RLS enabled (SEC-02); run `composer audit` / `npm audit`.
9. Stream large ledger exports; cap or queue PDF for very long ranges.

## Phase 4 — Functional gaps (only if the business needs them; current focus is bookkeeping and cash flow)

10. Bank reconciliation (statement balance vs ledger, difference = 0) — referenced by all three skill repositories as a month-end must.
11. CoA hierarchy (parent/child) for subtotal-level statements as in the user's sample reports.
12. AR/AP with aging, invoices and payments — only if required; would add subledger ↔ control-account reconciliation.
13. Budget vs actual with materiality thresholds.
14. Indonesian accountant review of presentation (SAK EMKM/EP) and tax handling.
