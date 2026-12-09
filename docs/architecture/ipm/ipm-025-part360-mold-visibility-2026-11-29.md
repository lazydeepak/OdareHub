# IPM-025 Organization-Scoped Part 360 Mold Visibility

**Date:** 2026-11-29
**Verdict:** **PASS for the inactive internal scoped projection only.**

## Existing Disclosure Paths

The live admin Part 360 route and `/products/360` compatibility route still
call `Part360Service::build($id)`. Its existing `molds()` query is
`WHERE product_id = ?` and is not organization-scoped. The operator
`OperatorPartDetailContributionService` calls `buildReadOnly($productId)`,
which also includes that existing mold projection after operator part-scope
admission. These paths were deliberately not changed: activating them would
choose unresolved legacy NULL-owned visibility and broader Part 360 secondary
dataset policy.

## Implementation

Added Products-owned
`PartMoldScopedReadService` with two internal read methods:

- `listForProduct($productId, ?OrganizationMembershipContext)`
- `findForProduct($productId, $moldId, ?OrganizationMembershipContext)`

Both methods fail closed for missing/malformed context and database errors.
Both use parameterized SQL with:

- `m.product_id = p.id` and the requested Product identity;
- `m.organization_id = ?`;
- `p.organization_id = ?`;
- `p.organization_id = m.organization_id`;
- an `INNER JOIN`, so NULL-owned molds cannot enter the projection.

The canonical identity method additionally requires the exact mold ID and
Product ID. No raw organization-ID API, resolver duplicate, global fetch,
post-query filtering, count fallback, or Part 360 rendering integration was
added.

## Acceptance

- Static scoped-projection contract: **18/18**
- Disposable MySQL scoped-read acceptance: **14/14**
- Same-organization owned mold returned with Product identity
- Cross-organization Product, mold, and mismatched Product/mold selections
  returned no rows
- NULL-owned mold excluded from lookup, list, and count
- Missing, malformed, and unauthorized/stale organization context returned no
  disclosure
- Disposable cleanup passed and installed MySQL service was preserved

## Owner Decision: Legacy NULL-Owned Molds

The scoped projection must exclude `organization_id IS NULL`; this is an
authorization boundary, not a disposition decision. The owner must choose one
of the following before live Part 360 integration:

1. **Remain hidden (recommended default):** safest fail-closed behavior;
   legacy molds remain operationally present but unavailable to scoped reads.
   Consequence: historical Part 360 mold panels may appear incomplete until
   ownership is resolved.
2. **Controlled attribution:** an owner-approved administrative process maps
   each legacy mold to an organization using independently authoritative
   evidence, with audit and conflict handling. No automatic inference or
   backfill is authorized by this milestone.
3. **Explicit quarantine/retirement:** owner-approved review removes or
   retires unresolved molds under a separately defined preservation and audit
   policy. No deletion or remediation was performed here.

Until a decision and evidence contract exist, no fallback may expose legacy
NULL-owned rows and no scoped projection may be wired into live Part 360.

## Activation Readiness

**NOT READY.** The next smallest implementation step is an owner-approved
context delivery and projection integration at the Part 360 mold panel only,
after the NULL-owned policy and the remaining Part 360 secondary-dataset
authorization matrix are approved. Runtime mold ownership enforcement remains
literal `return false`; revision mutation remains inactive.
