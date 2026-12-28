# OH-AUTO3-SBAIO-005 — Architecture Decision Closure and Implementation Readiness

**Date:** 2026-10-24  
**Baseline:** `cf71cdb66612fa2e5549de2ef51a3735fb521629`  
**Mode:** Read-only decision reconciliation  
**Status:** Approval-ready; implementation remains blocked  
**Source specification:** `docs/architecture/oh-auto3-004-sbaio-identity-leave-architecture-2026-10-24.md`

## 1. Executive decision

OH-AUTO3-SBAIO-004 is coherent as a target architecture, but four physical
and governance choices prevent implementation authorization:

1. ownership of the `users.id` to `sbaio_staff.id` binding;
2. the authoritative organization/scope model;
3. the source of supervisor authority and administrative override policy; and
4. treatment of approved Leave and Timecards without verifiable approval
   provenance.

The minimum viable first implementation is **identity-binding governance only**.
It must not include Leave UI, Leave writes, lifecycle transitions, supervisor
approval, Timecard reads/writes, provider restoration, or production rollout.

### Verdict

| Layer | Verdict |
|---|---|
| Architecture coherence | **READY for owner decision** |
| Stage 1 implementation contract | **READY in shape, pending owner approvals** |
| Stage 1 execution | **BLOCKED** |
| Leave self-service | **BLOCKED** |
| Supervisor approval | **BLOCKED** |
| Timecard integration | **BLOCKED** |
| Production readiness | **NOT ESTABLISHED** |

No owner decision is marked approved by this document.

## 2. Source-reviewed assessment

### 2.1 Confirmed repository evidence

| Contract | Source evidence | Consequence |
|---|---|---|
| Auth identity | `Auth` resolves the authenticated application user; the proposed authoritative actor key is `users.id`. | Suitable actor key; no direct Staff ownership is provided. |
| Staff schema | `apps/SBAIO/modules/Staff/install.php` defines `sbaio_staff.id`, nullable email/employee code, employment/status fields, and no `user_id`, organization, or supervisor field. | Email/code matching is unsafe; binding is missing. |
| Leave schema | `apps/SBAIO/modules/Leave/install.php` defines nullable `staff_id`, free-form `leave_status`, `approved_by`, and `approved_at`; no requester, organization, transition history, or approval event relation exists. | Existing Leave is not a record-level self-service contract. |
| Leave access | Existing route/controller boundary provides app/module access and accepts browser-selected Staff/status values. | App access cannot substitute for record scope. |
| Timecard generation | `TimecardGenerationService` selects `sbaio_leave_requests` where `leave_status = 'approved'`. | Approved status currently implies eligibility without provenance. |
| Timecard detail reads | `TimecardService` selects approved Leave by numeric `staff_id` and date range. | Eligibility and ownership must be strengthened before integration claims. |
| ACL/composition | Existing architecture separates ACL authority from Workspace Profile/rendering; no new ACL presentation field is permitted. | Record policy belongs to SBAIO/Platform contracts, not Shell composition. |
| Database evidence | No database connection or SQL was used for this assessment. | Physical data population, existing row counts, and installed schema state remain unverified. |

### 2.2 What OH-AUTO3-SBAIO-004 correctly established

- `users.id` and `sbaio_staff.id` are the correct identity key candidates.
- A separate historical binding is safer than email matching or an overloaded
  Staff field.
- Active uniqueness, revocation, and fail-closed ambiguity handling are needed.
- App/module permission is not record-level Staff or Leave authority.
- Leave status must be server-owned and transitions must be finite.
- Approval history must be immutable and actor-attributed.
- Timecard consumption cannot automatically trust legacy `approved` rows.

### 2.3 Contradictions and assumptions corrected here

| Issue | Finding | Resolution |
|---|---|---|
| Organization assumed as a required field | No authoritative organization/tenant model was verified in the reviewed Staff schema or Timecard queries. | Organization is a hard prerequisite, not an assumed Stage 1 column value. Platform must identify or approve its canonical source first. |
| SBAIO ownership of identity semantics | SBAIO may own the business binding relation, but it must not redefine Platform identity or foreign-key semantics. | Platform owns the identity reference contract; SBAIO owns the Staff binding policy and relation subject to Platform approval. |
| Conditional unique indexes | The architecture names active uniqueness but does not know the installed engine/schema strategy. | Migration must use database-enforced uniqueness or an owner-approved current-row/history representation with transactional enforcement; application-only checks are insufficient. |
| Supervisor relation | No authoritative subordinate relation was verified. | No supervisor access may be inferred from role labels, department, branch, or generic assignment scope. A relation source must be approved separately. |
| Timecard provenance | Current generation trusts `approved` status alone. | New eligibility must require verifiable approval provenance; the existing path cannot be called safe until Stage 5 changes are accepted. |
| `draft` state | Existing Leave defaults to `draft`, but self-service behavior is not defined. | Stage 1 does not touch Leave state. Later owner decision must choose persisted draft versus server-created submitted requests. |
| Platform administrator bypass | Existing platform-admin bypass is an app-access mechanism, not proof of business-record authority. | Any Leave override must be explicit, scoped, audited, and separately approved. |

## 3. Decision register

### D-001 — Binding ownership and identity authority

**Existing evidence:** `users.id` is the authenticated application identity;
Staff has no user binding. Core/Platform identity semantics are outside SBAIO.

**Recommended choice:**

- Platform owns the contract for referencing `users.id` and account validity.
- SBAIO Staff owns `sbaio_staff_identity_bindings`, binding policy, Staff
  eligibility, revocation, and business audit semantics.
- Binding administration is exposed only through an SBAIO-owned governance
  service after Platform/ACL approval of the authority boundary.
- The binding is historical and append-only in effect; active replacement is a
  revoke-and-create operation, not an ordinary update.

**Alternatives and consequences:**

| Alternative | Consequence | Decision |
|---|---|---|
| Match email or employee code | Nullable/nonunique, vulnerable to reassignment and ambiguity | Reject |
| Add only `sbaio_staff.user_id` | Simpler but weak historical reassignment and organization audit model | Not recommended |
| Let ACL own Staff binding | Conflates platform identity authorization with SBAIO business identity | Reject |
| Separate binding relation | Preserves history and lets SBAIO own domain meaning while Platform owns user identity | Recommended |

**Responsible owner:** SBAIO Staff for binding policy; Platform for identity
reference and account-validity contract.

**Required approval:** SBAIO owner + Platform identity/governance owner + ACL
owner where permission catalog changes are involved.

**Dependencies:** Canonical organization key, Staff active-state policy,
transactional uniqueness, audit authority.

**Risk if deferred:** No safe self-service ownership; any fallback risks
cross-staff disclosure or unauthorized Leave creation.

### D-002 — Organization and tenant scope

**Existing evidence:** Staff schema has no organization/tenant column; the
reviewed Timecard queries are Staff/date based; no authoritative organization
source was established in this assessment.

**Recommended choice:**

1. Reuse an existing Platform organization/tenant authority if one can be
   identified and its relationship to SBAIO Staff is approved.
2. If no such authority exists, Platform must define the canonical organization
   contract before SBAIO adds an organization-bound binding or Leave record.
3. Do not invent `organization_id` as an ungoverned local integer or infer it
   from email domains, branch names, departments, or current assignment JSON.

**Alternatives and consequences:**

| Alternative | Consequence | Decision |
|---|---|---|
| Reuse verified Platform organization | Consistent cross-domain scope and no duplicate tenant authority | Preferred if verified |
| SBAIO-local organization table | Creates a second tenant authority and cross-domain mismatch risk | Reject unless Platform explicitly delegates ownership |
| Nullable organization during migration | Leaves authorization ambiguous and permits cross-context reads | Reject for active self-service |
| Email/domain/branch inference | Not durable authorization | Reject |

**Responsible owner:** Platform organization/governance owner, with SBAIO
acceptance of the Staff relationship.

**Required approval:** Platform approval is mandatory; SBAIO approval is also
required for business use.

**Dependencies:** Binding schema, Leave organization provenance, Timecard scope,
report/export predicates.

**Risk if deferred:** A fabricated or missing organization boundary creates false
authorization confidence and possible cross-tenant leakage.

### D-003 — Supervisor authority and administrative override

**Existing evidence:** No authoritative supervisor/subordinate relation was
verified. Staff `role_label`, `department_name`, and `branch_name` are descriptive
fields, not authorization contracts.

**Recommended choice:**

- Employee self-service uses only the exact active binding.
- Supervisor access requires an explicit organization-bound, effective-dated
  subordinate relation with deterministic uniqueness.
- Supervisor approval requires a distinct permission and cannot be inferred
  from a role label or app assignment.
- Administrative access requires an explicit organization-scoped Leave
  permission. `platform_admin` is not automatically a business-record bypass.
- Binding administration is separate from Leave approval.

If no reusable Platform relation exists, SBAIO Staff should own a dedicated
effective-dated reporting relation, subject to Platform scope approval. That
relation is not part of the minimum Stage 1 implementation.

**Alternatives and consequences:**

| Alternative | Consequence | Decision |
|---|---|---|
| Infer supervisor from `role_label` | No durable scope or collision handling | Reject |
| Infer from department/branch | Overbroad and not a reporting relation | Reject |
| Use generic `leader` authority | Role does not identify target records | Reject |
| Explicit subordinate relation + permission | Enforceable and testable | Recommended |
| Platform-admin universal override | Broadens sensitive business access silently | Reject pending explicit exception policy |

**Responsible owner:** SBAIO Staff/Leave for relation meaning; ACL/Platform for
permission and scope enforcement.

**Required approval:** SBAIO owner + Platform/ACL owner.

**Dependencies:** Organization model, relation lifecycle, audit, approval queue.

**Risk if deferred:** Supervisor approval either cannot operate or becomes an
unbounded Staff-wide capability.

### D-004 — Leave lifecycle enforcement

**Existing evidence:** Leave currently has a `leave_status` column defaulting to
`draft`; source evidence does not establish a complete transition service or
immutable event history.

**Recommended choice:**

- Employee self-service creates `submitted` server-side; browser status is
  ignored/rejected.
- Legal states are `draft`, `submitted`, `approved`, `rejected`, `cancelled`.
- Only an explicitly authorized internal creator may create `draft`.
- Employees may not approve their own requests.
- State changes use row locking or optimistic version checks, one transaction,
  an idempotency key, and append-only history.
- Rejection requires a reason. Approved reversal uses cancellation/reversal,
  not an illegal transition to rejected/submitted.
- Rejected resubmission creates a new revision or governed resubmission event;
  prior history remains immutable.

**Alternatives and consequences:**

| Alternative | Consequence | Decision |
|---|---|---|
| Free-form status POST | Self-approval and invalid transitions remain possible | Reject |
| Client-hidden status field | Not a security boundary | Reject |
| Direct approved creation | No independent decision actor | Reject |
| Server-owned submitted + finite transition service | Supports employee workflow and later approval safely | Recommended |

**Responsible owner:** SBAIO Leave.

**Required approval:** SBAIO owner; Platform/ACL approval for permission names;
Timecards owner for reversal effects.

**Dependencies:** D-001, D-002, D-003, audit history, date/overlap policy.

**Risk if deferred:** Unsafe status writes can contaminate Timecard generation.

### D-005 — Legacy approved Leave and Timecard handling

**Existing evidence:** `TimecardGenerationService` and `TimecardService` select
Leave rows by `leave_status = 'approved'`; current Leave fields do not prove an
approval event or requester identity.

**Recommended choice:**

- A row is eligible for future Timecard generation only when its approval
  provenance, Staff binding, organization scope, date range, and current state
  are verifiable.
- Existing `approved` rows without verifiable provenance are classified as
  `legacy_unverified` for reconciliation and excluded from automatic new
  eligibility after the integration gate.
- No record is deleted or silently rewritten.
- Unfinalized derived Timecards may be reconciled through an explicit governed
  adjustment. Finalized Timecards remain historical; corrections create
  adjustment evidence.
- Replay must be idempotent by Leave request/revision/date source identity.

**Alternatives and consequences:**

| Alternative | Consequence | Decision |
|---|---|---|
| Trust all existing approved rows | Preserves current behavior but preserves unverified authorization | Reject as target policy |
| Delete or rewrite legacy rows | Destroys evidence and may corrupt historical payroll interpretation | Reject |
| Quarantine and owner-reviewed reconciliation | Preserves records and prevents new silent trust | Recommended |
| Convert all legacy rows automatically | Fabricates approval provenance | Reject |

**Responsible owner:** SBAIO Timecards + Leave; Platform audit/data-governance
owner for historical treatment.

**Required approval:** Timecards owner approval is mandatory; SBAIO and
Platform/data-governance approval required for reconciliation.

**Dependencies:** D-001, D-002, approval-history schema, generated Timecard
provenance/idempotency design.

**Risk if deferred:** Timecards continue to treat unverified approval as
authoritative, so Leave self-service cannot safely be enabled.

## 4. Minimum viable Stage 1 implementation contract

Stage 1 is deliberately identity-only. It creates the authority needed by
later Leave work without changing Leave UI, Leave rows, or Timecard behavior.

### 4.1 Stage 1 objective

Create and resolve an approved, historical binding between one authenticated
application user and one eligible SBAIO Staff record within one authoritative
organization context.

### 4.2 Exact proposed schema change

Only after D-001 and D-002 approval, add an SBAIO-owned binding relation with:

```text
sbaio_staff_identity_bindings
  id BIGINT/INT primary key, according to existing SBAIO key convention
  organization_id <canonical Platform organization key> NOT NULL
  user_id <users.id reference> NOT NULL
  staff_id <sbaio_staff.id reference> NOT NULL
  binding_status active|revoked NOT NULL
  effective_from timestamp NOT NULL
  revoked_at timestamp NULL
  revoked_by_user_id <users.id reference> NULL
  revocation_reason bounded text NULL
  created_at timestamp NOT NULL
  created_by_user_id <users.id reference> NOT NULL
  binding_version positive integer NOT NULL
```

Required physical invariants:

1. Foreign/reference integrity for user, Staff, and organization identifiers.
2. Exactly one active binding per organization/user.
3. Exactly one active binding per organization/Staff.
4. Revoked rows are immutable except for governed history metadata.
5. Revoked rows cannot be reactivated by ordinary update.
6. Binding replacement is one transaction: revoke old, create new, audit both.
7. `created_by_user_id` and revocation actor are server-derived.
8. No email, employee code, name, or browser parameter participates in identity
   resolution.

If conditional uniqueness is unavailable, the migration must use an explicit
current-binding representation with a database-enforced unique key and a
separate append-only history table. The implementation must not substitute
application pre-checks for database concurrency protection.

### 4.3 Stage 1 service boundaries

| Component | Owner | Responsibility | Forbidden responsibility |
|---|---|---|---|
| `StaffIdentityBindingResolver` | SBAIO Staff | Resolve authenticated `users.id` to one active Staff binding and organization | Email fallback, Leave access, supervisor inference |
| `StaffIdentityBindingAdminService` | SBAIO Staff | Govern create/revoke/reassign with actor and audit evidence | Employee self-binding, Leave status changes |
| Organization scope adapter/contract | Platform | Provide canonical organization identity and validity | SBAIO-local fabricated tenant truth |
| Permission catalog entry | Platform/ACL + SBAIO | Authorize binding administration | New ACL presentation/layout fields |
| Binding migration | SBAIO module owner | Create only binding storage and constraints | Backfilling ambiguous rows automatically |

No Stage 1 component may import or modify Leave controllers, Timecards,
operator views, host providers, Core identity semantics, or Shell composition.

### 4.4 Failure and revocation behavior

The resolver returns a typed denial/unavailable result for missing, duplicate,
revoked, inactive, stale, organization-mismatched, or ambiguous bindings.
Callers must not fall back to a broad Staff or Leave query.

Revocation immediately prevents new self-service authority. Existing Leave is
not automatically cancelled or reassigned. Historical reads require separate
authority and retain the original binding evidence.

### 4.5 Stage 1 migration and rollback

Migration requirements:

1. Verify the canonical organization source before writing migration SQL.
2. Create constraints/indexes before any binding data is admitted.
3. Do not auto-populate bindings by email/code/name.
4. Produce an explicit candidate report for manual, owner-approved binding
   creation; ambiguous candidates remain unbound.
5. Preserve all existing Staff and Leave rows unchanged.
6. Provide a pre-activation snapshot and a reversible migration plan.

Rollback must remove only Stage 1 binding artifacts created by the migration,
after verifying no authorized later-stage records reference them. It must not
delete Staff, Leave, Timecard, audit, or historical business records.

### 4.6 Stage 1 database-free tests

Before disposable runtime work, a pure probe must prove:

- active unique user binding;
- active unique Staff binding;
- missing, duplicate, revoked, inactive, stale, and organization-mismatch
  denial;
- no email/code/name fallback;
- server-derived actor IDs;
- replacement revokes before creating a new active binding;
- reassignment preserves historical binding evidence;
- employee cannot call administration methods;
- no Leave/Timecard/Shell/provider imports or side effects;
- no broad read is invoked when resolution fails.

### 4.7 Disposable acceptance requirements

Only after owner approval and a separately authorized database assignment:

- stage a complete source root outside the repository;
- use an independently attested disposable database and generated credentials;
- apply only the Stage 1 migration;
- verify actual unique constraints under concurrent binding attempts;
- test create, revoke, replacement, inactive account, inactive Staff, and
  organization mismatch through real services;
- verify source data and binding rollback from a runner-owned backup;
- destroy database, source root, process, socket, and credentials through owned
  cleanup;
- do not contact the configured installed-like database.

### 4.8 Production rollout gates

Production remains blocked until all of the following are separately approved:

1. SBAIO, Platform/ACL, and organization owner decisions are recorded.
2. Stage 1 static/fixture tests pass.
3. Disposable runtime/concurrency/rollback tests pass.
4. A production backup and restoration plan is independently attested.
5. Binding backfill is manually reviewed; ambiguous Staff records remain
   unbound.
6. Security monitoring and audit retention are defined.
7. A release authority approves migration and deployment.
8. Leave UI and Timecard behavior remain disabled until their own stages pass.

## 5. Approval and dependency matrix

| Decision / stage | Planner technical | SBAIO owner | Platform/ACL | Timecards owner | Organization/data owner |
|---|---:|---:|---:|---:|---:|
| D-001 binding ownership | Review | Approve | **Approve** | Inform | Inform |
| D-002 organization source | Review | Approve | **Approve** | Inform | **Approve** |
| D-003 supervisor authority | Review | **Approve** | **Approve** | Inform | Approve |
| D-004 lifecycle | Review | **Approve** | Approve permissions | **Approve** effects | Inform |
| D-005 legacy Timecards | Review | Approve | Approve governance | **Approve** | **Approve** |
| Stage 1 schema/migration | Review | **Approve** | **Approve references/constraints** | Inform | **Approve scope** |
| Leave self-service Stage 3 | Later review | **Approve** | **Approve** | **Approve** | Inform |
| Timecard Stage 5 | Later review | Approve | Approve governance | **Approve** | Approve |

Approval categories are independent. Planner acceptance does not substitute for
domain, Platform/ACL, organization, or Timecards approval.

## 6. Security acceptance criteria

The architecture is technically ready for decision only when reviewers can
answer “yes” to all of these:

1. Is `users.id` the sole authenticated actor key?
2. Is the organization source canonical and authoritative?
3. Can the system prove at most one active user/Staff binding per organization?
4. Do missing, duplicate, stale, revoked, inactive, and mismatched bindings
   fail closed without broad reads?
5. Is supervisor scope explicit rather than inferred?
6. Are permissions separate from interaction profile and app assignment?
7. Is self-service submission server-owned as `submitted`?
8. Can no employee approve their own request?
9. Are transitions locked/versioned, idempotent, and immutably audited?
10. Can Timecards distinguish verified approval from legacy status text?
11. Are legacy rows preserved and quarantined rather than silently rewritten?
12. Is production rollout separately gated from disposable acceptance?

## 7. Final owner decision register

### Required before Stage 1 execution

- **SBAIO-D-001:** Accept separate historical binding relation and Staff-owned
  binding policy.
- **PLATFORM-D-001:** Confirm Platform identity reference and account-validity
  contract for `users.id`.
- **ORG-D-001:** Identify or approve the canonical organization/scope source.
- **ACL-D-001:** Approve binding-administration permission and confirm no new
  ACL presentation field is required.
- **SBAIO-D-002:** Approve Staff eligibility, revocation, reassignment, and
  termination rules.

### Required before Leave stages

- **LEAVE-D-001:** Accept states, legal transitions, cancellation/resubmission,
  date/overlap, lock/version, and idempotency policy.
- **SBAIO-D-003:** Approve employee and supervisor record-scope predicates.
- **ACL-D-002:** Approve Leave permission names and explicit admin override.
- **SUPERVISOR-D-001:** Approve authoritative subordinate relation.

### Required before Timecard stage

- **TIMECARD-D-001:** Approve verified approval provenance as eligibility input.
- **TIMECARD-D-002:** Approve legacy approved-row quarantine and reconciliation.
- **TIMECARD-D-003:** Approve reversal, replay, and finalized Timecard policy.

### Not approved by this package

- No schema or migration execution.
- No Staff binding creation or backfill.
- No Leave route, UI, read, or write change.
- No supervisor queue or approval action.
- No Timecard query or mutation change.
- No sensitive provider restoration.
- No database, HTTP, browser, activation, deployment, commit, or push.

## 8. Final implementation verdict

**Stage 1 contract:** READY for owner approval.  
**Stage 1 implementation:** BLOCKED pending D-001, D-002, Platform identity,
organization, and ACL approvals.  
**Leave implementation:** BLOCKED.  
**Timecard integration:** BLOCKED.  
**Production:** NOT ESTABLISHED.

This package is intended to be the final technical decision surface before a
separate Stage 1 implementation assignment. It does not declare any owner
decision approved and does not close the Auto 3 development cycle.
