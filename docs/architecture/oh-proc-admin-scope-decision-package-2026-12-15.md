# OH-PROC-ADMIN-SCOPE-01 — Procurement Administrative Scope and Mutation Authority Decision Package

**Date:** 2026-12-15
**Status:** Decision package for Owner approval. No authority model in
this document is implemented by virtue of being recorded here; existing
behavior is preserved until a decision is approved. Historical records
(OH-AUTO4-PROC-001 narrowed by OH-AUTO4-PROC-006) are not rewritten.

## 1. Current surface inventory (source-established)

All administrative routes require `Auth::requireAppAccess('procurement')`
(authenticated + Procurement application assignment, or platform
admin) plus CSRF on POST. No route additionally checks
`procurement.view`/`manage`/`approve` today; the menu hides entries by
`procurement.view` only.

| Surface | Current records predicate | Organization available? | Authority today |
|---|---|---|---|
| Dashboard summary (`summary()`) | Global counts, no predicate | Org columns exist; not used | App access only |
| Request list (`latestRequests`) | Latest N, no predicate | Yes (column/FK) | App access only |
| Request options (`eligibleRequestOptions`) | Approved + unlinked + `organization_id IS NOT NULL` (any org) | Yes | App access only; any-org eligibility |
| PO list (`latestOrders`) | Latest N, no predicate | Yes | App access only |
| Receipt list (`latestReceipts`) | Latest N, no predicate | Via PO join (available) | App access only |
| Supplier catalog/options | All / eligible-status suppliers | **No** (no org column; global master data) | App access only |
| Recent transitions (`recentTransitions` + `attachTransitions`) | Latest audit rows, no predicate | Via entity joins (partial) | App access only |
| Manufacturing demand intake list | All demands (optional source) | Demand has no org; Product org exists upstream | App access only |
| Operational report/export (new) | Membership-proven org + module categories | Yes | App access + `procurement.view` + module access + membership |
| Operator queue/trace | Creator email + organization + `procurement.view` + app assignment | Yes | Established creator-owned contract (runtime-accepted) |

## 2. Decision A — Administrative record scope

**Options**

1. **Preserve** established application-wide administrative visibility.
2. **Organization-scope ordinary administration**, with broader
   visibility only through an explicitly established authority
   (e.g. platform-admin or a future explicit cross-organization grant —
   none is invented here).
3. **Per-category scope** (e.g. requests/POs/receipts organization-scoped;
   suppliers and demand intake remain shared).

**Recommendation: Option 3, phased.** Organization-scope the records
that carry organization identity (requests, purchase orders, receipts
via PO, transitions via their entities) for ordinary administrative
users; keep the supplier catalog shared (Decision B); treat
manufacturing-demand intake under Decision E. Rationale: tenant
isolation columns and membership contracts already exist and the new
report demonstrates the scoped model works; but Option 2 wholesale
would silently break centralized purchasing workflows and shared
supplier management that the current broad contract may intentionally
serve, and Option 1 leaves cross-organization exposure in place.
Existing broad lists should not change until this decision is approved;
the smallest first step after approval is dashboard/list predicates
reusing the report's admission resolver, category by category.

**Distinction:** no surface above was found to bypass a *mandatory*
established restriction that is currently implemented elsewhere —
the broad scope is the implemented contract, documented as retained
in `ownedPurchaseOrders()`. It is an unresolved product-policy choice,
not a demonstrated authorization bypass. The one demonstrable
inconsistency is directional: new report surfaces are stricter than
legacy lists.

## 3. Decision B — Shared supplier catalog

Supplier records have no organization identity today. Options:
shared master data (current de facto), organization-owned suppliers,
or shared supplier identities with organization-specific commercial
terms. **Recommendation:** explicitly confirm shared master data for
the current phase (matches schema and all existing reads); revisit
organization-specific supplier relationships only with a concrete
multi-tenant purchasing requirement. No ownership is invented or
backfilled here. Supplier **mutation** authority remains part of
Decision C regardless of the catalog decision.

## 4. Decision C — Mutation action matrix

Current route authority for every POST below is app access + CSRF.
Declared permissions `procurement.manage`/`procurement.approve` are
**not checked by any current mutation route** (menu-only for `view`).
Service-layer transactions, row locks, and audit logging exist on the
principal paths (`recordAudit`, 11 call sites in the overview service).

| Action | Route authority today | Lifecycle restriction today | Organization source | Record predicate today | Transaction/audit | Duplicate/concurrency | Genuine missing decision |
|---|---|---|---|---|---|---|---|
| Request creation | App+CSRF | Status vocabulary validation | Verified membership stamp (dashboard) | n/a (creation) | Service transaction + audit | Ref uniqueness | Who may create for an organization (actor mapping) |
| Request approval | App+CSRF | Status normalizer only (`setRequestStatusDirect`) | None at mutation | **None (by id only)** | Transaction + audit | None demonstrated | `procurement.approve` mapping + org predicate |
| Request cancellation | App+CSRF | Cancel blocked when PO linked | None | **None** | Transaction + audit | None demonstrated | Same as approval |
| PO creation (manual) | App+CSRF | Status vocabulary; supplier eligibility | Inherited from linked approved org-owned request | Request org-parity asserted | Transaction + audit | Existing-PO check | Actor mapping; org predicate on PO itself |
| Approved-request conversion | App+CSRF | Approved + eligible supplier | Request organization inherited | Org parity asserted | Transaction + audit | **Row-lock idempotency** (historical 10/10 evidence) | Actor mapping only |
| PO issue/cancel | App+CSRF | Status normalizer | None | **None** | Transaction + audit | None demonstrated | `procurement.manage` mapping + org predicate |
| Receipt recording | App+CSRF | Status vocabulary; qty>0; line belongs to PO | Via PO (not checked at mutation) | Line↔PO parity asserted | Transaction + audit | PO row serialization for status recompute | Actor mapping + PO org predicate |
| Receipt posting | App+CSRF | Status transition path | Via PO | None beyond status | Transaction + audit | Same serialization | Actor mapping + org predicate |
| Supplier create/edit | App+CSRF | Field/status validation | None (global) | n/a–id only | Service transaction + audit | Ref/name uniqueness per schema | Catalog decision (B) + actor mapping |

**Recommendation:** approve a per-action permission map (suggested
starting point: `procurement.view` for reads, `procurement.manage`
for creation/editing, `procurement.approve` reserved for request
approval and PO issuance), then add the organization predicate
(`organization_id = verified context`) to the status/supplier/receipt
mutation services. Do not assume either existing permission currently
authorizes these actions — none is enforced today.

## 5. Decision D — Legacy NULL-owned records

Requests/POs with NULL organization predate ownership stamping. They
remain visible and manageable under the broad administrative contract
above and are excluded from every organization-specific surface
(report, operator owned projections) without inferred ownership.
**Recommendation:** preserve this separate historical status until
Decision A is approved; any future disposition (read-only archive,
explicit assignment migration, or continued broad administration)
needs its own approved rule. No backfill, deletion, or silent
reinterpretation in the interim.

## 6. Decision E — Manufacturing demand intake

Current contract: intake requires a verified Procurement organization
context (stamped on the created request) and a non-cancelled demand,
with idempotency by `(source_app, source_ref_type, source_ref_id)`.
The demand row itself carries no organization; selecting a Procurement
organization does **not** verify that the demand's Product belongs to
that organization (Product organization exists upstream in
Manufacturing's Products ownership). **Precise unresolved question:**
should intake additionally require Product-organization parity with
the selected Procurement organization (fail closed), or is any
authenticated Procurement organization allowed to intake any demand?
**Recommendation:** require Product parity — it is checkable from
existing persisted Product ownership, preserves organization
isolation, and matches the report/trace contracts delivered this
cycle. Until approved, existing intake behavior is unchanged and no
cross-domain authority is inferred from organization selection alone.

## 7. Planner dispositions (2026-12-15, recommendations — not approved policy)

| Decision | Planner recommendation |
|---|---|
| A — Administrative scope | Phased organization scoping of organization-owned purchasing records |
| B — Supplier catalog | Preserve shared master data for the current phase |
| C — Mutation authority | Explicit per-action permissions plus persisted record-level organization admission |
| D — Legacy NULL-owned records | Preserve separately; no inferred ownership |
| E — Manufacturing intake | Require authoritative Product/demand ownership and admitted Procurement organization compatibility |

These remain recommendations pending Owner approval; Planner–Worker
agreement alone does not resolve them, and no implementation in this
cycle treats them as approved policy.

**Decision C clarification (suppliers):** supplier mutations cannot
receive an organization predicate — suppliers have no organization
identity. Their authority depends on Decision B (shared catalog) and
the applicable catalog-management permission, and must be decided as
such, not folded into the organization-predicate model for
organization-owned records.

## 8. What this package does not decide

Confined operator approval/mutation, supplier ownership modeling,
quantity allocation/reservation semantics, and any change to the
broad administrative lists remain future, separately approved work.
OH-AUTO4-PROC-001 remains **narrowed, not closed**: its tenant-source
blocker is resolved; its actor/permission/record-predicate blockers
are Decisions A and C above.
