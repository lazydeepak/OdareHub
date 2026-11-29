# IPM-031 InjectionMolding Revision Workspace and Navigation

**Date:** 2026-11-29
**Verdict:** **PASS for bounded read-only workspace implementation; mutation
activation remains deferred.**

## Scope

The canonical InjectionMolding revision index route is now a functional
organization-scoped workspace. It provides:

- bounded canonical mold search and pagination;
- canonical Product identity in the mold projection;
- mold detail and revision-history presentation;
- allowlisted revision-status filtering;
- current-release and persisted release-evidence presentation;
- links to the existing organization-aware Product / Part 360 surface; and
- localized unavailable/read-only states while runtime mutation activation is
  disabled.

No duplicate mold master, Product detail surface, shell, lifecycle service, or
schema was introduced. Existing revision routes and mutation services remain
the authoritative lifecycle seams.

## Authorization and ownership

The workspace resolves organization selection through the existing
`ProductOrganizationScope` and opaque `OrganizationMembershipContext`.
`MoldRevisionReadService` applies organization predicates to both
`part_molds` and `products`, requires matching ownership on joins, and fails
closed for missing or invalid context. Cross-organization mold detail returns
no mold projection.

Product links target the existing `/apps/manufacturing/products/360` route;
the existing Product ACL and Part 360 secondary-data contract remain in force.
The workspace does not bypass Part 360 authorization or create a new product
projection.

## Runtime boundary

The committed mutation path remains inactive. `MoldRevisionMutationService`
and the Products mold mutation admission retain literal disabled activation.
Consequently, create/edit/release/archive controls are not rendered in the
committed workspace, while the existing backend routes remain available only
through their established app-access, permission, CSRF, and service
boundaries for separately governed disposable qualification.

## Verification

- IPM-031 workspace contract probe: **16/16**
- IPM-019 read-service regression: **20/20**
- IPM-029 draft mutation contract regression: **18/18**
- IPM-030 lifecycle contract regression: **14/14**
- Governed IPM-030 controller acceptance with rendered workspace checks:
  **73/73**, including authenticated workspace rendering, search/filter
  controls, Product/Part 360 identity, and cross-organization non-disclosure.
- PHP lint for all touched PHP files: **PASS**
- `git diff --check`: **PASS**
- Authenticated browser verification: **environment-blocked**. The detected
  local servers were a Relay Beacon frontend on port 3001 and an AirTunes
  endpoint on port 5000; neither served the repository login/application.

The full architecture and deployment-readiness traversals were run with a
five-minute bound and are recorded separately from the focused evidence.

## Follow-up

Mutation activation, installed-database qualification, Part 360 contract
expansion, and later IPM-033–IPM-038 milestones remain outside IPM-031.
IPM-032 compatibility foundation is recorded separately in
`ipm-032-mold-machine-compatibility-foundation-2026-11-29.md`.
