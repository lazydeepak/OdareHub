# IPM-036A ProductionPlans Second-Pass Review and Closeout

**Date:** 2026-12-01
**Branch:** `ipm`
**Verdict:** **PASS — bounded implementation verified; disposable qualification
remains BLOCKED**

## Review completion

The second pass independently rechecked revision admission, organization
isolation, exact identity pinning, snapshot integrity, legacy compatibility,
migration shape, controller forwarding, approval semantics, and runtime
activation. Database qualification was not repeated because owner-controlled
`OH_IPM_*` attestation remains unavailable.

## Finding and correction

One concrete integrity gap was found: a pinned plan could change `product_id`
or `planned_qty` through the existing generic update path while retaining the
original IPM-035 calculation snapshot.

The correction makes pinned Product identity and planned good-part target
immutable, and loads the authoritative original row when an update caller does
not provide one. Existing identity, release-evidence, contract, and snapshot
fields remain immutable. No other second-pass production defect was found.

## Verified lifecycle boundary

1. `MoldRevisionMutationService::releaseDraft()` remains the sole revision
   release/supersession authority.
2. Existing `ProductionPlanService::create()` is the only IPM-036 admission
   boundary.
3. Admission is opt-in; ordinary plans retain existing creation behavior.
4. Admission requires authenticated organization membership, exact mold and
   revision identities, Product parity, released status, release timestamp,
   and release actor evidence.
5. Exact engineering values, assumptions, and the IPM-035 result are stored
   as immutable snapshots before persistence.
6. Existing `approve` remains a generic planning transition to `InProgress`;
   it is not production-order release and does not release revisions.

## Supersession and reproducibility

Pinned plans do not re-read the current released revision during approval,
status transition, reporting, or execution paths. A later revision may
supersede the source revision without rewriting the plan's release-time
engineering or calculation snapshots.

## Organization and legacy compatibility

- The canonical revision read seam requires opaque organization membership
  evidence and applies organization predicates.
- Product, mold, revision, and organization identities must agree.
- The forward migration is nullable and contains no backfill or destructive
  historical alteration.
- Legacy plans remain valid with NULL IPM ownership/pin fields.
- Material authority, inventory, machine availability, staffing, scheduling,
  allocation, procurement, and operational readiness remain unresolved.

## Verification evidence

- IPM-036 pure integration probe: **25/25**
- IPM-036A independent second-pass probe: **39/39**
- IPM-035 regression: **111/111**
- IPM-034 regression: **44/44**
- Architecture gates: **PASS**
- Deletion-family gates: **28/28 PASS**
- Deployment readiness: **PASS** in read-only verify mode
- PHP lint and `git diff --check`: **PASS**
- Runtime mold activation: literal `false`
- Installed/production database access: **none**
- Disposable qualification: **not run; blocked before bootstrap/SQL without
  valid owner-controlled attestation**

## Required owner decisions

No new owner decision is required for this bounded closeout. Material-master
ownership, inventory, machine availability/compatibility, staffing,
scheduling, allocation, procurement, production release, and IPM-037
activation remain deferred.

## Recommendation

Close IPM-036A as the verified bounded implementation baseline. Do not
initiate IPM-037 until missing qualification attestation and the operational
release/resource contracts are separately approved.
