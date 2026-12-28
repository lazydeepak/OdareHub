# OH-AUTO3-005 — Next Functional Milestone Selection and Contract Preflight

**Date:** 2026-10-22  
**Repository:** `/Users/lazydeepak/dev/OdareHub`  
**Mode:** Read-only repository assessment  
**Status:** Complete; OH-AUTO3-006 proposed, not reserved or implemented

## 1. Baseline and boundaries

Verified baseline:

- `HEAD`: `84e586c7241d8664e21451ab40fcd4221a8ce74c`
- `HEAD == origin/main`: confirmed before assessment
- OH-AUTO3-004 is present as `4dcb0b4` followed by documentation commit
  `84e586c`.
- Customers acceptance evidence remains the reported `24/24` database-free
  probe and recorded architecture/deletion/readiness results. It is not
  repeated here because this assignment is an assessment-only slice.

The working tree was preserved. Existing SBAIO assessment edits, lifecycle
logs, Procurement backup, and PHPUnit cache were not modified. No database,
schema, SQL, Core, activation, browser/HTTP, deployment, implementation,
commit, or push operation occurred.

The Auto 2 registry and the Auto 3 product-readiness audit were treated as
authoritative for overlap and blocker status. A candidate's rank does not
authorize implementation.

## 2. Comparative candidate assessment

| Rank | Candidate | Existing execution graph / owner | Gap and value | Authority and data integrity | Dependencies / testability | Disposition |
|---:|---|---|---|---|---|---|
| 1 | **Manufacturing Parts operator search/filter** | `/u/{user}/parts` → Shell operator route and identity resolver → `OperatorLayerService` → `OperatorSurfaceComposer` / `OperatorDashboardComposer` → Manufacturing `OperatorPartsWorkspaceService` → scoped `products` projection → Shell Parts view. Manufacturing owns data meaning; Shell owns the operator rendering boundary. | The operator Parts table is present and scoped, but has no user-facing search/filter control. The operator implementation guide explicitly lists Parts search/filter verification as unfinished. This is a direct, low-risk productivity gap. | Existing app/module authority and part scope are applied before list `LIMIT`; detail selection independently rechecks scope. The proposal adds only a bounded scalar GET filter and preserves the existing authorization path. No mutation or new identity authority. | No schema change; uses existing `products.parts_name`, `parts_number`, and `model`. Strong database-free fixture testability because selector and scope projection helpers already exist. | **Selected for proposal.** |
| 2 | SBAIO Leave self-service request and own-status | `/u` SBAIO tab → Shell contribution → proposed owner-owned operator view → Leave service/table. SBAIO owns the workflow. | High product value: employees cannot safely submit or inspect their own requests from the operator surface. | Blocked: authenticated users do not map to exactly one Staff record; current Leave accepts browser `staff_id` and privileged status values and feeds timecards. | Requires an approved self-identity, lifecycle, audit, and record-scope contract plus confirmation of existing table semantics. Offline proof is possible only after those contracts exist. | **Blocked; do not implement.** |
| 3 | Manufacturing dispatch operator lifecycle | Operator Fulfillment/Dispatch routes → Manufacturing dispatch adapters/services → dispatch entry lifecycle. Manufacturing owns the workflow. | Very high operational value, but completion is not safe. | Auto 2 found missing operator record scope, legal transition matrix, transaction/rollback, AuditLog ordering, and schema ownership evidence. | High complexity and high-risk disposable acceptance; existing blocker must be resolved rather than reissued. | **Blocked by Auto 2; do not duplicate.** |
| 4 | Procurement approval/cancellation/PO handoff | Existing Procurement request queue and admin mutation services → deferred operator mutation phase. Procurement owns the workflow. | Valuable continuation after the accepted read-only own-request queue. | Explicitly deferred by Auto 2; approval, cancellation, conversion, supplier, and receipt mutation boundaries are not a new independent assignment. | Requires fresh qualified authority, operator record scope, transaction/audit proof, and disposable runtime acceptance. | **Deferred/overlap-sensitive.** |
| 5 | Procurement receiving operator workflow | Procurement receipt routes/services → PO/receipt linkage → inventory effects. Procurement owns the workflow; inventory linkage is adjacent. | High operational value, but it crosses PO, receipt, inventory, rollback, and audit semantics. | Requires receipt/PO ownership and transition authority; cannot infer operator scope from the existing queue. | Very high integrity and schema dependency; poor first independent slice. | **Deferred; not implementation-ready.** |
| 6 | Hospitality folio charge/void or reservation modification | Hospitality operator routes → `OperatorActions` → canonical Hospitality services → folio/reservation tables. Hospitality owns the workflow. | Real product value, but money and stay-lifecycle mutations are higher-risk than the selected read-only projection. | Requires stronger charge/void, overlap, ownership, transaction, and audit contracts. Existing Hospitality acceptance does not authorize expansion. | Database-backed disposable acceptance is required; no new authorization was granted. | **Deferred; separate authorization required.** |
| 7 | Inventory location/warehouse/transfer/cycle count | Existing Manufacturing Material Management and Ledger paths → stock/material tables; no coherent standalone Inventory owner. | Very high strategic value, but the gap is a missing domain contract, not a missing page. | Canonical owner, location model, scope, transfer semantics, migration, and ledger lifecycle are unresolved. | Broad schema/foundation work; not independently bounded. | **Foundation blocker; do not start as a UI slice.** |
| 8 | SBAIO Tasks/Expenses/Sales admin workflow hardening | Existing `/apps/sbaio/{tasks,expenses,sales}` GET + create POST → module controller → service → module tables. SBAIO owns each module. | Each has an admin create/list shell, but no independently accepted product gap or cross-domain priority was established. | Existing create paths perform minimal required-field checks and rely on broad SBAIO app access; expanding them would be another SBAIO cleanup cycle and needs a specific owner contract. | Database-backed behavior and module-specific validation/audit semantics need separate evidence. | **Lower priority; not selected.** |

The ranking favors the first candidate because it completes a concrete user
workflow on top of an already-authorized projection without inventing a new
business contract. The other high-impact candidates either reproduce deferred
Auto 2 work or require unresolved authorization, transaction, audit, or schema
decisions.

## 3. Auto 1/2 conflict analysis

The proposed Parts slice does not reissue a recorded assignment:

- OH-AUTO1-087–092 and OH-AUTO1-098 established the Parts/machine scope,
  detail authority, and read-only containment foundations; they are preserved,
  not reopened.
- OH-AUTO2-114–118 completed Shell worker/task and operator boundary work; no
  Shell refactor is proposed.
- Manufacturing's current work explicitly allows separately bounded Parts,
  work-area, and process-area owner-contract slices.
- The selected change does not restore Material `/me` aggregates, dispatch
  lifecycle, Processing mutations, or any suppressed provider.

The existing Parts route and service are the implementation baseline, not a
claim that the broader Manufacturing Parts product is complete. The proposal
is limited to the missing list-discovery interaction.

## 4. Proposed OH-AUTO3-006

**Proposed identifier:** `OH-AUTO3-MFG-001 — Scoped Parts Operator Search and Filter`  
**Status:** Proposal only. Planner acceptance and explicit reservation are required.

### Bounded scope

- Add a GET `q` filter to the existing same-user `/u/{username}/parts` list.
- Search only the existing projected `parts_name`, `parts_number`, and `model`
  fields; do not add a new data source or derive stock/demand values.
- Normalize a scalar query value with a strict maximum length and reject array,
  malformed, or overflow-shaped input without broadening the result set.
- Apply the existing authenticated app/module/part scope predicate **before**
  search matching, ordering, and the existing result limit.
- Preserve existing `/u/{username}/parts/detail?part_id={id}` links and the
  detail service's independent scope re-check.
- Add localized search/clear/result-state copy in EN/JA/NE if existing keys
  are insufficient.

### Explicit non-goals

- No new route, POST handler, permission, scope field, schema, migration, or
  database table.
- No client-side authority or browser-only filtering of an incomplete list.
- No changes to stock, coverage, demand, production, machine, dispatch,
  Material Management, Part360, or `/me` aggregate behavior.
- No changes to Shell business ownership; Shell remains the generic operator
  renderer and Manufacturing remains the owner of the projection semantics.
- No live browser, installed database, activation, deployment, commit, or push
  in the implementation preflight.

## 5. Existing execution graph and proposed files

### Current graph

1. Canonical same-user route is resolved by `apps/Shell/routes.php`.
2. `OperatorLayerService` authenticates and composes the operator context.
3. `OperatorSurfaceComposer` requests `parts_table` from
   `Apps\Manufacturing\Services\OperatorPartsWorkspaceService`.
4. The service validates app/module authority and normalized part scope before
   reading `products` and applying `LIMIT 500`.
5. `OperatorDashboardComposer` resolves the selected part detail from the
   already scoped rows, while the detail route/service independently validates
   the requested part.
6. `apps/Shell/Views/operator/parts.php` renders the table and same-user links.

### Proposed file set

| File | Bounded change |
|---|---|
| `apps/Manufacturing/Services/OperatorPartsWorkspaceService.php` | Accept the current query/filter input; add strict scalar `q` normalization and parameterized name/number/model matching before ordering and limit. Preserve existing scope and fail-closed behavior. |
| `apps/Shell/Composers/OperatorSurfaceComposer.php` | Forward the already resolved operator GET query to the owner adapter/service; no business filtering logic in Shell. |
| `apps/Shell/Views/operator/parts.php` | Add a localized GET search form, current-filter state, clear link, and truthful empty/result state. Keep all URLs inside the same-user `/u/*` address space. |
| `app/Locale/en.php`, `app/Locale/ja.php`, `app/Locale/ne.php` | Add only the required Parts filter labels/placeholders/status text if existing keys cannot express them. |
| `apps/Manufacturing/Tests/probe_operator_parts_search_filter.php` | New database-free fixture/static probe for normalization, scope-before-limit, matching fields, malformed input, URL confinement, localization, and no-write/no-schema boundaries. |

`apps/Shell/routes.php` is inspected but is not expected to change: the
existing `/u/parts` route already forwards GET state and enforces the operator
identity path.

## 6. Authorization and data-integrity requirements

Implementation acceptance must prove:

1. Missing/invalid operator identity, missing Manufacturing assignment, missing
   Products module authority, malformed scope, and the established denied scope
   all fail closed.
2. The filter is never used to widen the source query. Scope predicates remain
   in the SQL before `ORDER BY` and `LIMIT`; no post-limit authorization is
   introduced.
3. `q` must be a scalar string, trimmed, bounded, and parameterized. Array,
   duplicate-selector, malformed, and oversized input must not fall back to an
   unfiltered list.
4. Search matches only the declared fields and cannot select a part outside
   the caller's part scope. Detail URLs remain subject to the existing detail
   authority.
5. GET rendering performs no schema initialization, writes, audit mutation, or
   status transition.
6. Read-only and display interaction profiles receive no mutation controls;
   the filter itself remains a non-mutating read control.
7. All new visible copy is localized in EN/JA/NE and escaped in attributes and
   text nodes.

## 7. Database-free regression plan

The proposed probe should use the existing pure fixture seams rather than
loading application bootstrap or connecting to a database:

- prove current unfiltered behavior and bounded result shape;
- prove exact, case-insensitive matching for part name, number, and model;
- prove non-matching input returns an honest empty result;
- prove scope filtering occurs before the synthetic limit, including an
  authorized match after unauthorized rows;
- prove denied, malformed, duplicate, array-shaped, whitespace, and oversized
  filters fail closed;
- prove existing direct/search detail selection cannot bypass scope;
- inspect route/view/composer source for same-user URL confinement, absence of
  POST/schema/write paths, and localized keys;
- rerun existing Parts/detail, operator confinement, Shell rendering, business
  app/module, Core-lock, deletion-family, and diff-hygiene checks.

Disposable database/HTTP acceptance, if later authorized, should separately
prove actual query behavior, no cross-scope leakage, and unchanged source data.
It is not part of this assessment or an implementation authorization.

## 8. Proposed OH-AUTO3-006 acceptance criteria

- A permitted operator can search the existing Parts list by name, number, or
  model through the canonical `/u/{username}/parts` GET surface.
- Blank or absent `q` preserves the current list behavior.
- Matching is bounded, parameterized, deterministic, and applied after
  authorization but before ordering/limit; unauthorized rows never influence
  the visible result.
- Invalid, array-shaped, duplicate/ambiguous, whitespace-only, and overflow
  inputs fail closed without widening or mutating data.
- Existing same-user detail links remain functional and detail selection still
  rejects out-of-scope part IDs.
- No route, permission, schema, migration, database-write, or Core change is
  introduced.
- No operator link, form, or redirect leaves `/u/{username}/*`.
- EN/JA/NE filter and empty-state copy is complete and escaped.
- A focused database-free probe passes, and all affected architecture,
  confinement, app/module, and diff-hygiene checks pass.
- Any later disposable-runtime result is reported separately from the
  database-free acceptance.

## 9. Blockers and decision

There is no blocker to planning this bounded candidate. Implementation remains
blocked pending:

1. Planner acceptance of this OH-AUTO3-006 proposal;
2. Manufacturing owner confirmation that Parts search/filter is the desired
   next product slice; and
3. a separate implementation authorization.

**Decision:** propose exactly one next milestone,
`OH-AUTO3-MFG-001 — Scoped Parts Operator Search and Filter`. Do not begin
OH-AUTO3-006 implementation from this report alone.
