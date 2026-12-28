# OH-AUTO3-SBAIO-004 — Staff Identity and Leave Authorization Architecture

**Date:** 2026-10-24  
**Baseline:** `cf71cdb66612fa2e5549de2ef51a3735fb521629`  
**Mode:** Read-only architecture and contract specification  
**Status:** Proposed architecture; owner decisions required  
**Implementation:** Not authorized

## 1. Purpose and architectural outcome

This document converts the accepted OH-AUTO3-002 findings into an
implementation-ready design. It is not another gap inventory. It fixes the
proposed identity, scope, lifecycle, audit, and Timecard integration model so
the next decision can approve, reject, or amend specific choices.

The design keeps business meaning in SBAIO modules, authorization filtering in
the existing ACL/assignment boundary, and the existing sensitive-provider
suppression intact. It does not authorize code, schema, migration, activation,
database, HTTP, or production work.

### Verified existing contracts

- `users.id` is the authenticated application identity used by `Auth`.
- `sbaio_staff.id` is the existing Staff record identifier.
- Existing Staff records do not contain a proven authenticated-user binding,
  organization/tenant boundary, or supervisor relationship.
- `sbaio_leave_requests.staff_id` is nullable and is not a proven ownership
  predicate.
- Existing Leave accepts browser-selected Staff/status values and is not a
  self-service authorization boundary.
- Approved Leave is consumed by Timecards.
- SBAIO sensitive personnel/Leave host contributions remain suppressed.
- App/module assignment and permissions are capability gates, not record scope.

### Proposed additions

- An SBAIO-owned, historical Staff identity-binding relation.
- A canonical Leave authorization service that resolves actor, organization,
  permission, and target-record scope before every operation.
- A finite Leave transition service with transactional immutable history.
- An approval-provenance requirement for Timecard Leave eligibility.
- A staged migration and acceptance sequence with explicit owner gates.

## 2. Authoritative identity contract

### 2.1 Identity keys and cardinality

| Concept | Authoritative value | Rule |
|---|---|---|
| Authenticated actor | `users.id` | Server-derived from the authenticated session; never supplied by the browser for authorization. |
| Staff identity | `sbaio_staff.id` | Stable domain record identifier; employee code, name, and email are attributes only. |
| Organization | Existing canonical organization identifier, once confirmed by Platform/SBAIO owners | Required for a binding and every Leave authorization decision. No string email/domain inference. |
| Binding | `sbaio_staff_identity_bindings.id` | Immutable identity of the relationship record. |

Recommended cardinality is one active binding per `(organization_id, user_id)`
and one active binding per `(organization_id, staff_id)`. Historical revoked
bindings remain retained. A user or Staff member may have multiple historical
bindings, but never multiple active bindings in the same organization.

### 2.2 Recommended binding relation

The preferred design is a separate SBAIO-owned binding relation rather than a
direct `users.email` match or an overloaded `sbaio_staff.user_id` column:

```text
sbaio_staff_identity_bindings
  id                         immutable binding id
  organization_id            required canonical organization key
  user_id                    required FK/reference to users.id
  staff_id                   required FK/reference to sbaio_staff.id
  binding_status             active | revoked
  effective_from             required timestamp
  revoked_at                 nullable timestamp
  revoked_by_user_id         nullable users.id
  revocation_reason          nullable bounded text
  created_at                 required timestamp
  created_by_user_id         required users.id
  updated_at                 required timestamp/version or equivalent
```

The table must enforce:

1. `organization_id`, `user_id`, and `staff_id` are non-null for a binding.
2. Referenced users and Staff records exist.
3. Active binding uniqueness for user and Staff within an organization.
4. `revoked_at` and `revoked_by_user_id` are both present for revoked rows.
5. A revoked binding cannot become active through an ordinary update; a new
   governed binding event is required.
6. Binding creation, replacement, and revocation are audited.
7. No uniqueness or identity guarantee is derived from email or employee code.

If the existing database engine cannot express conditional unique indexes,
the implementation must use a transaction-safe active-binding representation
(for example, a single current binding row plus immutable history) rather than
relying on application checks alone.

### 2.3 Binding authority and failure behavior

Binding creation, replacement, and revocation belong to an explicitly
authorized SBAIO administrator or Platform governance workflow. Employee
self-service cannot create or alter its own binding.

The resolver returns an explicit unavailable/denied result for:

- unauthenticated or inactive application account;
- missing binding;
- more than one active binding;
- revoked binding;
- inactive or terminated Staff record;
- organization mismatch;
- missing or ambiguous organization context;
- stale binding version or concurrent replacement.

No fallback to email, employee code, username, display name, or browser input
is permitted.

### 2.4 Reassignment and termination

- Account reassignment requires revoking the old binding and creating the new
  binding as one governed transaction.
- Historical Leave remains attached to its original Staff and organization;
  reassignment does not rewrite ownership.
- Account deactivation or Staff termination prevents new self-service actions.
- Historical reads require an explicit historical-read permission and retain
  the original binding evidence.
- Termination does not silently cancel, approve, or rewrite Leave.

## 3. Identity relationship diagram

```text
authenticated session
        |
        v
users.id  ---- account status / session validity
        |
        |  exact server-side binding lookup
        v
sbaio_staff_identity_bindings
  organization_id + user_id + staff_id + status + history
        |
        +----------------------+
        v                      v
sbaio_staff.id          organization boundary
        |
        v
sbaio_leave_requests.staff_id
        |
        v
Leave authorization + lifecycle + audit
        |
        v
Timecard eligibility only for verified approved Leave
```

## 4. Record-level authorization model

Authorization is evaluated in this order:

```text
authenticated actor
→ active account
→ app/module capability
→ effective organization scope
→ operation permission
→ target record existence
→ Staff binding / subordinate predicate
→ lifecycle/state predicate
→ transaction and audit preconditions
```

Failure at any step returns denial or unavailable state without revealing
whether an inaccessible record exists.

### 4.1 Permission and record-scope matrix

| Operation | Actor identity | Permission | Required record predicate | Failure behavior |
|---|---|---|---|---|
| Read own Leave | Authenticated user | `sbaio.leave.self.read` | Active binding; Leave `organization_id` and `staff_id` equal resolved binding | Empty/unavailable; no broad query |
| Submit own Leave | Authenticated user | `sbaio.leave.self.submit` | Active binding; target Staff equals binding; server assigns initial state | Deny before insert |
| Cancel own submitted Leave | Authenticated user | `sbaio.leave.self.cancel` | Own Staff and state `submitted`; cancellation policy permits it | Deny or idempotent no-op |
| Read team Leave | Authenticated supervisor | `sbaio.leave.team.read` | Same organization and target Staff belongs to an approved subordinate relation | Empty/deny; no guessed hierarchy |
| Approve Leave | Supervisor or administrator | `sbaio.leave.approve` | Same organization, subordinate/administrative scope, state `submitted`, actor is not requester | Deny before transition |
| Reject Leave | Supervisor or administrator | `sbaio.leave.reject` | Same as approval; rejection reason required | Deny before transition |
| Administrative Leave read | SBAIO administrator | `sbaio.leave.admin.read` | Explicit organization scope; no platform-admin inference | Deny or unavailable |
| Report/export | Explicit report authority | `sbaio.leave.report` / `sbaio.leave.export` | Query is constrained to actor's organization and approved scope | Deny; never export broad rows |
| Timecard consumption | Timecard service authority | Internal service contract, not a human permission | Verified approved provenance, same organization, valid Staff binding | Exclude and emit reconciliation finding |
| Binding administration | Governance actor | `sbaio.staff.identity.manage` | Organization administration scope | Deny and audit |

`platform_admin` may retain an emergency governance bypass only if Platform
and SBAIO owners explicitly approve its scope, audit requirements, and
non-self-service behavior. It must not be silently treated as a universal
Leave record permission.

### 4.2 Supervisor relation

Supervisor access requires an authoritative subordinate relation. A role label,
department name, branch name, or assignment scope alone is insufficient. The
relation must be organization-bound, effective-dated, and fail closed when
missing, duplicated, or stale.

## 5. Leave lifecycle contract

### 5.1 States

The canonical states are:

`draft`, `submitted`, `approved`, `rejected`, `cancelled`.

Employee self-service does not expose a client-controlled draft/status field.
The recommended first submission is server-created as `submitted`. `draft`
is reserved for an explicitly authorized internal preparation flow.

### 5.2 Legal transition table

| From | To | Authorized actor | Required conditions |
|---|---|---|---|
| `draft` | `submitted` | Requesting employee or authorized creator | Own/bounded Staff scope; valid dates; complete request |
| `submitted` | `approved` | Supervisor or administrator | Approval permission; subordinate/admin scope; requester is not actor; approval reason/policy satisfied |
| `submitted` | `rejected` | Supervisor or administrator | Rejection permission; scope; non-empty rejection reason |
| `submitted` | `cancelled` | Requesting employee, supervisor, or administrator according to policy | Scope; cancellation window; no conflicting finalized downstream effect |
| `rejected` | `submitted` | Requesting employee | Same owner; new revision; prior rejection retained |
| `approved` | `cancelled` | Supervisor or administrator only | Explicit cancellation policy; downstream reconciliation required |
| Any terminal state | Same state | Same authorized actor or idempotency key | Return existing outcome; never duplicate history |
| `approved` | `rejected` or `submitted` | None | Forbidden; use an explicit reversal/cancellation policy instead |
| `cancelled` | Any active state | None | Forbidden; create a new request instead |

The initial implementation should support `submitted` self-service only. The
approval and rejection transitions require the later supervisor stage.

### 5.3 Transition invariants

Every transition must:

1. Resolve the actor and target scope server-side.
2. Lock or version-check the Leave row.
3. Validate the exact current state and legal transition.
4. Write the state change and immutable history in one transaction.
5. Record actor user ID, resolved Staff ID where applicable, organization,
   timestamp, previous state, next state, reason, and request/idempotency key.
6. Reject stale versions without silently retrying against a new state.
7. Be idempotent for a repeated request key.
8. Never permit employee self-approval.

## 6. Audit and idempotency contract

The existing `approved_by='system'` style attribution is insufficient for the
new workflow. Proposed immutable history relation:

```text
sbaio_leave_transition_history
  id, organization_id, leave_request_id, revision
  from_status, to_status
  actor_user_id, actor_staff_id nullable
  reason, request_idempotency_key
  created_at
```

Recommended uniqueness is `(leave_request_id, revision)` and, where the
request protocol supports it, `(actor_user_id, request_idempotency_key)`.
History is append-only. Corrections create a new event; they do not edit or
delete prior events.

## 7. Timecard integration contract

### 7.1 Eligibility matrix

| Leave state / provenance | Timecard eligibility | Required behavior |
|---|---|---|
| `draft` | No | Ignore for generation |
| `submitted` | No | Ignore; remains pending workflow |
| `rejected` | No | Ignore; retain history |
| `cancelled` | No | Ignore; reconcile prior derived effects if any |
| `approved` with verified transition history and active binding | Yes | Same organization/Staff/date scope; idempotent application |
| `approved` without verifiable approval history | No automatic eligibility | Quarantine/reconciliation finding; never silently trust |
| Approval later cancelled/reversed | Not eligible going forward | Reconcile unfinalized generated timecards; preserve finalized history and create adjustment evidence |

### 7.2 Generation and replay rules

- Timecard generation must consume only approved Leave with verified approval
  provenance and a valid organization/Staff binding.
- Re-running generation must not duplicate Leave effects. The implementation
  needs a stable source/revision key or equivalent existing idempotency boundary.
- A finalized Timecard is never silently deleted or rewritten. A reversal
  produces a governed reconciliation/adjustment record.
- Historical Leave remains preserved even when excluded from future generation.
- Legacy approved rows without history are reported separately and require an
  explicit reconciliation decision; they are not automatically approved or
  deleted.

The exact integration mechanism—new provenance columns, a source-link table,
or an existing Timecard source contract—requires Timecards owner approval
after schema inspection. This document fixes the behavior, not the physical
storage choice.

## 8. Schema and API change inventory

### Proposed schema additions, not authorized

1. Identity binding relation with active uniqueness and revocation history.
2. Required organization identity on Leave or an equivalent immutable
   organization binding.
3. Leave requester/provenance fields if the existing table cannot derive them
   from the binding at query time.
4. Finite status enforcement and optimistic version/revision field.
5. Immutable transition history.
6. Timecard source/reconciliation provenance if current schema lacks it.

No migration should be written until SBAIO, Platform, and Timecards owners
approve the physical model and legacy-data policy.

### Proposed service/API boundaries

- `StaffIdentityBindingResolver` — server-side user-to-Staff resolution.
- `StaffIdentityBindingAdminService` — governed create/revoke/reassign.
- `LeaveAuthorizationService` — actor, organization, permission, and record
  predicate resolution.
- `LeaveLifecycleService` — legal transitions, locking/versioning, idempotency,
  and history.
- `LeaveTimecardEligibilityService` — approved/provenance eligibility and
  reconciliation findings.
- Existing Leave controllers should become thin adapters; they must not own
  identity or transition policy.
- Existing sensitive host providers remain suppressed.

## 9. Staged implementation plan

| Stage | Owner | Proposed components | Dependencies | Security invariant | Verification / rollback gate |
|---:|---|---|---|---|---|
| 1. Identity binding governance | SBAIO + Platform | Binding schema, resolver, admin service | Canonical organization authority | No email/employee-code fallback; one active binding | Fixture identity matrix; migration rollback before activation |
| 2. Record authorization | SBAIO + ACL/Platform | `LeaveAuthorizationService`, permission catalog | Stage 1 binding and subordinate relation | Every query/action has actor, scope, target, permission | Deny matrix; no broad rows on missing/ambiguous identity |
| 3. Self-service lifecycle | SBAIO Leave | Thin `/u/{username}/sbaio` adapter, lifecycle service | Stages 1–2; approved Leave schema | Server-owned `submitted`; no self-approval | Static/fixture transition and concurrency tests; no route exposure until pass |
| 4. Supervisor approval/audit | SBAIO + Platform audit owner | Approval queue, transition history | Supervisor relation and audit contract | Approval scope and actor are independently proven | Transition/audit/idempotency tests; rollback preserves history |
| 5. Timecard integration | SBAIO Timecards + Leave | Eligibility/reconciliation adapter | Provenance and legacy policy | Only verified approved Leave affects generation | Replay, duplicate, reversal, and legacy quarantine tests |
| 6. Disposable acceptance/rollout | Runner/release owners | Attested staged source/database/runtime | All prior stages accepted | Installed/production targets never used implicitly | Disposable runtime and HTTP matrix; separate production approval |

No stage is authorized by OH-AUTO3-SBAIO-004.

## 10. Security acceptance-test specification

The future database-free probe must test pure resolver/service seams and source
contracts before any disposable runtime work:

### Identity

- missing user;
- inactive user;
- missing binding;
- duplicate active user binding;
- duplicate active Staff binding;
- revoked binding;
- inactive/terminated Staff;
- organization mismatch;
- stale binding version;
- no email or employee-code fallback.

### Authorization

- employee sees only own organization-bound rows;
- employee cannot select another Staff ID;
- supervisor sees only explicit subordinates;
- unrelated supervisor is denied;
- administrator is constrained to explicit organization permission;
- report/export uses the same record predicate;
- missing permission and missing scope fail closed;
- anonymous/display/read-only profiles receive no mutation authority.

### Lifecycle and audit

- self-submit always creates `submitted`;
- employee cannot approve;
- illegal transitions are rejected;
- rejection requires the defined reason;
- cancellation restrictions hold;
- stale version is rejected;
- repeated idempotency key does not duplicate history;
- transition and audit writes are atomic in the service contract.

### Timecards

- only verified approved Leave is eligible;
- all other states are excluded;
- legacy approved-without-history is quarantined;
- approval reversal produces reconciliation evidence;
- replay is idempotent;
- finalized Timecards are preserved.

Disposable runtime acceptance, if later authorized, must additionally prove
actual schema constraints, concurrent transitions, rollback, source-data
preservation, and authenticated `/u/*` confinement. It must remain separate
from production acceptance.

## 11. Owner decision register

### Recommended architecture

1. Separate historical binding relation, not email matching or a single
   mutable user field.
2. `users.id` and `sbaio_staff.id` are the only identity keys.
3. Organization is mandatory for every binding and Leave authorization.
4. Central SBAIO authorization and lifecycle services own business policy.
5. Self-service creates server-owned `submitted` requests only.
6. Transition history is append-only and approval provenance is mandatory for
   Timecard eligibility.
7. Legacy approved rows without provenance are quarantined, not trusted,
   deleted, or silently rewritten.

### Alternatives rejected or not recommended

| Alternative | Decision | Consequence |
|---|---|---|
| Match `users.email` to Staff email | Reject | Nullable/nonunique; permits ambiguity and reassignment errors |
| Match employee code or name | Reject | Not authenticated identity; not unique or immutable |
| Add only `sbaio_staff.user_id` | Not recommended | Weak historical reassignment/audit model; organization scope remains unresolved |
| Use generic app permission as record scope | Reject | App access does not identify Staff ownership or subordinates |
| Hide browser `staff_id`/status fields | Reject | Client presentation is not authorization |
| Trust existing `approved` rows | Reject | Approval provenance is absent and affects Timecards |
| Hard-delete or rewrite legacy Leave | Reject | Destroys historical evidence and may corrupt Timecard interpretation |

### SBAIO owner decisions required

1. Approve the binding relation and exactly-one active cardinality.
2. Define Staff employment states that permit binding and self-service.
3. Approve the organization identifier and supervisor relation source.
4. Approve Leave date/overlap rules and cancellation window.
5. Approve employee, supervisor, administrator, report, and export permissions.
6. Approve whether `draft` is persisted or reserved for internal preparation.

### Platform/ACL decisions required

1. Confirm the canonical organization/scope authority.
2. Approve permission catalog names without adding new ACL presentation fields.
3. Define the governance authority and audit requirements for binding changes.
4. Confirm platform-admin behavior is explicit and audited, not an implicit
   business-record bypass.

### Timecards and historical-data decisions required

1. Approve the physical approval-provenance source of truth.
2. Define legacy approved-row quarantine and review ownership.
3. Define reconciliation for cancelled/reversed Leave and finalized Timecards.
4. Approve replay/idempotency keys for Leave-derived Timecard effects.

### Unresolved blockers

- No canonical organization/tenant source was verified for the Staff domain.
- No authoritative supervisor/subordinate relation was verified.
- Existing Leave schema does not prove requester or approval provenance.
- Existing Timecard schema/integration must be inspected before selecting the
  physical reconciliation design.
- The open SBAIO database incident remains a separate boundary; it is not
  resolved by this architecture document.

## 12. Final decision boundary

OH-AUTO3-SBAIO-004 delivers the recommended architecture and explicit owner
decision register. It does not authorize implementation.

The next permissible step is Planner and owner review of the decisions above.
Only after acceptance may a separate implementation assignment be created for
Stage 1. Leave self-service, supervisor approval, Timecard integration, module
activation, disposable runtime execution, and production rollout remain
unauthorized.

No database, SQL, migration, browser, HTTP, Core, provider restoration,
activation, deployment, commit, or push operation occurred while preparing
this specification.
