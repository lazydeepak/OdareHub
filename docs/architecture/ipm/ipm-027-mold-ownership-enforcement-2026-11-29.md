# IPM-027 Mold Ownership Enforcement and Activation Readiness

**Date:** 2026-11-29  
**Verdict:** **PASS for source correction and owner-authorized disposable
acceptance; production activation is READY WITH CONDITIONS.**

## Starting State and Finding

The branch started clean at `28ef3c1`, with IPM-026 integrated and
`ProductMoldMutationAdmission::isRuntimeActivationEnabled()` still a literal
`return false`.

The audit found a read/write inconsistency: while the gate was false,
`ProductsController::createMold()` could use the legacy insert shape without
`organization_id`, and `deleteMold()` retained an unscoped `id`-only fallback.
A mold created through that path could immediately disappear from the
organization-scoped Part 360 projection, and ordinary deletion could bypass
organization ownership.

## Source Correction

- Creation now fails closed while runtime enforcement is disabled.
- Deletion now fails closed while runtime enforcement is disabled.
- The active creation branch always admits a validated
  `OrganizationMembershipContext` and inserts its derived organization ID.
- Creation always uses the existing transaction, exactly-one-affected-row,
  commit, and rollback checks.
- Deletion always locks the canonical `(mold_id, product_id)` row before
  admission, requires the existing ownership admission, deletes with
  organization equality, and validates exactly one affected row.
- The old unscoped delete fallback and unowned legacy insert fallback are
  absent.
- No revision mutation or runtime activation was added.

The committed activation gate remains disabled. The disposable probe applies
only an exact child-process source overlay from `false` to `true`, restores it
with a shutdown cleanup handler, and verifies the committed source remains
disabled afterward.

## Acceptance Evidence

- IPM-023 authenticated disposable end-to-end acceptance: **32/32**
- IPM-014 admission boundary: **40/40**
- IPM-015 mutation admission: **36/36**
- IPM-016 organization-context delivery: **29/29**
- IPM-017 transaction safety: **17/17**
- IPM-018 revision organization consistency: **22/22**
- IPM-019 revision read service: **20/20**
- IPM-020 consolidated qualification contract: **28/28**
- IPM-025 Part 360 scoped projection: **21/21**
- IPM-010 Part 360 contract: **24/24**
- Product detail boundary: **20/20**
- Operator parts scope: **14/14**
- Part 360 read-only regression: **9/9**
- IPM-023 regression suite: **4/4 suites**, controller acceptance **32/32**

The authenticated sequence covered:

- disabled-gate create and delete denial;
- test-overlay active canonical and compatibility creation;
- organization ownership derived from membership context;
- same-organization Part 360 visibility;
- cross-organization and `NULL`-owned exclusion;
- missing and invalid organization context;
- CSRF, authentication, assignment, and app-permission denial;
- canonical and compatibility deletion;
- cross-organization, NULL-owned, and product/mold mismatch preservation;
- rollback and exactly-one affected-row checks; and
- concurrent canonical/compatibility deletion with one-success semantics under
  row locking.

The runner-owned disposable database and source root were cleaned up, and the
installed service was preserved. No installed or production database was
accessed.

## Release Coupling

IPM-026 and the eventual active mutation enforcement must be released as one
coordinated operational sequence. The IPM-026 read integration must not be
deployed separately from the fail-closed inactive mutation correction if the
target application can otherwise execute the old unowned insert or unscoped
delete behavior. This commit intentionally leaves activation disabled; a
separate owner-authorized activation change is required after target evidence
is collected.

## Deployment and Rollback Conditions

Before activation in any target environment, the owner must authorize and
record:

1. Runner-owned disposable qualification of Products Migration 016 through
   the existing migration ledger, including idempotent replay.
2. Target-schema evidence for `part_molds.organization_id`, its index,
   restrictive foreign key, nullability, and the relevant revision foreign
   keys.
3. A read-only inventory of `part_molds` grouped by organization and NULL
   ownership, plus dependent revision/relationship counts. This inventory must
   not infer or assign legacy ownership.
4. Application compatibility evidence showing the deployed IPM-026/IPM-027
   code sees the qualified schema and preserves the existing route, ACL,
   CSRF, assignment, and secondary-dataset contracts.
5. A separately approved change to enable the runtime gate, followed by the
   authenticated acceptance sequence in the target environment.

Rollback can revert application code before any legacy-data operation, but it
cannot safely restore ownership semantics after an unauthorized attribution or
deletion. No automatic legacy backfill, transfer, quarantine, or deletion is
defined here. Restrictive foreign keys may prevent deletion of molds with
dependent revisions; those records require an owner-approved lifecycle
decision, not a rollback shortcut. Existing owned rows created after
activation must be retained or handled through an explicitly approved
compensating operation.

## Final Readiness

**READY WITH CONDITIONS for separately authorized production activation.**

The source correction is complete and disposable behavior is qualified.
Production activation remains blocked until target-schema/migration evidence,
legacy NULL-owned impact evidence, deployment ordering, rollback ownership,
and an explicit activation authorization are recorded. The committed runtime
gate is `false`, revision workflows remain inactive, and all application and
production databases remain untouched.
