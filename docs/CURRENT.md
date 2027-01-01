# CURRENT — generated view

<!-- Generated from docs/progress.yaml by scripts/progress_tool.py. Do not edit by hand. -->

Project: OdareHub OS · Schema: relay-beacon/progress@v1

## Current assignment

- **OH-SHELL-SURFACE** — Shell operator surface and 2026-12-25 usability pass

## Next priority

- **OH-MFG-INVENTORY-MUTATION-01** — Inventory mutation architecture (M1 ledger owner service / Product serialization) (blocked)

## Counts (fully accepted = Owner accepted)

- Jobs: 78 · fully_accepted: 0 · claimed: 0 · verified: 0 · technically_accepted: 42 · active: 0 · ready: 0 · proposed: 30 · blocked: 3

## Promotable now (dependency-satisfied, documented order)

- (none)

## Blocked

- **OH-IPM-ATTESTATION** — Owner supplies OH_IPM_* attestation evidence; this gates governed disposable application acceptance only and does not prohibit independently authorized disposab
- **OH-OPERATOR-TOKEN-GRANT** — Owner decision: profile pin alone yields only dashboard/account; granting tokens needs Workspace Profile/diagnostics-baseline decision.
- **OH-MFG-DISPATCH-EXECUTE-01** — HOLD on live provisioning only: inventory prerequisite met (hard dependency OH-MFG-INVENTORY-MUTATION-01 technically_accepted; sole-writer serialization evidenc

## Awaiting Owner acceptance (not fully accepted)

- **OH-ARCH-PLAN-01** (technically_accepted) — OdareHub restructure convergence plan (owner map + phased ledger)
- **OH-OPS-BUSINESS-CONTINUITY-01** (technically_accepted) — Bounded read-only demand-to-request continuity on administrative Demand Workspace
- **OH-OPS-WORKSPACE-INTEGRATION-01** (technically_accepted) — Operational home tiles and workspace integration closeout
- **OH-PROC-REPORT-01** (technically_accepted) — Procurement reporting, trace, and integrity closeouts
- **OH-PROC-MUTATION-AUTHORITY-01** (technically_accepted) — Record-level organization predicate and per-action actor mapping for Procurement mutations
- **OH-MFG-POSTING-AUTHORITY-01** (technically_accepted) — ProductionEntry review/posting implementation
- **ROADMAP-DASHBOARD-WIDGETS** (technically_accepted) — Finalize widget-based dashboard system
- **ROADMAP-NORMALIZE-ROUTES** (technically_accepted) — Normalize routing between /manufacturing and /apps/manufacturing
- **OH-LEADER-WORKSPACE-USABILITY-01** (technically_accepted) — Role-based leader workspace usability audit and corrections
- **OH-MFG-ENTRY-CORRECTNESS-01** (technically_accepted) — Production/QC entry controller correctness (good_qty derivation, QC service import)
- **metadata-documentation-reconciliation** (technically_accepted) — Milestone — Metadata / Documentation Reconciliation
- **owner-hold-authenticated-runtime-verification** (technically_accepted) — Owner HOLD — Authenticated-Runtime UI Verification
- **OH-MFG-INVENTORY-MUTATION-01** (technically_accepted) — Inventory mutation architecture (M1 ledger owner service / Product serialization)
- **OH-MFG-RECEIPT-LOCATION-REQUIRED-01** (technically_accepted) — Require stock location for new receipts of organization-owned products
- **OH-MFG-STOCK-TRANSFER-OPERATOR-DRAFT-01** (technically_accepted) — Confined operator stock-transfer draft creation (admin posts)
- **OH-MFG-STOCK-TRANSFER-MULTILINE-01** (technically_accepted) — Multi-line stock transfer documents (admin-only)
- **OH-SHELL-REPORT-BUILDER-PREORDERS-FRAGMENT-01** (technically_accepted) — Report Builder Pre-Orders chromeless fragment
- **OH-SHELL-REPORT-BUILDER-QCPLANS-FRAGMENT-01** (technically_accepted) — Report Builder QC Plans chromeless fragment
- **OH-SHELL-REPORT-BUILDER-ASSEMBLYPLANS-FRAGMENT-01** (technically_accepted) — Report Builder Assembly Plans chromeless fragment
- **OH-SHELL-REPORT-BUILDER-ASSEMBLYENTRIES-FRAGMENT-01** (technically_accepted) — Report Builder Assembly Entries chromeless fragment
- **OH-SHELL-REPORT-BUILDER-DISPATCH-FRAGMENT-01** (technically_accepted) — Report Builder Dispatch Entries chromeless fragment
- **OH-SHELL-REPORT-BUILDER-LEDGER-FRAGMENT-01** (technically_accepted) — Report Builder Ledger chromeless fragment
- **OH-SHELL-REPORT-BUILDER-MACHINES-FRAGMENT-01** (technically_accepted) — Report Builder Machines chromeless fragment
- **OH-SHELL-REPORT-BUILDER-COVERAGE-FRAGMENT-01** (technically_accepted) — Report Builder Coverage chromeless fragment
- **OH-SHELL-REPORT-BUILDER-PRODUCTIONENTRIES-FRAGMENT-01** (technically_accepted) — Report Builder Production Entries chromeless fragment
- **OH-SHELL-REPORT-BUILDER-PRODUCTIONQUEUE-FRAGMENT-01** (technically_accepted) — Report Builder Production Queue chromeless fragment
- **OH-SHELL-REPORT-BUILDER-DAILYORDERS-FRAGMENT-01** (technically_accepted) — Report Builder Daily Orders chromeless fragment
- **OH-SHELL-REPORT-BUILDER-FRAGMENTS-PILOT-01** (technically_accepted) — Report Builder chromeless fragments pilot (Production Plans + Materials)
- **OH-SHELL-REPORT-BUILDER-MOBILE-FILTERS-01** (technically_accepted) — Report Builder filters before previews on narrow screens
- **OH-SHELL-REPORT-BUILDER-CSV-HONESTY-01** (technically_accepted) — Report Builder CSV honesty (Sections vs Merged)
- **OH-SHELL-REPORT-BUILDER-MERGE-CAPABILITY-LABELS-01** (technically_accepted) — Report Builder source merged-capability labels
- **OH-SHELL-REPORT-BUILDER-SUMMARY-FIT-01** (technically_accepted) — Report Builder selected-source summary fit at 375px
- **OH-MFG-STOCK-COUNT-BLIND-01** (technically_accepted) — Optional blind stock counting (admin-only)
- **OH-MFG-DISPATCH-RELEASE-01** (technically_accepted) — Atomic dispatch release (conditional, lock-before-write boundaries)
- **OH-LP-P0-ACCEPTANCE** (technically_accepted) — Leader Planning P0 exact acceptance + published follow-up review (M1)
- **OH-LP-M2-INTEGRITY-CORRECTION** (technically_accepted) — Leader Planning M2 comparison integrity correction (demand/stock/supply/priority evidence)
- **OH-LP-R10-R12-REQUIREMENTS** (technically_accepted) — LP-R10/R11 assigned-leader alerts + LP-R12 higher-authority Management Workspace requirements
- **OH-LEADER-RECONCILE-PUBLISHED-01** (technically_accepted) — Reconcile served dev range (Passes 1-4) with published main
- **OH-LEADER-MACHINE-BADGES-01** (technically_accepted) — Machines availability badges parity in served tree
- **OH-LEADER-LEGACY-PLANNING-01** (technically_accepted) — Legacy null-organization planning evidence admission contract
- **OH-UNIT-BASELINE-REPAIR-01** (technically_accepted) — Unit baseline repair (Cloud CI phpunit gate)
- **OH-CI-PUSH-CONTROL-01** (technically_accepted) — Cloud workflow push control (docs-ignore, cancel superseded, manual quick scope)

## Milestones

- **OH-AUTO1-FOUNDATION** (technically_accepted) — Disposable release/update foundation (OH-AUTO1)
- **OH-SHELL-SURFACE** (active) — Shell operator surface and 2026-12-25 usability pass · fully accepted 0/29
- **OH-IPM-LIFECYCLE** (active) — Manufacturing/IPM lifecycle implementation · fully accepted 0/4
- **OH-LEADER-PLANNING-WORKSPACES** (active) — Interactive Manufacturing Leader Planning Workspaces (LP-R01–LP-R12, M1–M6) · fully accepted 0/4
- **OH-ARCH-RESTRUCTURE** (proposed) — Architecture restructure convergence (Charter v1 strangler, P0-P7) · fully accepted 0/1

Updated from register updated_at: 2026-12-25. Full record: docs/progress.yaml.
Worker duty: update the register + job history with verification measures before reporting complete.
