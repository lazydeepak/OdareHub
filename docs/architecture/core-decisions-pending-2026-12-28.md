# Core Decisions Pending — Owner Decision Packet (Pass 236)

Status: **Presented for one Owner decision session. No Core file is changed until approval is recorded.**
Prepared implementation and qualification evidence are preserved on `main` and summarized per decision below.

---

## Decision CORE-1 — ManufacturingPostPersistHelper ledger delegation

**Scope (exact):** three method bodies in one Core file —
`app/Core/ManufacturingPostPersistHelper.php`:
`syncLedgerForEntry()`, `deleteLedgerForEntry()`,
`recalculateBalancesForProduct()`. Public signatures unchanged.
Coverage/handoff/audit methods untouched. No schema changes, no
other Core files.

**Current defect:** the Core helper writes the Manufacturing-owned
`stock_ledger_entries` ledger directly — read-modify-write balance
INSERT (`PRODUCTION_IN`), row-by-row `balance_after` UPDATEs,
movement-unscoped DELETE — with no `uniq_source` idempotency, no
product locking, and no participation in caller transactions
(each statement autocommits, so ledger writes survive caller
rollback and duplicate posts double-count).

**Proposed change:** delegate all three bodies to the
Manufacturing-owned boundary prepared and qualified in Pass 235
(`LedgerMutationService::post` with replace semantics,
`::deleteForSource`, `::recalculateBalancesForProduct`), behind the
helper's existing `class_exists` guard pattern. Exact diff:
`docs/architecture/core-ledger-helper-correction-proposal.md`.

**Behavior by scenario:**

| Scenario | Before | After approval |
|---|---|---|
| Caller transaction open | Ledger autocommits independently (survives rollback) | Participates in caller tx (rolls back together); no nested begin, no DDL implicit-commit |
| No caller transaction | Racy unlocked balance write | Service tx: product-row lock, in-lock balance, commit/rollback atomic |
| Idempotence | Duplicate source posts accumulate | `uniq_source` + replace: one row per source identity |
| Manufacturing absent | Writes if table exists | No-op (service class absent) |
| Live coverage hooks | `afterPlanUpdated` → CoverageService | Unchanged (not part of the diff) |

**Blast radius:** the three ledger entry points have **no live
callers** in `apps/` or `app/` (grep-verified Pass 235). The governed
live path (recording services) is already on `LedgerMutationService`
and does not pass through this helper.

**Qualification evidence preserved:** disposable
`ledger-source-boundary` suite 12/12 (posts, corruption repair,
source-scoped delete + chain repair, participating-delete rollback,
missing-product tolerance); `ledger-writer-locking` and
`manufacturing-e2e-cycle` suites named as post-approval regression
checks in the proposal.

**If approved:** apply the diff, run the three suites above, grep
evidence (no direct `stock_ledger_entries` writes under `app/Core`),
browser smoke of a ProductionPlans update (coverage hook), commit.
**If deferred:** Core stays untouched; the bypass remains latent
(no live callers) and the proposal stays ready.

---

## Decision CORE-2 — Seed `hr.*` / `catalog.*` app grants in Core AclPolicy

**Scope (exact):** one constant in `app/Core/AclPolicy.php` —
add two entries to `APP_PERMISSION_GRANTS` (the existing
app-grant model: users assigned the app receive the listed
permission keys; ACL deny overrides still apply through
`effectivePermissionsForContext`):

```php
'hr' => [
    'hr.view', 'hr.access',
    'hr.staff.view', 'hr.attendance.view', 'hr.leave.view', 'hr.schedules.view',
    'hr.staff.manage', 'hr.attendance.manage', 'hr.leave.manage', 'hr.schedules.manage',
],
'catalog' => [
    'catalog.view', 'catalog.access',
    'catalog.products.view', 'catalog.products.manage',
],
```

**Deliberately excluded:** `hr.manage`, `hr.export`,
`hr.{module}.export`, `catalog.manage`, `catalog.export` — exports
(salary-bearing HR CSV, product CSV) keep requiring an explicit ACL
grant or platform admin, per the Pass 230 stricter-export policy.
Assignment alone (the current fallback) already grants view+manage
today; this change makes those rights permission-explicit and
module-scoped so they can be denied per-module in the ACL matrix
without removing the app assignment.

**If approved:** HR/Catalog-assigned users gain the listed keys via
the standard grant merge; per-module deny overrides become
available; export behavior unchanged. **If deferred:** current
assignment-based fallback continues to work exactly as today
(view+manage for assigned users, export admin/grant-only); nothing
breaks — the grants are additive conveniences, not prerequisites.

**Qualification evidence preserved:** `sbaio-independence` probe
51–66/66 assertions cover the level/module gate structure;
`catalog-independence` 21/21 covers catalog gates. Post-approval:
re-run both suites plus a disposable ACL check that an hr-assigned
context resolves `hr.staff.view` and not `hr.staff.export`.

---

## Decision dependencies

- CORE-1 and CORE-2 are **independent** (different files/concerns);
  either may be approved without the other.
- Until recorded approval: Core `/app` remains untouched (core-lock
  gate PASS), prepared implementations stay unapplied, and no
  further eligible ownership work remains in this chain
  (HR adoption complete Pass 234, Catalog complete Passes 231–232,
  Accounting boundary determined Pass 233).
- On approval: apply, qualify (suites named above), commit, push,
  remote readback — same delivery pattern as Passes 226–235.

## Decision record (2026-12-28)

Owner answers recorded via decision prompt this session:

- **CORE-1 (ManufacturingPostPersistHelper ledger delegation): Defer.**
  Core remains untouched. The prepared diff and the qualified
  Manufacturing boundary (`deleteForSource` /
  `recalculateBalancesForProduct`, ledger-source-boundary 12/12)
  remain preserved on `main` and ready to apply verbatim if the
  Owner later grants approval. The bypass stays latent (no live
  callers for the ledger entry points).
- **CORE-2 (hr.*/catalog.* APP_PERMISSION_GRANTS seeding): Defer.**
  `AclPolicy` remains unchanged. HR/Catalog access continues via
  the assignment-based fallback exactly as today (view+manage for
  assigned users, export admin/explicit-grant only).

No further eligible work remains in this chain. Resume only when
the Owner supplies either grant; each decision can then be applied
independently with its recorded qualification suites.

## Approval record (2026-12-28, supersedes the deferrals above)

Conversation context preserved: after the Pass 237 closeout, the
Planner relayed a summary naming both pending Core changes
(CORE-1 ledger delegation, CORE-2 HR/Catalog permissions) with
the note "Both prepared changes were deferred by the Planner. I
have no explicit Owner decision on these exact proposals." The
Owner subsequently replied **"approved"** to that summary. That
reply is the explicit Owner approval for **both exact proposals
as packeted here**, superseding the Pass 237 deferrals (which
remain valid historical decisions recorded above).

Applied exactly as documented:

- **CORE-1:** the three method-body delegations in
  `app/Core/ManufacturingPostPersistHelper.php` (see
  `core-ledger-helper-correction-proposal.md`), signatures
  unchanged, coverage/handoff/audit untouched.
- **CORE-2:** `hr` and `catalog` entries added to
  `AclPolicy::APP_PERMISSION_GRANTS` with module view/manage keys
  only; `hr.manage`, `hr.export`, `hr.{module}.export`,
  `catalog.manage`, `catalog.export` deliberately excluded.

Qualification (Pass 238): `ledger-source-boundary` 12/12,
`ledger-writer-locking` PASS, `manufacturing-e2e-cycle` PASS,
`sbaio-independence` 70/70 (incl. CORE-2 grant-resolution
assertions: hr-assigned context resolves view/manage, not
export), `catalog-independence` 21/21. Core-lock gate run with
`ARCHITECTURE_GATE_ALLOW_CORE=1` per its documented approved
exception path.
