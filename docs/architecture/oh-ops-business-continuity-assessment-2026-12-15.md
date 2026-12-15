# OH-OPS-BUSINESS-CONTINUITY-01 — Assessment and Recommended Next Assignment

**Date:** 2026-12-15
**Status:** Assessment complete; implementation pending Planner–Worker
agreement. Builds on `oh-ops-domain-reconciliation-2026-12-15.md` and
`oh-ops-workspace-integration-assessment-2026-12-15.md` without
repeating them.

## 1. Candidate A — Manufacturing demand → Procurement request continuity (recommended)

**Operational problem.** Manufacturing generates procurement demands
(`mfg_procurement_demands`, via `UpstreamSupplyGenerationService`) and
Procurement can intake them into purchase requests with exact source
attribution (`source_app='manufacturing'`,
`source_ref_id=<demand id>`). Today the administrative Demand
Workspace shows only aggregate procurement-demand counts; an
authorized user cannot see, per demand, whether a request exists,
its reference/status, or whether its organization agrees with the
demand Product's organization. The confined demand focus is a
parts-shortfall snapshot at a different grain and cannot claim
per-demand linkage.

**Existing functionality.** Demand generation + intake mutation
(Procurement-owned, organization-stamped, idempotent by source ref);
Procurement report/trace with exact request→PO→receipt relationships;
Manufacturing demand dashboard aggregates.

**Missing capability (read-only).** A bounded per-demand listing on
the existing administrative Demand Workspace showing, per recent
procurement demand: Product, required quantity/date, demand status,
and exact linked-request evidence — `linked_exact` (request exists
and its organization equals the Product's organization),
`linked_incomplete` (a request exists but organization parity fails
or is absent), or `not_intaken` (no request references the demand).

**Authority.** Disclosure of linked request evidence only when the
actor additionally passes the Procurement read contract for that
request's organization (`procurement.view` + membership proven
through the existing `ProcurementOrganizationScope` with the
authenticated-user provider). Otherwise the row shows an explicit
unavailable/not-authorized state without the reference. This does
not touch Decision E (intake mutation parity remains pending) and
does not infer demand ownership: linkage claims require persisted
source attribution **and** Product-organization parity.

**Smallest method.** Manufacturing-owned read projection in
`DemandDashboardController` (bounded 25-demand preview, deterministic
order, explicit truncation note), LEFT JOIN to the intake request by
source attribution + parity classification in PHP, membership gate
per linked organization via the existing Procurement scope adapter
(reused read-only; no Manufacturing-side membership logic). No new
route, table, or cross-domain engine. Confined demand focus is
explicitly out of scope for this increment (snapshot grain mismatch;
revisit only with a per-demand confined projection).

**Risks.** Cross-application read disclosure (mitigated by per-link
membership gate + parity classification); stale aggregates (preview
labeled bounded); Decision E confusion (read linkage never claims
intake authority). **Verification:** DB-free probes for classification
and gating logic, DemandDashboard regression, architecture gates.

## 2. Candidate B — Manufacturing assembly/processing continuity (not selected)

Assembly execution entries, processing lanes, and their actions exist
and are scoped; no concrete missing interaction was demonstrated
beyond completed cycles. Assembly completion evidence is demand-grain
by existing design. No independently eligible gap found.

## 3. Candidate C — SBAIO non-personnel capabilities (not selected)

Sales/Expenses/Customers/Notices/Tasks modules exist, but SBAIO work
records establish a containment-first posture after the
OH-AUTO2-105 incident series, with sensitive surfaces suppressed and
personnel/data-exchange authority explicitly gated. No non-personnel
capability was found with a proven independent authorization contract
sufficient to select sight-unseen; any SBAIO increment needs its own
focused authority assessment first. Not recommended next.

## 4. Candidate D — Administrative workflow interruptions (not selected)

Retired broad Procurement admin lists are Decision A territory
(pending Owner decision); no other administrative interruption with
established authority was demonstrated. Do not reinterpret the broad
contract silently.

## 5. Recommendation

Adopt **Candidate A** as OH-OPS-BUSINESS-CONTINUITY-01 implementation:
bounded, read-only, exact demand→request continuity on the existing
administrative Demand Workspace, under existing Manufacturing +
Procurement read authorities, with Decision E untouched. Expected
benefit: planners can finally follow a generated demand into its
purchasing outcome (or its absence/inconsistency) without manual
cross-application searching — the first concrete Manufacturing↔
Procurement operational link delivered since the cross-domain cycles.
