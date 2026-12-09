# IPM-038A Production Monitoring Integrity Review

**Date:** 2026-12-02  
**Branch:** `ipm`  
**Baseline reviewed:** `da917c548387cf3906eceb21ce30172dc6f2b82e`  
**Verdict:** **PARTIAL — demonstrated projection defect corrected; qualification blocked**

## 1. Review scope and starting state

The review continued from the committed IPM-038 implementation and checked the
approved MON-01–MON-03, IDEM-01–IDEM-02, LIFE-01–LIFE-02, PLAN-01, DEFER, and
bounded IPM-038 decisions. `HEAD == origin/ipm` at the start, the working tree
was clean, and no database, SQL, deployment, activation, branch, or worktree
operation was performed.

## 2. Requirements coverage

### Delivered and reverified

- linked submissions require explicit organization-scoped identity;
- server-derived fingerprinting, same-organization replay, conflict rejection,
  and unique-key race recovery;
- transaction-bound plan lock/admission and entry/ledger atomicity at source
  level;
- organization admission through the existing membership resolver;
- NULL-owned/unselected organization confinement;
- Posted-only official quantity projections;
- existing index, queue, report, and export extension;
- planning-reference-only labeling and disabled release/material/machine/staff
  authority;
- legacy nullable migration compatibility and no historical backfill;
- localized monitoring and incomplete-data presentation.

### Incomplete or qualification-dependent

- real MySQL migration/replay, unique-key race, rollback, lost-response retry,
  plan-status race, and ledger atomicity qualification;
- authenticated HTTP, browser, responsive, accessibility, and live export
  acceptance;
- persisted cross-organization and NULL-owned fixture isolation;
- historical cancellation/deletion/correction semantics beyond the existing
  live-row and audit behavior;
- pagination-independent database totals under actual data.

### Deferred or explicitly unavailable

Production release, correction/tombstone lifecycle, material/inventory,
machine-performance, staffing/operator, scheduling, procurement, reservation,
cross-organization oversight, and IPM-039 behavior remain unavailable.

## 3. Second-pass finding

**Severity: High for monitoring integrity; corrected.**

The organization monitoring and queue SQL used `COALESCE(SUM(...), 0)` for
Posted quantities. If any included Posted row had a missing produced, good, or
rejected quantity, the aggregate could expose a false zero while only an
incomplete count disclosed the problem. This violated the approved rule that
incomplete Posted quantities remain explicitly incomplete.

The correction:

- returns `NULL`/unavailable for aggregate Posted quantities when any included
  Posted row is incomplete;
- preserves database DECIMAL sums as bounded decimal text at the monitoring
  boundary rather than rounding through PHP floats;
- carries `incomplete_entry_count` through the Production Queue;
- suppresses progress, remaining, and produced totals when queue quantities are
  incomplete;
- renders localized incomplete states in index, report, and queue surfaces.

No policy, schema, authorization, lifecycle, or Core behavior was added.

## 4. Integrity assessment

### Organization isolation

ProductionEntries index, monitoring summary, target projections, report, and
export resolve the requested organization through `ProductOrganizationScope`
and require matching opaque membership context. Invalid or absent context
excludes linked rows/plans; legacy unlinked compatibility remains bounded.
Queue joins linked actuals on both plan and organization identity. No
cross-organization oversight path was added.

### Submission identity and transactions

The source review confirms identity normalization, fingerprint inclusion of the
linked plan/organization and submitted execution payload, locked replay lookup,
conflict rejection, same-transaction insertion, and duplicate-key recovery.
The generated form identity is carried through validation failure retries.
Distinct identities remain available for legitimate repeated production.
Deletion removes the live identity with the existing entry; replay after a
permitted deletion therefore creates a new record, consistent with the current
hard-delete model and without inventing tombstone semantics.

Real transaction, lock-order, rollback, concurrent conflict, and
lost-response behavior remain unqualified until disposable attestation exists.

### Achievement and lifecycle

IPM-linked achievement consumers filter to `Posted`. Draft/Open/Cancelled rows
are excluded from official achievement. Existing edit/delete behavior and
audit/ledger synchronization remain unchanged; no new cancellation or
correction history claim is made. Planning references remain explicitly
`planning_reference` and are not presented as production release.

### Metrics

The pure reporting projection covers planned quantity, recorded quantities,
remaining target, overrun, yield, duration, entry count, and unresolved
machine/staff/material/release states. Exact cent arithmetic is covered by
the database-free probe for pure Posted aggregation. Organization SQL targets
and summaries now preserve DECIMAL results and incomplete states. Zero-entry,
zero-denominator, missing-value, and overrun behavior remain explicit.
Machine/date filters and Product/plan/entry dimensions are bounded to existing
surfaces; no shift, operator, quality, material, or performance metric is
claimed.

## 5. Fresh verification

- IPM-038A focused contract: **38/38**
- IPM-037B regression: **53/53**
- PHP lint: **PASS** for all changed PHP files
- `git diff --check`: **PASS**
- Architecture gates: pending final run after this documentation update
- Deletion-family gates: pending final run
- Read-only deployment readiness: pending final run
- Disposable MySQL qualification: **NOT RUN / BLOCKED**, before bootstrap and
  SQL, because owner-controlled `OH_IPM_*` attestation is unavailable
- Authenticated HTTP/browser acceptance: **NOT RUN / environment-bound**

## 6. Consolidated qualification preparation

The existing governed entry point remains the only permitted path:

```text
OH_TEST_ONLY=ipm-consolidated \
bash scripts/testing/run_business_integrity_regression.sh
```

Before execution, the owner must authorize a fresh runner-owned source root,
loopback-only temporary InnoDB instance, unique test database/user, process,
socket, datadir, configuration, and source-root attestation. The disposable
matrix must apply and replay IPM-034–038 forward migrations, preserve
historical NULL-owned rows, and cover:

1. migration ordering/replay and nullable legacy preservation;
2. organization membership admission, cross-organization denial, and
   NULL-owned exclusion across queue/index/report/export;
3. linked plan lock/status race and entry/ledger rollback;
4. identity generation, identical replay, conflict, cross-organization reuse,
   unique-key race, lost-response retry, and distinct legitimate identities;
5. Posted-only aggregation, incomplete quantities, zero denominators, exact
   DECIMAL totals, overrun, yield, duration, and pagination-independent totals;
6. permitted edit/delete with existing audit/ledger behavior and no
   retroactive attribution;
7. cleanup, installed-service preservation, and complete runner-owned resource
   disposal.

No qualification result is claimed by this preparation list.

## 7. Next eligible milestone

The next bounded milestone is a **Quality Control traceability read-model
assessment**. It should inventory and, if separately approved, reuse existing
inspection, rejection classification, defect, traceability, and
corrective-action capabilities. It must first resolve organization ownership,
record visibility, Posted/correction semantics, audit linkage, and export
authority. It must not implement IPM-039, release, inventory, staffing, or a
new correction lifecycle.

## 8. Changed files in this review

- `apps/Manufacturing/Services/QueueBoardService.php`
- `apps/Manufacturing/modules/ProductionPlans/Resources/lang/{en,ja,ne}.php`
- `apps/Manufacturing/modules/ProductionEntries/Resources/lang/{en,ja,ne}.php`
- `apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryMonitoringService.php`
- `apps/Manufacturing/modules/ProductionEntries/Tests/probe_ipm038_contract.php`
- `apps/Manufacturing/modules/ProductionEntries/Views/{index,report}.php`
- `apps/Manufacturing/modules/ProductionPlans/Views/queue.php`
- workspace/documentation records updated with this closeout
