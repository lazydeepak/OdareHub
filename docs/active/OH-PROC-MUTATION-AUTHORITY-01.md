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
