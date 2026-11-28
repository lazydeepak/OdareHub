# IPM-019 — Organization-Scoped Mold Revision Read Service

**Status:** Source implementation complete; no runtime route or revision
workflow is activated.

## 1. Scope

`MoldRevisionReadService` is an internal InjectionMolding read seam with two
operations:

- `findByRevisionId(int $revisionId, int $moldId, ?OrganizationMembershipContext $context)`
- `listForMold(int $moldId, ?OrganizationMembershipContext $context, int $limit = 50, int $offset = 0)`

It is disconnected from controllers, routes, UI, Part 360, and all mutation
workflows. It does not create an authorization framework or resolve raw
organization request input.

## 2. Ownership enforcement

Both queries join `ipm_mold_revisions` to the Products-owned `part_molds`
master and require all of the following in SQL:

```text
m.id = requested mold
m.organization_id = validated context organization
r.mold_id = m.id
r.organization_id = m.organization_id
r.organization_id = validated context organization
```

The individual query additionally requires the requested revision identity.
The list query cannot return a NULL-owned mold, cross-organization mold,
cross-organization revision, mismatched mold/revision ownership, or an
incorrect mold/revision identity combination. No globally retrieved rows are
filtered in PHP.

Missing, malformed, unauthorized, or inaccessible input returns `null` for
individual lookup or an empty page for listing. This intentionally makes
ordinary inaccessible records indistinguishable from absent records.

## 3. Projection and pagination

The service uses an explicit projection for every persisted revision field;
there is no `SELECT *` fallback. Stored lifecycle values are returned exactly
as persisted: `draft`, `released`, `superseded`, or `archived`. The service
does not select a current revision or impose transition semantics.

Listing is bounded to a maximum of 100 rows per request, with a default of 50
and an offset ceiling of 100,000. It orders by `revision_no DESC,
revision_id DESC`. It reads at most one extra row to derive `has_more` and
`next_offset`; it performs no global `COUNT` query and exposes no
organization-sensitive total.

## 4. Failure boundary

Database prepare/execute failures are caught and rethrown as
`MoldRevisionReadException` with a generic message and the original exception
as internal previous evidence. Database details are not returned through the
projection. Ordinary no-row and denied reads remain `null`/empty-page results.

## 5. Lifecycle and activation boundaries

The read service represents all existing schema lifecycle states without
allowing creation, editing, release, supersession, archival, or deletion.
It does not decide effective-window overlap, current-release selection,
supersession identity, or ownership transfer.

`ProductMoldMutationAdmission::isRuntimeActivationEnabled()` remains literal
`false`. InjectionMolding routes remain foundation-only, and governed database
qualification/MySQL acceptance remain **NOT RUN**.

## 6. Verification and next milestone

`probe_ipm019_mold_revision_read_service.php` verifies the source contract
without application bootstrap or database access. IPM-010–018 regressions,
Product/QR/Platform ownership probes, architecture gates, module lifecycle,
deletion-family gates, PHP lint, diff hygiene, and read-only deployment checks
remain required.

The next independently actionable milestone is read-service qualification in
an owner-controlled disposable database, followed by owner decisions for
lifecycle transitions and release/supersession policy. No mutation
implementation is authorized by IPM-019.
