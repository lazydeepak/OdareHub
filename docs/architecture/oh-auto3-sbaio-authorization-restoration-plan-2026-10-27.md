# OH-AUTO3-SBAIO-AUTHORIZATION-RESTORATION-PLAN-001

**Date:** 2026-10-27  
**Baseline:** `2ca75b8cd3ebeb7d0d64a0e1f4c13236da52222c`  
**Mode:** Read-only investigation and documentation  
**Status:** **BLOCKED — owner decisions required; implementation not authorized**

## 1. Executive outcome

SBAIO protected business functionality must remain fail-closed. The repository
proves application/module access and several containment boundaries, but it
does not yet prove the record-level identity, organization, supervisor,
permission, lifecycle, approval-provenance, or bulk-operation contracts needed
to restore personnel, payroll, Leave, Timecard, dashboard, report, export, or
import capabilities safely.

The minimum restoration path is:

1. approve the identity and organization authority model;
2. implement and verify identity-binding governance only;
3. define record-level visibility and mutation predicates;
4. define Leave lifecycle and immutable approval history;
5. reconcile legacy approved Leave before Timecard integration;
6. restore each read, write, export, widget, dashboard, and bulk-I/O surface
   only after its specific contract passes.

No step below authorizes implementation. In particular, owner approval of this
plan is not permission to change code, schema, ACL, identity binding, routes,
module activation, database state, or deployment.

## 2. Baseline and evidence boundary

Baseline verification at the start of this assessment:

```text
HEAD       = 2ca75b8cd3ebeb7d0d64a0e1f4c13236da52222c
origin/main = 2ca75b8cd3ebeb7d0d64a0e1f4c13236da52222c
```

The assessment used source and existing architecture records only. It did not
connect to an installed database, inspect live rows, execute an import, run a
live authenticated test, reactivate a module, deploy, or alter production
state. Existing unrelated working-tree artifacts were preserved.

### Authoritative evidence reviewed

| Evidence | Contribution |
|---|---|
| `oh-auto3-002-sbaio-staff-identity-leave-authorization-contract-2026-10-22.md` | Confirms missing authenticated-user-to-Staff binding and unsafe Leave record scope. |
| `oh-auto3-004-sbaio-identity-leave-architecture-2026-10-24.md` | Defines the proposed identity, organization, lifecycle, audit, Timecard, and staged model. |
| `oh-auto3-005-sbaio-architecture-decision-closure-2026-10-24.md` | Reconciles required owner approvals and confirms Stage 1 is implementation-blocked. |
| `engineering/SBAIO/decisions.md` and `work.md` | Records current fail-closed containment for sensitive SBAIO surfaces. |
| Current Shell/SBAIO Data Exchange boundaries | Confirms SBAIO import admission and queued approval are fail-closed pending a mutation contract. |

Recommendations in those records are treated as proposals, not approvals.

## 3. Current protected capability state

The following capabilities remain unavailable or contained until an explicit
owner-approved record-level contract exists:

| Capability family | Current safe state | Restoration prerequisite |
|---|---|---|
| Staff, Attendance, Leave, Payroll, Schedules, Timecards indexes | Fail closed | Record-level visibility contract using verified identity and scope. |
| Personnel/payroll HTML reports and CSV exports | Fail closed | Matching read/export predicates; projections must remain explicit. |
| Personnel/payroll POST mutations | Fail closed before controller/service/SQL dispatch | Identity, scope, permission, lifecycle, CSRF, and audit contract. |
| Central dashboard and operator widgets | Sensitive data suppressed | Provider-specific visibility contract; no inferred empty state. |
| Payroll parity | Fail closed before sensitive service/SQL | Personnel/payroll visibility and scope contract. |
| SBAIO suite import/export/restore/backup routes | Fail closed before side effects | Bulk-I/O actor, package/record scope, approval, and audit contract. |
| SBAIO Attendance/Timecard Data Exchange adapters and queued approvals | Fail closed by owner admission | Personnel mutation contract plus current-definition and finalization integrity. |
| Customers, Tasks, Notices, Expenses, Sales | Existing bounded paths remain outside this restoration plan | No restoration authorization inferred for unrelated capabilities. |

Containment is not evidence that the future policy is decided, and existing
app access, module assignment, role labels, or `platform_admin` status do not
establish business-record authority.

## 4. Non-negotiable authorization laws

These are acceptance constraints for any future implementation assignment:

1. `users.id` is the authenticated actor key; never infer identity from email,
   employee code, name, role label, department, branch, or app assignment.
2. Every personnel operation resolves one active, unambiguous Staff binding
   and one authoritative organization context server-side.
3. Missing, duplicate, revoked, stale, inactive, or mismatched evidence fails
   closed before broad Staff/Leave reads or mutations.
4. App/module permission is necessary but not sufficient for record-level
   visibility or mutation.
5. `platform_admin` is not an automatic business-record bypass.
6. Supervisor scope requires an explicit effective-dated subordinate relation;
   it must not be inferred from descriptive Staff fields.
7. Browser-supplied Staff IDs, statuses, approvers, organization IDs, and
   audit actors are not authorization inputs.
8. Read, HTML report, CSV export, dashboard, widget, mutation, and bulk-I/O
   paths must use compatible, explicit predicates; one surface cannot silently
   broaden another.
9. Leave status is server-owned, finite, concurrency-safe, idempotent, and
   append-only audited.
10. Timecard generation trusts only verifiable approval provenance and an active
    binding; legacy `approved` text alone is insufficient.
11. Historical records are preserved. Unverified legacy rows are quarantined or
    reviewed, never silently rewritten, deleted, or auto-approved.
12. No restoration is activated until database-free proofs, disposable runtime
    acceptance, rollback evidence, and a separately approved rollout exist.

## 5. Minimum owner decision register

No item below is approved by this plan. Each decision must be recorded by the
named owner before its dependent stage can begin.

### Gate A — Identity and organization foundation

| ID | Decision required | Required owner(s) | Default if unresolved |
|---|---|---|---|
| A-001 | Platform owns the `users.id` identity reference/account-validity contract; SBAIO Staff owns binding policy and business meaning. | SBAIO, Platform identity/governance, ACL where permissions change | No self-service or personnel restoration. |
| A-002 | Select the canonical organization/tenant authority and define its relationship to Staff and Leave. Do not invent a local tenant key. | Platform organization/governance, organization/data owner, SBAIO | No organization-scoped binding or record access. |
| A-003 | Approve a separate historical binding relation with exactly one active user binding and one active Staff binding per organization, revocation, effective dates, and immutable history. | SBAIO Staff, Platform, ACL | No identity binding or backfill. |
| A-004 | Define Staff employment/active states eligible for binding and the authority, audit, and revocation/reassignment procedure. | SBAIO Staff, Platform governance | Unclear or inactive Staff remains unbound. |
| A-005 | Approve binding-administration permission names and confirm no new ACL presentation/layout field is required. | ACL/Platform, SBAIO | Binding administration unavailable. |

### Gate B — Record visibility, supervisor scope, and administration

| ID | Decision required | Required owner(s) | Default if unresolved |
|---|---|---|---|
| B-001 | Define employee self-scope: only the active organization-bound Staff record. | SBAIO Leave/Staff, Platform/ACL | No employee record reads or writes. |
| B-002 | Identify and approve the authoritative effective-dated supervisor/subordinate relation. | SBAIO, organization owner, Platform/ACL | No supervisor queue, approval, or subordinate visibility. |
| B-003 | Approve distinct employee, supervisor, administrator, report, export, widget, and bulk-I/O permissions with record predicates. | SBAIO, ACL/Platform | Existing containment remains. |
| B-004 | Define explicit organization-scoped administrative override, actor audit, and limits; reject implicit platform-admin bypass. | SBAIO, Platform/ACL, audit owner | No administrative personnel access. |
| B-005 | Approve the same scope contract for indexes, reports, CSV, dashboards, widgets, parity, and click-through actions. | SBAIO, Shell/Platform for composition boundary | No sensitive surface restoration. |

### Gate C — Leave lifecycle and audit

| ID | Decision required | Required owner(s) | Default if unresolved |
|---|---|---|---|
| C-001 | Approve finite states: `draft`, `submitted`, `approved`, `rejected`, `cancelled`, and legal transitions. | SBAIO Leave | No Leave lifecycle restoration. |
| C-002 | Decide whether `draft` is internal-only or persistable; self-service submission must be server-owned as `submitted`. | SBAIO Leave | No browser-controlled draft/status behavior. |
| C-003 | Approve date/overlap rules, cancellation window, rejection reason, resubmission/revision semantics. | SBAIO Leave, Timecards for downstream effects | No Leave writes. |
| C-004 | Require locking or version checks, one transaction, idempotency keys, and append-only actor-attributed transition history. | SBAIO Leave, Platform audit/data governance | No transition service or route exposure. |
| C-005 | Confirm employee self-approval is impossible and approval is separate from binding administration. | SBAIO Leave, ACL/Platform | No approval action. |

### Gate D — Timecard and historical-data policy

| ID | Decision required | Required owner(s) | Default if unresolved |
|---|---|---|---|
| D-001 | Approve verifiable approval provenance as a required Timecard eligibility input. | Timecards, Leave, Platform audit | Existing `approved` rows are not newly eligible. |
| D-002 | Define quarantine/reconciliation treatment for legacy approved rows without provenance. | Timecards, Leave, Platform/data governance | Preserve rows; exclude from automatic new eligibility. |
| D-003 | Define cancellation/reversal handling for unfinalized and finalized Timecards. | Timecards, Leave, data governance | No automatic reversal or destructive correction. |
| D-004 | Approve stable source/revision identity and replay/idempotency rules. | Timecards, Leave | No integration activation. |

### Gate E — Bulk-I/O and provider restoration

| ID | Decision required | Required owner(s) | Default if unresolved |
|---|---|---|---|
| E-001 | Define actor, organization, record/package visibility, approval, audit, and download rules for import/export/restore/backup operations. | SBAIO, Platform/ACL, data governance | Suite bulk-I/O remains blocked. |
| E-002 | Define which personnel/payroll adapters and providers may be restored, with explicit read versus mutation contracts. | SBAIO module owners, Shell/Platform | Providers remain suppressed. |
| E-003 | Confirm queued approval ownership, current-definition admission, claim/finalization evidence, and uncertain-state handling. | SBAIO, Shell, data governance | Jobs cannot execute or report unverified success. |

## 6. Staged restoration sequence

| Stage | Scope permitted after gate | Must remain excluded | Required evidence before next gate |
|---:|---|---|---|
| 0. Preserve containment | Documentation, source inventory, owner review, database-free probes only. | All runtime restoration and schema/database work. | Baseline and decision register remain stable; no unresolved authority is guessed. |
| 1. Identity-binding governance | Only binding storage/resolver/admin contract after A approvals. | Leave UI/writes, supervisor logic, Timecards, providers, dashboards, bulk-I/O. | Pure identity matrix, uniqueness/concurrency design, revocation, actor audit, rollback plan. |
| 2. Record authorization | Central read/write/export predicates after A+B approvals. | Leave lifecycle transitions and sensitive provider activation until their gates. | Deny matrix across missing/ambiguous identity, organization, permission, and scope; no broad reads. |
| 3. Leave self-service | Employee-owned read and server-owned `submitted` creation only after C approvals. | Approval queue, supervisor actions, Timecard effects, broad admin reads. | Lifecycle, concurrency, idempotency, audit, route confinement, and mutation probes. |
| 4. Supervisor/admin workflow | Explicit subordinate queue and organization-scoped approval after B/C approvals. | Implicit role/admin bypass and unproven relation inference. | Actor/scope/transition/audit tests, including unrelated supervisor denial. |
| 5. Timecard integration | Verified-approved Leave eligibility and governed reconciliation after D approvals. | Trusting status text alone; destructive historical rewrite. | Provenance, quarantine, replay, reversal, duplicate, and finalized-history tests. |
| 6. Surface restoration | Re-enable only individually approved indexes, reports, exports, widgets, dashboards, parity, and providers. | Any surface without the matching predicate and owner evidence. | Per-surface projection/privacy tests and parity with mutation/read scope. |
| 7. Bulk-I/O restoration | Re-enable specific import/export/restore/backup operations after E approvals. | Unbounded package/file/record access or unverified approval. | Database-free policy proof, disposable runtime, audit, rollback, and finalization tests. |
| 8. Disposable acceptance and rollout | Separately authorized staged source/database/runtime only after all prior gates. | Installed database, production deployment, activation without release approval. | Attested disposable concurrency/rollback/HTTP evidence, backup/restore plan, release authority. |

## 7. Fail-closed behavior matrix

| Missing or contradictory evidence | Required behavior |
|---|---|
| No authenticated user | Deny before Staff/Leave/personnel query. |
| No active binding, duplicate active binding, revoked/stale binding | Deny; never fall back to email/code/name or broad Staff data. |
| Inactive/terminated Staff or invalid organization | Deny and retain an auditable diagnostic; do not auto-rebind. |
| Missing permission or missing scope | Deny; do not use role label, app assignment, or interaction profile as scope. |
| No supervisor relation or ambiguous relation | Deny subordinate access and approval. |
| Legacy approved Leave without provenance | Preserve and classify for review; exclude from new automatic Timecard eligibility. |
| Invalid Leave transition or stale version | Reject without retrying against a new state; preserve history. |
| Bulk-I/O actor/package/record authority unavailable | Reject before file read, upload, parse, SQL, restore, or download. |
| Queued execution claim/finalization not verified | Keep state uncertain/processing as applicable; never report success, retry, or recover automatically. |

## 8. Validation and rollback contract

Validation must proceed in this order:

1. documentation/source contract review;
2. database-free pure fixtures and static boundary probes;
3. isolated disposable source root and independently attested disposable
   database, only under a separate authorization;
4. authenticated disposable HTTP/runtime acceptance;
5. independent backup, rollback, monitoring, and release review;
6. production approval and activation as a separate decision.

No installed database or existing data may be used as a test target for this
plan. Migrations, if later authorized, must be reversible, owner-scoped, and
must preserve Staff, Leave, Timecard, audit, and historical business records.
Ambiguous identity candidates remain unbound. Rollback removes only newly
created restoration artifacts after reference checks; it does not delete or
rewrite historical business data.

## 9. GO / BLOCKED verdict

**GO for owner review and decision reconciliation.** The plan is sufficiently
defined to present the minimum decisions and staged sequence.

**BLOCKED for implementation, restoration, activation, database work, and
deployment.** The canonical organization source, identity-binding ownership,
supervisor authority, permission/scope predicates, Leave lifecycle/provenance,
legacy Timecard treatment, and bulk-I/O authority remain unresolved. Existing
SBAIO containment must remain in force until the relevant gates are approved
and independently verified.

## 10. Explicitly not authorized by this plan

- application, Shell, Platform, ACL, or Core code changes;
- permissions, identity binding, organization fields, supervisor relations, or
  schema/migration creation;
- database connections, SQL, row inspection, imports, exports, restore, or
  backup download;
- Leave, Staff, Payroll, Attendance, Timecard, dashboard, report, widget, or
  provider reactivation;
- live browser/HTTP tests, deployment, release, activation, or production
  rollout;
- automatic retries, recovery mutation, legacy-row rewriting, or deletion;
- inference of any owner decision from this document or prior recommendation.
