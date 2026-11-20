# 10 — GitHub Accounting References

Read on 2026-11-20. Used as validation frameworks only; they do not override this application's rules.

## 1. cynco-labs/ai-accounting-skills — https://github.com/cynco-labs/ai-accounting-skills

* Read: repository page, `README.md`, plugin folder listings of `bookkeeping-accounting`, `reconciliation-accounting`, `quality-review-accounting`, `financial-statements-accounting`, `year-end-accounting`.
* **Not read:** the individual `SKILL.md` files under `<plugin>/skills/<skill>/`, `shared/guardrails.md`, `shared/kernel-contract.md`. Statements below come from the README and plugin READMEs only.
* Applicable practices:
  * "The TB is calculated from journals, never typed by hand." → **Met**: no stored balances; TB computed from approved lines.
  * Coded lines → double-entry journals → calculated TB. → **Met** (single journal entry point).
  * "Workpapers … balanced TB or stop"; forbidden to "invent lines so the TB 'looks right'". → **Partly met**: the app refuses unbalanced journals, but ACC-02 can unbalance the *reported* TB.
  * QC gate (math checks must pass before "final") and cross-tie checks. → **Gap**: no automated QC gate before closing; the audit tests in `tests/Feature/Audit` act as cross-tie checks.
  * Bank reconciliation to zero, subledger reconciliations. → **Not implemented** (reconciliation module removed).
* Excluded (Malaysia-specific): MPERS/MFRS, Malaysian tax and capital allowances, SST/e-Invoice, RM-denominated rules, LHDN/MIA/MASB references.

## 2. openaccountant/skills — https://github.com/openaccountant/skills

* Read: repository page, `README.md`, `business/month-end-close/SKILL.md`, `business/cash-flow-forecast/SKILL.md`, `business/profit-loss/SKILL.md`, `shared/smart-categorize/SKILL.md`, `personal/zero-based-budget/SKILL.md`.
* Applicable practices:
  * Month-end close checklist ending in reconciliation with difference 0 ("Track down every dollar of difference"). → App has period close with draft guard and close-book journal; **no reconciliation step**.
  * P&L structure revenue → COGS → gross profit → opex → net income, margins. → **Met** in structure; note that skill is *cash-basis*, this app is journal/accrual-capable.
  * Cash-flow forecast: 3-month moving average, flag closing balance below a safety threshold. → App has a forecast (`CashFlowService::forecast`); threshold alert not present.
  * Categorisation does not overwrite existing categories unless asked. → N/A (no auto-categorisation).
* Excluded (US-specific): IRS Schedule C, quarterly/state taxes, sales-tax nexus, 1099 contractor tracking, home office/mileage deductions, US bank menu instructions.

## 3. KRASA-AI/accounting-ai-skills — https://github.com/KRASA-AI/accounting-ai-skills

* Read: repository page, `.claude/CLAUDE.md`, `skills/README.md`, `skills/operations/account-rollforward-builder.md`, `skills/operations/variance-analyzer.md`, `skills/operations/month-end-checklist.md`, `skills/admin/audit-coverage-matrix.md`, `knowledge-base/best-practices/ai-generated-workpaper-standards.md`. (This repo uses plain `.md` skill files, not `SKILL.md`.)
* Applicable practices:
  * Roll-forward: "Opening + Σ activity = Calculated closing", "Never adjust or plug an activity line". → **Met** for ledger (AUD-C1) and equity (AUD-D3).
  * Variance analysis materiality (10 % and fixed amount). → N/A (no budget module); could inform a future budget-vs-actual feature.
  * Audit trail chain (element → procedure → evidence → preparer → reviewer → date); "absence of evidence is a gap, not a pass". → App records preparer/approver/time; reviewer ≠ preparer not enforced (CTL-01).
  * Single source of truth for chart-of-accounts data. → **Met**.
* Excluded (US-specific): IRC sections, IRS forms, AU-C/PCAOB/ASC citations, state tax items.

## 4. Indonesian context

Indonesian standards (SAK, SAK EMKM/EP, PSAK, PPN/PPh rules) were **not** verified against primary sources in this audit; no compliance claim is made. Recommended next step: have an Indonesian accountant review statement presentation and tax handling against SAK EMKM / SAK EP and current PPN rates.
