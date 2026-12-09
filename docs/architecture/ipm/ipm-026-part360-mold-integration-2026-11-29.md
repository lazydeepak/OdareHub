# IPM-026 Part 360 Organization-Scoped Mold Integration

**Date:** 2026-11-29  
**Verdict:** **PASS for authenticated disposable integration; production
activation remains unauthorized.**

## Scope

The existing admin and operator Part 360 flows now resolve an explicit
organization selection through `ProductOrganizationScope`. Only the mold
projection is replaced with `PartMoldScopedReadService`; Product, demand,
production, QC, dispatch, machine, material, responsibility, and other
secondary projections retain their existing ownership boundaries.

Missing, malformed, unauthorized, or stale organization evidence produces an
unavailable mold state. It is never treated as a successful empty mold result.
Cross-organization and `NULL`-owned molds remain hidden. Mold counts, fit
summaries, mold selectors, and mold actions are suppressed when scoped
visibility is unavailable.

The operator Part 360 contribution uses the same scoped service entry point
after its existing authorized-part resolution. It does not add a second
organization resolver or expose mold data through the operator payload.

## Safety Boundaries

- `OrganizationMembershipContext` is the only accepted mold-read authority.
- `PartMoldScopedReadService` remains the sole SQL projection boundary.
- Existing routes, ACL admission, CSRF checks, and compatibility aliases are
  preserved.
- Mold mutation activation remains literal `return false`.
- Revision routes and mutation workflows remain inactive.
- No legacy ownership attribution, backfill, transfer, deletion, remediation,
  installed database, production database, deployment, or activation occurred.

## Acceptance

- IPM-026 authenticated disposable admin/controller acceptance: **27/27**
- IPM-025 scoped projection contract: **21/21**
- IPM-010 Part 360 contract: **24/24**
- IPM-012 mold ownership contract: **38/38**
- Product detail read boundary: **20/20**
- Read-only Part 360 regression: **9/9**
- Operator parts scope regression: **14/14**
- Architecture gates: **PASS**
- Deletion family: **28/28**
- Deployment readiness: **PASS** in read-only verify mode

The authenticated acceptance used a runner-owned disposable source root and
database. It verified same-organization mold rendering, cross-organization and
`NULL`-owned exclusion, missing-context unavailable rendering, compatibility
routes, existing mutation authorization, CSRF, rollback, and cleanup. The
installed service/database was preserved.

## Activation Readiness

**INTEGRATED FOR DISPOSABLE ACCEPTANCE; NOT AUTHORIZED FOR PRODUCTION
ACTIVATION.** The committed runtime mold ownership gate remains disabled, and
revision workflows remain inactive. Production activation, installed database
qualification, and any legacy ownership modification require separate
authorization.
