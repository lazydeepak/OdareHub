# IPM-017 — Mold Ownership Transaction Safety

**Status:** Source implementation complete; runtime enforcement remains
disabled pending governed database qualification.

The future revision consistency requirements are defined separately in
`ipm-018-mold-revision-organization-consistency.md`; this document does not
authorize revision implementation.

## Corrected defects

The guarded `ProductsController` mold paths now have source-complete
transaction safety without changing the inactive legacy path:

- active creation begins a same-connection transaction before the ownership
  derived insert, requires exactly one affected row, commits only after that
  check, and rolls back on any failure;
- active deletion begins a same-connection transaction, locks the exact
  canonical `part_molds` row with `FOR UPDATE`, revalidates membership and
  ownership while the lock is held, deletes with `id`, `product_id`, and
  `organization_id` predicates, requires exactly one affected row, and rolls
  back on failure;
- commit failures are treated as mutation failures and do not report success;
- the inactive path retains its existing schema preparation and legacy
  mutation behavior.

The row lock closes the read/admit/delete time-of-check/time-of-use window
under concurrent requests. A concurrent delete waits for the lock and then
observes no row; an ownership-changing write cannot pass between the locked
read and owner-scoped delete.

## Ownership consistency

Creation never accepts a client ownership field. Its `organization_id` value
is derived only from the validated opaque `OrganizationMembershipContext`.
Deletion re-resolves current membership context and verifies the locked mold
row against that context before mutation. Affected-row validation prevents a
false success if the predicate no longer matches.

The canonical Products mold remains the only mold master. The existing
InjectionMolding foundation requires every future revision to carry both
`mold_id` and a mandatory `organization_id`, with restrictive mold deletion
and per-mold revision identity. No revision service, route, or write path is
active. Before revision activation, its future create/update transaction must
lock the canonical mold and prove
`revision.organization_id = part_molds.organization_id` from validated context;
this milestone does not activate or invent that workflow.

## Migration/runtime compatibility

Migration 016 remains the authority for the nullable indexed
`part_molds.organization_id` column and restrictive organization FK. The
legacy `PartEngineeringSchemaService` continues to prepare the pre-existing
runtime mold shape and does not duplicate migration-owned ownership DDL. This
is source-compatible: migration application adds the ownership column to an
existing runtime table, while the guarded owner-aware path is inactive until
that schema is qualified.

## Verification and blockers

The database-free probe
`probe_ipm017_mold_ownership_transaction_safety.php` verifies transaction
boundaries, row locking, exact predicates, affected-row handling, server
derived ownership, migration/runtime source compatibility, revision identity,
and inactive revision workflows.

IPM-010–016, Product/QR, Platform membership/context, module lifecycle,
architecture, deletion-family, PHP lint, and read-only deployment checks
remain required delivery validation. Governed `OH_IPM` database qualification
is **NOT RUN / BLOCKED**. Activation still requires disposable Migration 016
application/idempotency, legacy NULL preservation, FK/index/restrictive-delete
proof, transaction/rollback/concurrency proof, authenticated canonical and
compatibility alias acceptance, and a separately approved revision
organization-consistency transaction contract.
