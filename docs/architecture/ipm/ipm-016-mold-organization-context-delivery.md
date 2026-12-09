# IPM-016 — Mold Organization Context Delivery

**Status:** Implemented; IPM-015 runtime enforcement remains disabled.

## Scope

IPM-016 closes the organization-context delivery prerequisite for the existing
Products-owned mold mutation boundary. It does not qualify Migration 016,
change the mold schema, enable ownership enforcement, or activate revision
workflows.

## Existing mechanism reused

Both mold workflows use the existing `organization_id` context-selection
convention already used by Products creation/import:

`request selection → ProductOrganizationScope::resolve() →
AuthenticatedOrganizationContextResolver → OrganizationMembershipContext`

The request value is only a selection input. `ProductMoldMutationAdmission`
continues to derive creation ownership and deletion authorization from the
opaque membership context; no raw organization ID is accepted as ownership
proof.

## Creation delivery

The Part 360 mold-create form now requires a positive `organization_id`
selection. The canonical and compatibility POST aliases converge on the same
closure and pass the complete POST payload to `ProductsController::createMold`.
When IPM-015 is eventually enabled, that handler forwards the selection to
`ProductMoldMutationAdmission::admitCreation`, which re-resolves current
membership evidence before deriving `part_molds.organization_id`.

No session, hidden ownership field, product-derived default, creator fallback,
or automatic organization assignment was added.

## Deletion delivery

Every rendered mold-delete form now requires the same explicit
`organization_id` selection and submits it with the mold and Product IDs. Both
POST aliases forward that selection once to `deleteMold`; the handler passes it
to `admitDeletion` when the existing activation gate is enabled.

The active path therefore re-reads current membership evidence on every
request, checks the selected context against the target mold owner, and uses
the owner-scoped delete predicate. A changed, revoked, stale, malformed,
unauthorized, or cross-organization selection fails closed and returns no
protected mold row from admission.

## Preserved boundaries

- Manufacturing app access, session bootstrapping, CSRF, and lead/admin
  assignment checks are unchanged.
- Canonical `/apps/manufacturing/products/molds/*` and compatibility
  `/products/molds/*` aliases remain equivalent.
- Part 360 data behavior, legacy runtime DDL, mold relationships, and
  revision inactivity remain unchanged.
- IPM-015 `isRuntimeActivationEnabled()` remains literal `false`.

## Verification and remaining prerequisites

IPM-016 database-free context delivery coverage is recorded in
`probe_ipm016_mold_organization_context_delivery.php`, including authorized
selection, organization switching, missing/malformed input, unauthorized
selection, stale membership, cross-organization deletion, form delivery,
alias convergence, CSRF, and assignment restrictions.

Governed `OH_IPM` database qualification is **NOT RUN / BLOCKED**. Before
enabling IPM-015, Migration 016 must be qualified in an owner-controlled
disposable database; runtime `PartEngineeringSchemaService::ensureSchema()`
compatibility, transaction/rollback behavior, both aliases, and authenticated
HTTP acceptance must also be proven. No ownership backfill or revision
activation is authorized.
