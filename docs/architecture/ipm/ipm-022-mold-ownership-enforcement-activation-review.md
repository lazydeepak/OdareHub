# IPM-022 — Mold Ownership Enforcement Activation Review

**Date:** 2026-11-29
**Verdict:** **NOT READY**
**Runtime enforcement:** Disabled (`ProductMoldMutationAdmission::isRuntimeActivationEnabled()` is literal `return false`).

## 1. Review scope

This review examined the IPM-013–021 source implementation and recorded
disposable qualification evidence without accessing an installed/application
database, running production migrations, enabling runtime admission, or
starting revision mutation work.

IPM-021 remains accepted for the contracts it covered: consolidated probe
**38/38**, runner suites **4/4**, cleanup successful, installed service
preserved, and no installed or production database access.

## 2. Actual qualification coverage

The qualification did **not** execute the active `ProductsController` mutation
branches. Runtime admission is hardcoded false, and the probe deliberately
does not boot an authenticated HTTP/controller request. It directly exercised:

- `ProductMoldMutationAdmission::admitCreation()` and `admitDeletion()`;
- equivalent parameterized mold INSERT/DELETE SQL;
- same-connection transaction, rollback, `FOR UPDATE`, affected-row,
  restrictive-FK, and concurrent-lock scenarios; and
- the organization-scoped revision read service.

Therefore the qualification proves the underlying admission, SQL, and
database contracts, but it is not authenticated runtime acceptance of
`ProductsController::createMold()` and `deleteMold()`. A future activation
gate must require an isolated authenticated runtime probe with admission
temporarily enabled only within that disposable execution boundary, or an
equivalent owner-approved test seam. No such seam is implemented by IPM-022.

## 3. Mutation implementation review

The source-level transaction shape is coherent:

- creation resolves admission before opening the guarded transaction, inserts
  the organization derived from opaque membership context, verifies exactly
  one affected row, commits, and rolls back on failure;
- deletion opens the transaction, locks the exact `id + product_id` row with
  `FOR UPDATE`, admits the locked row against the resolved membership context,
  deletes with exact `id + product_id + organization_id` predicates, verifies
  one affected row, commits, and rolls back on failure; and
- `SELECT ROW_COUNT()` is issued immediately after each relevant prepared
  mutation through `DB::fetchOne()`. `DB::query()` and `DB::fetchOne()` both use
  the singleton `DB::conn()` connection, and no intervening SQL statement is
  executed.

The IPM-021 affected-row correction is source-safe and remains covered by
IPM-017 **17/17**. It does not replace authorization, locking, or transaction
ownership.

## 4. Migration 007 and ordinary installation

The review found that historical Migration 007 repeats columns owned by
Migration 006 and uses standalone `CREATE INDEX`, which
`AppSchemaSyncService` correctly rejects. The migration is intentionally
unchanged: installed-system evidence hashes migration bytes, and changing an
already-recorded migration would create checksum drift.

The ordinary PluginManager lifecycle has a separate filename ledger and
permits the additive index statements; duplicate-column errors are explicitly
ignored there. The Products install hook also idempotently adds the two
indexes. Existing installations skip a recorded filename. These paths are
source-supported but were not exercised by IPM-021 and therefore remain an
independent lifecycle acceptance blocker.

The IPM-021 rerun called `AppMigrationService::runMigrations()` directly and
passed **38/38** for its qualified scope while intentionally excluding 007.
It did not claim full `PluginManager` install/update acceptance. Products
declares `Base` but not the Platform Organization module, while Migration 016
references `org_companies`; ordinary activation still requires explicit
evidence that Organization is installed before Products migration replay. No
dependency declaration was guessed or changed.

## 5. Entry points and organization context

Both canonical and compatibility mold routes converge on the same Products
closures:

- `POST /apps/manufacturing/products/molds/add`
- `POST /products/molds/add`
- `POST /apps/manufacturing/products/molds/delete`
- `POST /products/molds/delete`

Both closures preserve Manufacturing app access and CSRF checks. Creation and
deletion receive the explicit `organization_id` selection; admission resolves
it through the existing Platform membership context and never treats raw
request input as ownership. Lead/admin edit authority remains before mold
admission. No alternate mold mutation handler or InjectionMolding mutation
route exists.

This does not make Part 360 tenant-safe. `Part360Service::molds()` still reads
all molds by `product_id` without an organization predicate, and Part 360 has
the previously recorded secondary-dataset authorization blocker. Activation
must not be used to claim organization-safe mold visibility.

## 6. NULL-owned legacy mold impact

Migration 016 intentionally preserves existing `NULL` ownership. The admission
service denies NULL-owned molds for deletion and does not infer ownership from
Product, creator, assignment, `item_ref`, or any other relationship. Existing
Part 360 display still includes such rows through its broad product projection;
activation would not hide them. The deletion form requires an organization
selection, but active admission would reject the NULL-owned row and leave it
undeletable through the guarded path.

Before activation, the owner must provide independently authorized legacy-data
evidence, at minimum:

1. count and identifiers of NULL-owned molds;
2. owning Product and operational references for each affected set;
3. an approved disposition for visibility and deletion usability; and
4. if remediation is approved later, an explicit reviewed backfill/transfer
   policy, audit trail, conflict handling, and rollback plan.

No legacy database was inspected and no backfill or transfer was performed.

## 7. Activation mechanism and readiness

The current mechanism is one explicit Products-owned gate:

```php
ProductMoldMutationAdmission::isRuntimeActivationEnabled()
```

The smallest source toggle would be changing its literal `false` to `true`,
but that change is **not authorized or safe now**. It would activate mutation
admission while Part 360 visibility remains broad, while legacy NULL-owned
operational handling is unresolved, and without authenticated runtime proof of
the actual controller branches.

Deployment-readiness and architecture gates verify source boundaries and
general migration/tooling contracts; they do not prove that every installed
database has Migration 016, that legacy rows have an approved disposition, or
that the active controller path has passed authenticated runtime acceptance.

## 8. Required activation conditions

Activation remains blocked until all of the following are separately recorded:

1. full module install/update acceptance proves Organization schema readiness,
   Products Migration 001–016 replay, and InjectionMolding dependency ordering
   through the ordinary lifecycle path;
2. authenticated isolated runtime acceptance executes actual mold create and
   delete controller branches for canonical and compatibility aliases;
3. same-connection commit/rollback, row-lock, affected-row, wrong-owner,
   NULL-owner, CSRF, app-access, and lead/admin cases pass through those
   branches;
4. owner-approved legacy NULL-owned visibility/deletion disposition exists;
5. installed-environment schema evidence proves Products Migration 016 is
   applied and its FK/index state is correct, without inspecting data absent
   authorization;
6. Part 360 visibility has an approved organization-safe disposition or remains
   explicitly outside the activation surface;
7. a rollback procedure is approved. Runtime toggle rollback can disable new
   guarded mutations, but it cannot undo already committed mold rows or
   remediate legacy ownership; and
8. owner approval explicitly authorizes the one-line activation change.

InjectionMolding revision mutation, release, supersession, archival, lifecycle,
deletion, and ownership-transfer policies remain separate and blocked.

## 9. Recommendation

**NOT READY.** Keep runtime enforcement disabled. The next authorized slice is
an authenticated runtime acceptance plan and the legacy-data/schema decision
package, not activation. Request owner authorization for:

- an isolated authenticated runtime acceptance with a test-only activation
  mechanism confined to the disposable runner; and
- a decision package for NULL-owned legacy molds, Part 360 visibility, and
  installed-schema evidence.
