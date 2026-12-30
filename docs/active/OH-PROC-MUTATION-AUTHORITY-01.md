# OH-PROC-MUTATION-AUTHORITY-01 — Brief

Status: **Slice implemented Pass 425 (org predicate + lifecycle guards). Per-action permission mapping deferred — see Decision Required.**

Authority: standing delegation `OWNER-DELEGATION-20261228T172053Z` (verified in `docs/progress.yaml`). Boundaries: no Core changes, no schema migrations, no persistent DB writes (disposable qualification only), no permission expansion, no invented purchasing rules.

## Job scope (register)

“Record-level organization predicate and per-action actor mapping for Procurement mutations.” Registered blocker: *“Decision-gated: mutation authority not resolved (tenant source resolved by OH-AUTO4-PROC-006, mutation authority not)”*, owner `owner`, release condition `Owner decision recorded`.

## Traced surfaces (verified)

Mutation routes (`apps/Procurement/routes.php`): suppliers edit/create, requests create, requests intake/manufacturing, requests approve, orders create, orders create-from-request, requests cancel, orders cancel, orders issue, receipts create, receipts post. All were gated only by `Auth::requireAppAccess('procurement')` + CSRF at route/controller; actor stamped from session email (never POST-supplied) in every handler. Reads and creates were already org-governed (membership predicates; `createRequest`/`intake` resolve actor organization via `ProcurementOrganizationScope`). Suppliers carry no `organization_id` (global master by schema design).

## Demonstrated gaps (pre-fix)

1. **Cross-organization record mutation by ID.** Approve/cancel request, create PO from request, manual PO against linked request, issue/cancel PO, create receipt against PO, and post receipt performed no actor→record-organization membership check: any procurement app-access holder from another organization could mutate foreign records by ID. Record-internal consistency (PO org == request org, composite FK) was enforced; actor-to-record membership was not.
2. **Stale/terminal lifecycle transitions.** Request status write accepted any normalized target from any state (approve a cancelled request resurrects it; approve a closed request unlinks PO closure semantics; reopen-to-draft allowed). PO status write accepted issue from cancelled/closed states (cancelled-terminal) — receipt recompute from closed after reversal remains legitimate and is preserved.
3. **Per-action permission mapping absent (decision-gated).** Manifest declares `procurement.view/manage/approve`, but `AclPolicy::APP_PERMISSION_GRANTS` contains no procurement entries (grep-verified) and no code checks `procurement.manage`/`procurement.approve` anywhere. Enforcing them today would deny every non-admin user. Seeding grants is a Core change (locked) and the assignment-vs-permission precedence for legacy users is an Owner business decision — **not invented here**.

## Implemented correction (Pass 425)

- **Controller record-level org predicate:** new `requireRecordOrganizationId()` helper reusing the existing `requireOrganizationId()` resolver, applied before service calls in approve/cancel request, create-from-request, manual createOrder (linked request), issue/cancel order, create receipt (PO org), and post receipt handlers. Null-org legacy records remain app-access+CSRF governed (documented interim, mirroring null-org handling elsewhere); missing records fall through to existing service not-found errors. Service readers added in `ProcurementOverviewService` (`requestOrganizationId`, `purchaseOrderOrganizationId`, `receiptOrganizationId`).
- **Lifecycle guards (service, inside existing locked transactions):** request transitions refuse from cancelled/closed, approve only from draft, reopen-to-draft refused (same-state no-ops preserved; auto-close approved→closed preserved). Order transitions refuse any move out of cancelled (recompute already early-returns); Direct issue additionally requires draft/approved/partial/issued current state (pre-read; race covered by the in-tx cancelled guard).
- **Untouched:** receipt posted↔cancelled stock posting/reversal semantics (Pass 211/216 behavior intact — receipt suites pass), supplier global-master handling (no org column by design), read paths, reporting.

## Decision required (release condition for the remainder)

**Owner decision recorded** on: (a) seeding `procurement.*` grants in Core `AclPolicy::APP_PERMISSION_GRANTS` (or an assignment-derived grant rule), and (b) the per-action mapping — proposed: `procurement.approve` for request approval, `procurement.manage` for create/edit/cancel/issue/receipt flows, `procurement.view` for reads/exports, with platform_admin parity and assignment-only legacy handling defined. Until recorded, enforcement stays app-access + CSRF + record-org predicate above. This is the precise remaining content of the registered blocker.

## Verification (Pass 425)

- New disposable probe `scripts/testing/probe_procurement_mutation_authority_database.php` (OH_PROC, registered suite `procurement-mutation-authority`): **19/19 PASS** — org readers, resolver member-allow/foreign-deny, request lifecycle (approve, idempotent re-approve, cancel-with-PO refusal, terminal approve refusals), PO lifecycle (issue, issue-cancelled refusal, cancel-with-posted-receipts refusal), structural gate wiring (8 handlers).
- Regressions: `procurement-report-acceptance` PASS, `procurement-read-contract` PASS, builder probe 144/144, served-bootstrap-loading 35/35, PHPStan clean on touched files, CS clean, architecture gates (business-app-module contracts, capability ownership, core-lock, Studio boundary) PASS, `progress_tool.py check` PASS.
- Pre-existing failure, unchanged by this slice (verified by stash A/B on identical disposable env): `probe_procurement_concurrency` reports 7 passed / 6 failed both before and after the changes (concurrent-receipts cases) in the manual OH_PROC environment; it only runs inside the full runner invocation, where it was not re-run here. Recorded as baseline, not introduced by Pass 425.
- Live denied-account UI verification remains unconfirmed (denied evidence = probe resolver cases + structural wiring; no second authorized account on served demo).

## Authority contract completion (Pass 426, 2026-12-30)

ACL resolution verified in `app/Core/AclPolicy.php`: `can()` resolves via user-dashboard-assignment context — role matrix (platform_admin/admin roles receive all registered permissions incl. DB-seeded `core_app_permissions` for enabled apps), access profiles, explicit per-user assignment `permissions` grants, then `APP_PERMISSION_GRANTS` for assigned apps. **There is no `procurement` entry in `APP_PERMISSION_GRANTS` (grep count 0) and no role-matrix procurement keys**, so today `procurement.view/manage/approve` resolve true only for platform_admin/admin-role users or users with explicit assignment-row permission grants. Regular assignment-only procurement users hold none of the three keys — enforcing manage/approve checks before grant seeding would lock them out of currently-working workflows.

### Action-to-permission matrix (current effective → proposed)

| Action | Current effective authority (verified) | Proposed permission |
|---|---|---|
| GET dashboard/requests/orders/receipts/report/export | App access + org admission (+ category access on export) | `procurement.view` |
| POST suppliers/create, suppliers/edit | App access + CSRF (global master, no org column) | `procurement.manage` |
| POST requests/create, requests/intake/manufacturing | App access + CSRF + resolved-org membership | `procurement.manage` |
| POST requests/approve | App access + CSRF + record-org predicate (Pass 425) | `procurement.approve` (explicit/admin only) |
| POST requests/cancel | App access + CSRF + record-org predicate | `procurement.manage` |
| POST orders/create, orders/create-from-request | App access + CSRF + linked-request org predicate | `procurement.manage` |
| POST orders/issue, orders/cancel | App access + CSRF + PO-org predicate + lifecycle guards | `procurement.manage` |
| POST receipts/create | App access + CSRF + PO-org predicate | `procurement.manage` |
| POST receipts/post | App access + CSRF + receipt-org predicate (stock effects) | `procurement.manage` (confirm vs approve in Owner decision) |

### Proposed Core diff (recorded, NOT applied — requires Owner authorization)

In `app/Core/AclPolicy.php`, inside `APP_PERMISSION_GRANTS` after the `catalog` entry (CORE-2 precedent):

```php
'procurement' => [
    'procurement.view', 'procurement.manage',
    // procurement.approve deliberately excluded: approval stays
    // platform_admin/admin-role or explicit per-user grant only.
],
```

Follow-on enforcement slice (after the Core grant lands): approve handler requires `AclPolicy::can('procurement.approve', $user)`; other mutation handlers require `AclPolicy::can('procurement.manage', $user)` — both fail-closed redirects with no writes, org predicate unchanged. **Release condition:** Owner decision recorded in the register approving (a) the Core grant diff above, (b) the action mapping incl. receipts/post level, and (c) legacy null-org end-state (backfill vs retire interim).

### Legacy NULL-organization policy (explicit, tested)

Records with `organization_id IS NULL` have no owning organization to enforce: controller gate skips (app access + CSRF govern), mirroring null-org create blocking already present for PO creation (`requireRequestOrganization`). Probe Pass 426: reader returns null for null-org fixture and lifecycle approval still succeeds for an app-access actor — behavior preserved and now explicit. Service-level callers: the only non-controller callers of mutation services are same-app internal flows (PO auto-close, receipt recompute) with the already-gated actor, plus read-only cross-app consumers (Shell operator counts, Manufacturing demand links) — no external mutation bypass exists; the controller remains the single admission boundary, consistent with the existing service/controller split.

### Concurrency baseline classification

`probe_procurement_concurrency` reports 7 passed / 6 failed (concurrent-receipts cases) **identically before and after Pass 425** (stash A/B in the same disposable env) and identically in the manual OH_PROC env. Root cause is fixture provisioning, not authority changes: receipt workers post to stock via `LedgerMutationService` with `product_id=1` lines while the minimal manual DB has no products/stock schema, so both workers roll back. Unrelated to this job's authorization/lifecycle changes (conversion cases pass in both runs). Recorded as a pre-existing fixture gap; fixing it (provision products+ledger schema in that probe or register it where Manufacturing schema is installed) is a separate bounded test-infra slice, not a permission issue.

## Concurrency fixture repair (Pass 427, 2026-12-30)

Root cause of the six `probe_procurement_concurrency` failures (identical 7-pass/6-fail before and after Pass 425, stash A/B verified): the probe fixture provisioned Procurement tables only, but posted-receipt workers delegate to `LedgerMutationService::post`, which locks the `products` row and writes `stock_ledger_entries` — both tables were missing in the minimal disposable DB, so every posted-receipt worker rolled back. Fix (probe fixture only, assertions unchanged): provision minimal owning schemas idempotently in the parent setup — products table (001 shape) with fixture product id=1, plus `LedgerMaintenance::ensureSchema()` for `stock_ledger_entries` incl. `uniq_source`. Also registered `procurement-concurrency` as its own targeted runner case (previously full-runner-only).

Measured after fix: targeted runner `OH_TEST_ONLY=procurement-concurrency` → **SUITE PASS** (probe 13/13: concurrent posted receipts both commit, two distinct receipts, received total == ordered quantity, order left closed, duplicate receipt_ref has exactly one successful writer, unique key prevents duplicate durable rows) — exactly-once stock effects preserved through the real `LedgerMutationService` path (no bypass). `procurement-mutation-authority` and `procurement-report-acceptance` targeted suites re-PASS; served-bootstrap-loading 35/35.

NULL-org final-policy recommendation (for the pending Owner decision): interim app-access governance for null-org legacy records is safe to retain until a backfill/retire decision; if the Owner prefers stricter, the bounded migration is a one-time backfill of `organization_id` from creator memberships with fail-closed mutation blocking afterward — not implemented here (no schema/data changes in this slice).

## Re-presentation to Owner (Relay bee0c550, 2026-12-30)

Planner accepts the queue review (commit df8bbb6d): no further independently authorized implementation is demonstrated, and published baseline/runtime logs are preserved. The Procurement authority package from Pass 430 (`docs/architecture/procurement-authority-decision-request-2026-12-30.md`) is re-presented as the single pending Owner decision, with Planner recommendation: **approve**. Package: (1) seed Core `AclPolicy` assignment grants for `procurement.view` + `procurement.manage`; (2) keep `procurement.approve` explicit-grant/admin-only; (3) map receipt posting to `procurement.manage`; (4) retain the documented legacy NULL-org exception temporarily while requiring validated organizations for new records — any persistent backfill and subsequent strict denial need separate authorization. No Core or enforcement changes until the exact Owner decision is recorded; existing Pass 425 protections remain intact.

## Owner decision recorded — implementation (Pass 442, 2026-12-30)

Recovery check (Relay 34e918e6126645c7a3beeb7d): implementation had not started or been published — HEAD `793b8f81` == origin, no `procurement` entry in `APP_PERMISSION_GRANTS`, no manage/approve checks in the controller. **Owner decision APPROVED** under Owner delegation “I let u make decisions” with Planner approval of the four-part package (packet §Decision recorded). Release condition “Owner decision recorded” is now met. Implementation slice: Core grant seeding (view+manage; approve excluded) + controller enforcement (approve handler requires `procurement.approve`; all other mutation handlers require `procurement.manage`; fail-closed with no writes; Pass 425 org predicate and lifecycle guards unchanged; new-record org validation already enforced by existing create flows). Qualification in disposable fixtures: assignment-only, explicit-approval, unauthorized, cross-org, legacy NULL-org, terminal transitions, receipt replay/reversal.

## Implementation results (Pass 442, 2026-12-30)

Changes (approved scope only): (1) Core `app/Core/AclPolicy.php` — `APP_PERMISSION_GRANTS['procurement'] = ['procurement.view', 'procurement.manage']` (approve deliberately excluded), exactly the packet diff; run under the core-lock approved-exception gate (`ARCHITECTURE_GATE_ALLOW_CORE=1` PASS). (2) `ProcurementDashboardController` — new fail-closed `requirePermission()` helper invoked before any service call/write in all 11 mutation handlers: `procurement.approve` only in `approveRequest`, `procurement.manage` in suppliers create/edit, requests create/intake/cancel, orders create/create-from-request/issue/cancel, receipts create/post. Pass 425 record-org predicate and service lifecycle guards unchanged and still applied after the permission gate. New-record organization validation already enforced pre-slice (request/intake resolve actor membership via `ProcurementOrganizationScope`; manual PO inherits linked-request organization and refuses null-org requests; receipts inherit PO organization) — verified, no change needed. Legacy NULL-org records: permission gate applies (manage/approve as above), organization gate skips per documented interim.

Qualification (disposable only):
- Extended `probe_procurement_mutation_authority_database.php` (32/32 PASS, suite `procurement-mutation-authority`): assignment-only user resolves view+manage=true, approve=false; explicit `procurement.approve` grant resolves approve=true; tv_display unauthorized actor resolves all false; platform_admin resolves approve via served-equivalent `role_permissions` seeding (minimal disposable DB starts empty — fixture seeds the equivalent row before resolution; mechanism unchanged); structural assertions prove manage on 11 handlers / approve exactly on approve handler. Pre-existing cases retained: cross-org resolver denial, terminal lifecycle refusals, legacy NULL-org mutable-by-app-access at service level.
- `procurement-concurrency` SUITE PASS (13/13 — receipt posting exactly-once through real LedgerMutationService incl. duplicate-ref single writer; receipt replay/reversal semantics preserved).
- `procurement-read-contract` SUITE PASS.
- `procurement-report-acceptance` SUITE PASS after aligning its Erin fixture expectations to the approved contract (assignment-only actor now legitimately resolves `view` and sees own-org report/export 200; denied coverage remains via Frank no-app-access, Alice foreign-org, and the tv_display AclPolicy cases above).
- `composer analyse` exit 0 `[OK] No errors`, no new baseline ignores (baseline untouched); served-bootstrap-loading 35/35 PASS; business-module-contract, capability-ownership, core-lock (approved exception), repo-layout gates PASS; progress check PASS.

Remaining risks/limitations: platform_admin approve resolution depends on served `role_permissions` seeding from app manifests (pre-existing mechanism; disposable probe seeds the equivalent row — served-env admin approve was not re-verified over HTTP); legacy NULL-org interim unchanged (backfill + strict denial remain separate authorizations); defaults-union assignment semantics (e.g. hr-only users resolving procurement via context defaults) are pre-existing platform behavior unchanged by this slice. Technical acceptance pending Planner review; Owner acceptance separate.

## Planner technical acceptance (Relay 61d40858, 2026-12-30)

Planner technically accepted Pass 442 (commit aac1125c) on reported evidence; Owner acceptance remains separate. The approved Core grant mapping and Procurement enforcement match the recorded scope. Preserved: legacy NULL-org exception, explicit-only approval permission, 32/32 authority-probe and 13/13 concurrency results, and served-admin approval verification recorded as **unconfirmed** (platform_admin approve relies on served `role_permissions` seeding; disposable probe seeds the equivalent row). Persistent backfill and strict NULL-org denial remain separately authorized. No additional Core changes, migrations, or deployments authorized by this closeout.
