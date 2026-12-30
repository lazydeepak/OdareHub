# Procurement Authority Decision Request — 2026-12-30

Presented to the Owner via the existing decision process (architecture packet + register blocker `OH-PROC-MUTATION-AUTHORITY-01`, release condition “Owner decision recorded”). **No Core change is requested to be executed by this document** — approval of this package is the authorization for the follow-on slice described in §4.

## 1. Decision requested (single package)

Approve all three parts together:

1. **Core grant seeding (exact diff below):** assignment-based grants for `procurement.view` and `procurement.manage` only; `procurement.approve` deliberately excluded (stays platform_admin/admin-role or explicit per-user grant).
2. **Action mapping:** request approval → `procurement.approve`; all other mutations (supplier create/edit, request create/intake/cancel, PO create/create-from-request/issue/cancel, receipt create/post) → `procurement.manage`; reads/exports unchanged (assignment + admission as today). Receipt posting maps to `manage` unless the Owner directs `approve`.
3. **Legacy NULL-organization interim exception:** accepted as documented interim for the grant/enforcement slice (null-org records remain app-access + CSRF governed, no organization to enforce — explicit and probe-tested in Pass 426). A backfill of `organization_id` and subsequent strict denial are **separate future authorizations** (data migration), not part of this package.

## 2. Exact proposed Core diff (for approval; not yet applied)

File: `app/Core/AclPolicy.php`, inside `APP_PERMISSION_GRANTS`, immediately after the `catalog` entry (CORE-2 precedent, lines ~89–100 today):

```php
        'catalog' => [
            'catalog.view', 'catalog.access',
            'catalog.products.view', 'catalog.products.manage',
        ],
+       // PROC-1 (approved 2026-12-30, Pass 426/430): Procurement app grants.
+       // View/manage only — approve deliberately excluded so approval
+       // stays explicit-grant/admin only (Pass 426 decision).
+       'procurement' => [
+           'procurement.view', 'procurement.manage',
+       ],
    ];
```

Why this is safe: `AclPolicy::can()` already resolves role-matrix (platform_admin/admin get all registered), access profiles, and explicit per-user assignment grants; the new entry only makes assignment-based users resolve `view`/`manage` true. `procurement.approve` remains false for assignment-only users by construction.

## 3. What approval enables (follow-on slice, separately verified)

Controller enforcement at the existing owning boundary (`ProcurementDashboardController`): approve handler requires `AclPolicy::can('procurement.approve', $user)`; other mutation handlers require `AclPolicy::canAny(['procurement.manage'], $user)` — fail-closed redirects with no writes, existing record-organization predicate (Pass 425) and lifecycle guards unchanged. Disposable tests: assignment-only user (manage passes, approve denied), explicit-grant user (approve passes), unauthorized/no-app user (denied), foreign-organization actor (org predicate denies before permission matters), legacy NULL-org record (interim exception path). No DB migrations, no deployment, no role-matrix changes.

## 4. Consequences

- **If approved:** the follow-on enforcement slice can be implemented under the same standing delegation with the Core diff as its recorded authorization; Procurement authority becomes per-action (view/manage/approve) with org isolation intact.
- **If deferred:** Pass 425 protections remain the ceiling — app-access + CSRF + record-organization predicate + lifecycle guards, with every assigned user equally able to approve/issue/post. The manifest-declared `manage`/`approve` keys remain unenforced declarations.
- **NULL-org:** approving this package does **not** authorize any backfill or data change; the interim exception continues until a separate migration authorization exists.

## 5. Evidence base

`docs/active/OH-PROC-MUTATION-AUTHORITY-01.md` (Passes 425–426: route/service trace, ACL resolution analysis, probe 21/21, concurrency classification) and `engineering/Procurement/decisions.md` (Pass 426 entry). Technical acceptance of those slices is recorded separately from this Owner decision and from Owner acceptance of the work itself.

## Decision recorded (2026-12-30, Relay 34e918e6126645c7a3beeb7d)

**Owner decision: APPROVED.** Authority reference: Owner delegation “I let u make decisions” (Relay 34e918e6126645c7a3beeb7d, 2026-12-30T03:14:48Z) with Planner approval of this exact four-part package. Approved scope: (1) seed `procurement.view` + `procurement.manage` in Core `AclPolicy::APP_PERMISSION_GRANTS` for Procurement assignments (exact diff in §2); (2) `procurement.approve` remains explicit-grant/admin-only (deliberately excluded from assignment seeding); (3) receipt posting maps to `procurement.manage`; (4) legacy NULL-org exception retained temporarily, validated organizations required for new records (already enforced by existing create flows: `requireOrganizationId` membership resolution on request/intake, linked-request organization inheritance on manual PO creation, PO-org predicate on receipts); any persistent backfill and subsequent strict denial require separate authorization. Implementation proceeds under this recorded decision only; qualification covers assignment-only, explicit-approval, unauthorized, cross-org, legacy NULL-org, terminal-transition, receipt-replay and reversal cases in disposable fixtures.
