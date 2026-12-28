# Owner Decision Handoff — Shared Capabilities & Pending Contracts

Date: 2026-12-28 · Companion: `app-ownership-map-2026-12-28.md` (evidence),
`OH-MFG-TRACEABILITY-PERSONNEL-CONTRACT-PROPOSAL-01.md` (Proposals A/B detail),
`OH-MFG-INVENTORY-MUTATION-01.md` addendum reference (SBAIO submissions).

Current ownership ≠ target ownership. Recommendations below are the
recorded Pass 204 positions. Each choice is independently approvable;
approving a choice releases only the work named under it — no decision
here authorizes persistent-database execution, deployment, or dispatch
execution, which remain under their existing restrictions.

| # | Decision | Recommendation | If approved, work released | If rejected/deferred |
|---|---|---|---|---|
| T1 (=D3) | Shared Accounting now, or trigger-based? | **Trigger-based:** keep SBAIO-owned money records until a second consumer (e.g. Manufacturing stock valuation) exists | Commission a GL design behind an Accounting service contract; SBAIO adapts UI/reporting to it. No table moves without a migration plan | Status quo: no GL anywhere; Manufacturing tracks quantities only |
| T2 (=D1) | SBAIO submission services + staff identity | **Approve:** SBAIO-owned submission services per module (attendance upsert-as-correction, leave with explicit status), explicit active-staff selection on Work Entry forms, `timecard_entry` removed or remapped to attendance correction | Work Entry SBAIO types become real SBAIO records; audit-dump writes for those types are removed | Submissions remain audit-log records only and must not be treated as attendance/leave records of account |
| T3 (=D4) | Extract Product Catalog now, or on trigger? | **Trigger-based:** keep Manufacturing-owned `products` master until a second real consumer appears | Id-stable master transfer project (subordinate tables stay Manufacturing extensions keyed by preserved `product_id`); catalog read contract already staged (F7) | Status quo: Manufacturing sole owner/consumer; Procurement holds `product_id` values only |
| T4 (=D5) | Procurement receipt → material stock integration? | **Owner choice, no recommendation either way** (integration vs permanent independence are both coherent) | Procurement receipt posts to Manufacturing `material_ledger` through a Manufacturing-owned contract method (never direct cross-app writes) | Receipts remain procurement-side evidence only |
| T5 (=D6) | Require a delay anchor? | **Owner choice:** optional anchor (current) vs required structured anchor (plan/order/machine) | Required-anchor form + validation; plan-less delays become impossible to file | Optional anchor stays; plan-less delays remain unanchored audit records (documented residual) |
| D2-A | Assembly plan-link contract (Proposal A) | **Approve:** nullable `production_plan_id` on `mfg_assembly_entries`, captured only at execution creation from an explicit admitted selection | Per-plan assembly impact becomes confirmable; unlinked rows stay unknown with distinct reason | Lane stays `unknown/no_production_plan_link` |
| D2-B | Personnel assignment contract (Proposal B) | **Approve:** SBAIO nullable organization/machine/role on schedule assignments, consumed read-only as *recorded assignments* | People lane reports recorded assignments (never presence/certification) | Lane stays `unknown` |
| D7 | F3 manifest realignment timing | **Defer until scheduled:** staged contract-generation qualification (snapshot → align → regenerate/diff → rollback) | Manifest classification matches module directories with qualified generated contracts | Registry drift persists (cosmetic; runtime unaffected) |

## Authorization check per item

- **Already covered by recorded authority (implemented):** F1 QRCode
  ledger delegation; F2 Procurement read contract + absence guards;
  F7 catalog read slice for QRCode product lists (Pass 205, admin-gated
  routes, semantics unchanged); all Pass 186–199 Work Entry/processing
  corrections.
- **Not covered — require the decisions above:** T2/D1 SBAIO submission
  routing, D2-A assembly capture, D2-B personnel columns, T4
  receipt→stock posting, T5 required delay anchor, D7 manifest
  realignment, any shared Accounting/Catalog extraction (T1/T3).
- **Separate environment dependency:** authenticated mutation-browser
  acceptance (needs an authorized mutate-capable test account/environment;
  none exists today and none was created).

## Impact summary

Approving T2 + D2 unblocks the two operator-visible unknowns (SBAIO
records of account; assembly/personnel impact lanes). T1/T3 are
timing choices with no current functional gap. T4/T5 are product
workflow choices. Everything else above is already implemented or
guarded; the architecture remains operable with Manufacturing, SBAIO,
Hospitality, and Procurement independent throughout.
