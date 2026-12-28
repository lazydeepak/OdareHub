# OH-AUTO3-011 — Independent Operational Workflow Selection

**Date:** 2026-10-24  
**Repository:** `/Users/lazydeepak/dev/OdareHub`  
**Mode:** Read-only repository assessment  
**Status:** Assessment complete; no implementation-ready business milestone found

## 1. Scope and baseline

This assessment was performed after Planner authorization for milestone
selection only. It did not modify application code, schema, SQL, database state,
routes, runtime configuration, browser/HTTP state, activation, deployment,
commits, pushes, or Auto 1/2 assignments.

Repository reconciliation:

- `HEAD`: `cf71cdb66612fa2e5549de2ef51a3735fb521629`
- branch: `main`
- `origin/main`: same commit as `HEAD`
- existing modified files and untracked artifacts were preserved, including
  lifecycle logs, the Procurement backup, PHPUnit cache, and prior Auto 3
  architecture packages;
- OH-ORG-001 and the SBAIO identity/Leave/Timecard boundary were not reopened.

The assessment also excludes completed or already assigned work: Manufacturing
Parts search/filter, Manufacturing machine filters, Procurement request-queue
filters, SBAIO Customers create/list, Hospitality reservation/front-desk/
housekeeping operator foundations, and the Shell worker/task foundation.

## 2. Evidence baseline

The current source supports these conclusions:

1. **Hospitality housekeeping is not an unimplemented operator action.**
   `apps/Hospitality/Controllers/OperatorActions.php` already performs the
   existing `hospitality.manage` and CSRF checks, normalizes `room_id`, and
   delegates to `HousekeepingService::updateStatus()`. The jailed Shell POST
   route and operator form are present and covered by existing focused probes.
   The service is intentionally current-status-only and explicitly has no
   history/work-order workflow.
2. **Manufacturing processing already has bounded operator mutations.**
   `ProcessingOperationService` contains scoped assembly/QC authorization and
   progress/status operations. Expanding this into a broader execution or QC
   workboard requires a new module-specific contract, not a filter-only change.
3. **Manufacturing dispatch has substantial lifecycle code but remains unsafe
   as an independent next slice.** `DispatchWorkflow` contains status
   transitions and transition-history concepts, but also performs runtime schema
   ensuring and depends on unresolved record-scope, transaction, audit, and
   acceptance boundaries recorded by Auto 2.
4. **Procurement mutation surfaces already exist but are explicitly deferred.**
   The routes and `ProcurementOverviewService` include approval, cancellation,
   order, and receipt operations. Re-selecting them would reopen Auto 2 work
   without the required new authorization, rollback, inventory-linkage, and
   acceptance decision.
5. **SBAIO Leave remains identity-dependent.** The current SBAIO records state
   that authenticated users do not map authoritatively to exactly one Staff
   record, and OH-ORG-001 has not established organization membership or
   enforcement authority. Leave self-service therefore cannot safely bind a
   requester or scope records.

## 3. Ranked candidate matrix

Scores are qualitative and comparative. “Ready” means the existing repository
already proves ownership, record scope, lifecycle/transaction authority, and a
database-free verification seam. Ranking does not authorize implementation.

| Rank | Candidate | Business value / missing capability | Owner and evidence | Readiness blockers | Verification feasibility | Verdict |
|---:|---|---|---|---|---|---|
| 1 | SBAIO leave self-service request and own-status view | High; employees cannot safely submit or inspect their own requests | SBAIO Leave; `docs/architecture/oh-auto3-002-sbaio-staff-identity-leave-authorization-contract-2026-10-22.md` | Canonical organization identity, user↔Staff binding, inactive/duplicate handling, lifecycle and audit authority | Static/fixture proof is feasible after the contract; runtime acceptance remains separately gated | **Blocked; highest-value prerequisite** |
| 2 | Manufacturing dispatch operator lifecycle | Very high; dispatch is a core execution handoff | Manufacturing DispatchEntries; `DispatchWorkflow.php`, Auto 2 dispatch gap records | Record scope, transition authority, transaction ordering, audit contract, runtime DDL/schema ownership, acceptance | Offline static proof possible, but cannot prove the missing runtime contracts | **Blocked** |
| 3 | Procurement receiving and PO handoff | High; closes request→PO→receipt continuity | Procurement; existing routes and `ProcurementOverviewService` | Explicitly deferred mutation family, PO/receipt scope, inventory linkage, rollback and audit | Existing static probes are useful, but implementation would reopen deferred Auto 2 work | **Deferred / excluded** |
| 4 | Inventory location, warehouse, transfer, and cycle-count workflow | Very high; material control is a major product gap | Inventory ownership is unresolved between Manufacturing Material Management and a possible first-class owner | Canonical owner, location model, migration/schema, scope, reconciliation semantics | Contract assessment is feasible; implementation is not narrow or ready | **Blocked prerequisite work** |
| 5 | Manufacturing assembly/QC execution completion workboard | High; operators need actionable execution beyond current projections | Manufacturing Processing/QC/Assembly | Existing actions are partial; broader queue needs module maturity, record scope, status/audit semantics, and owner acceptance | Fixture proof possible only after a bounded execution contract | **Blocked** |
| 6 | Hospitality reservation modification/extension | High; real operational need after reservation foundation | Hospitality Reservations/FrontDesk | Overlap locks, lifecycle rules, ownership, audit, and separate acceptance decision | High-risk runtime/concurrency proof required | **Blocked; new decision required** |
| 7 | Hospitality housekeeping history/work orders | Medium-high; current status is not a work-order/history system | Hospitality Housekeeping; service explicitly says current-status-only | New schema and lifecycle contract; assignment semantics and audit/history ownership | Static proof alone cannot establish persistence integrity | **Not implementation-ready** |
| 8 | SBAIO Tasks lifecycle and assignment hardening | Medium; current task screen is create/recent-list only | SBAIO Tasks; `TasksService.php` and `TasksController.php` | Browser-supplied related staff, free-form status/owner fields, no finite lifecycle or record scope | Would require a new authorization/lifecycle contract; not a safe incremental slice | **Blocked** |

Completed filter/search work was intentionally not ranked as a new candidate.
The existing Parts search/filter, machine filters, and Procurement queue filters
must not be duplicated under a new identifier.

## 4. Selection decision

**No candidate is implementation-ready.** Selecting Leave would violate the
current OH-ORG-001 and SBAIO identity boundary; selecting dispatch, receiving,
reservation modification, inventory, or housekeeping expansion would invent or
reopen unresolved lifecycle/schema/transaction authority; selecting Tasks
would turn an under-specified surface into a new workflow without record scope.

### Precisely bounded prerequisite recommendation

Advance exactly one prerequisite milestone:

> **OH-AUTO3-011-PRE — Canonical organization and user-to-Staff authority
> decision for SBAIO self-service**

This is a contract-resolution milestone, not implementation authorization. It
must decide and record, with Platform, ACL, organization/data-governance, and
SBAIO owner approval:

1. the canonical organization identity and membership relation;
2. the authoritative mapping from authenticated `users.id` to exactly one
   active `sbaio_staff.id`, or the explicit fail-closed denial state;
3. behavior for missing, duplicate, revoked, inactive, stale, and
   cross-organization bindings;
4. the owner of enforcement at route, query, write, approval, and Timecard
   integration boundaries; and
5. whether existing Leave rows can be used without migration, or require a
   separately approved schema/reconciliation decision.

### Explicitly excluded from the prerequisite

- no identity-binding table or migration;
- no Leave UI, read, create, approval, cancellation, or status write;
- no Staff/Leave provider restoration;
- no Timecard behavior change;
- no organization identifier inference from `org_companies.id`;
- no reopening of the OH-AUTO2 database incident;
- no Core, Shell, Studio, shared Parties, browser, database, or deployment
  operation.

## 5. Future implementation gate

Only after `OH-AUTO3-011-PRE` is approved should a new implementation milestone
be reserved for the bounded Leave self-service slice described in the earlier
assessment. Its first implementation stage must remain identity-only and must
prove exact self-record binding before any Leave form or write is enabled.

The Auto 3 development cycle remains open. This report does not authorize code,
schema, route, database, browser, activation, deployment, commit, or push work.

## 6. Source references

- `docs/CURRENT.md`
- `docs/active/oh-auto2-assignment-registry.md`
- `docs/architecture/oh-auto3-001-product-readiness-functional-gap-audit-2026-10-22.md`
- `docs/architecture/oh-auto3-005-next-functional-milestone-selection-2026-10-22.md`
- `docs/architecture/oh-auto3-006-sbaio-identity-foundation-dependency-resolution-2026-10-24.md`
- `engineering/SBAIO/work.md`
- `engineering/SBAIO/decisions.md`
- `engineering/Platform/work.md`
- `engineering/Platform/decisions.md`
- `engineering/Manufacturing/work.md`
- `engineering/Manufacturing/decisions.md`
- `engineering/Hospitality/work.md`
- `engineering/Hospitality/decisions.md`
- `engineering/Procurement/work.md`
- `engineering/Procurement/decisions.md`
