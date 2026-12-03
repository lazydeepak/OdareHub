# IPM-040 QC Traceability Foundation Closeout

**Date:** 2026-12-03  
**Branch:** `ipm`  
**Baseline reviewed:** `ab4a68d`  
**Verdict:** **PARTIAL — bounded source foundation implemented; qualification blocked**

## 1. Scope

IPM-040 implements the approved QC-LINK-03, QC-ORG-01, QC-VIS-02,
QC-STATE-04, QC-HIST-01, QC-LEGACY-01, QC-METRIC-05, QC-AUDIT-08, and
QC-EXPORT-09 decisions. The slice adds exact QCEntry-to-ProductionEntry
identity, organization admission through the existing membership context,
historical attribution through the immutable ProductionEntry → ProductionPlan
snapshot chain, and a bounded read-only projection.

QCPlans/QCEntries remain inspection planning and quality-decision authorities.
ProductionEntries remains recorded-execution authority, ProductionPlans remains
planning authority, and InjectionMolding remains mold/revision authority.

## 2. Delivered

- Added nullable `qc_entries.production_entry_id` and an index through
  `003_ipm040_execution_linkage.sql`; existing rows remain NULL-linked with no
  historical backfill.
- Declared the additive field in the QC entity definition.
- Added `QcTraceabilityService` for:
  - exact execution admission;
  - Product, plan, organization, mold/revision, contract, and snapshot parity;
  - immutable linked identity checks;
  - organization-scoped exact-link reads;
  - explicit `approved`/`not_final` lifecycle state;
  - explicit `attributed`/`incomplete_snapshot_chain` historical state;
  - incomplete production-quantity disclosure.
- Integrated canonical QC create/update paths without changing direct legacy
  writers. Legacy/unlinked records remain un-attributed and cannot receive
  retroactive IPM identity during update.
- Preserved exact linkage through the existing QC form retry/edit path using
  hidden context only; no route or new UI surface was added.
- Preserved existing QC workflow, audit, failed-quantity ledger, coverage, and
  handoff behavior.

## 3. Second-pass review

The independent second pass found and corrected one concrete source defect:
the initial create/update patch placed plan-preservation logic in the create
path and referenced `$link` before resolution. The corrected implementation:

- resolves the link before create insertion;
- uses the admitted plan identity for linked creation;
- preserves the persisted plan identity on linked update;
- rejects changed execution or plan identity;
- rejects malformed positive identifiers before admission.

No database, SQL execution, migration replay, authenticated HTTP, browser,
deployment, activation, branch, or worktree operation occurred during the
review.

## 4. Integrity boundaries

### Organization

Linked admission resolves the selected organization through the existing
`ProductOrganizationScope` and `AuthenticatedOrganizationContextResolver`.
The submitted organization is selection input only; membership remains the
authoritative evidence. The admission query then requires matching persisted
ProductionEntry and ProductionPlan organization identity.

### Exact linkage

The read model joins `qc_entries.production_entry_id` directly to
`production_entries.id` and requires QC Product and plan identity parity.
Product/date/quantity inference is not used.

### Historical attribution

Admission requires complete, matching non-empty mold/revision identity,
contract version, engineering snapshot, assumptions snapshot, and calculation
snapshot on both execution and plan. Reads expose an explicit incomplete state
instead of substituting current mold/revision data.

### Quantities and metrics

The projection exposes checked/pass/fail QC quantities and recorded production
quantities as descriptive evidence. It does not derive yield, defect, scrap,
disposition, lot/batch, CAPA, production-quality rate, release, inventory,
staffing, or production-control semantics.

## 5. Fresh verification

- IPM-040 source-contract probe: **25/25**
- PHP lint: **PASS** for changed PHP files
- `git diff --check`: **PASS**
- Migration-debt regression gate: **PASS**
- Core lock, business-app/module contracts, operator confinement: **PASS**
- Architecture gates: **pending final rerun after documentation closeout**
- Deletion-family gates: **PASS (28/28)**
- Read-only deployment readiness: **pending final rerun after documentation closeout**
- Disposable MySQL migration/transaction/concurrency qualification:
  **NOT RUN / BLOCKED** before bootstrap and SQL because valid owner-controlled
  `OH_IPM_*` attestation is unavailable
- Authenticated HTTP/browser acceptance: **NOT RUN / environment-bound**

## 6. Deferred scope

No new route, report, export, dashboard, widget, permission, duplicate QC
subsystem, generic authorization framework, Core change, IPM-041 behavior,
historical backfill, defect/disposition/lot/batch/CAPA model, release,
inventory, staffing, or production-control capability was added.

## 7. Qualification plan

After owner-controlled `OH_IPM_*` attestation, the governed disposable path
must cover migration replay and legacy NULL preservation, linked admission and
rollback, organization membership and cross-organization denial, immutable
link/update behavior, snapshot mismatch/incompleteness, lifecycle states,
quantity disclosure, direct legacy-writer compatibility, cleanup, and
runner-owned resource disposal.

No qualification result is claimed by this source-only closeout.
