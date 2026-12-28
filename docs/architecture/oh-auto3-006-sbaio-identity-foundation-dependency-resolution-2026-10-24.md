# OH-AUTO3-SBAIO-006 — Identity Foundation Dependency Resolution

**Date:** 2026-10-24  
**Mode:** Read-only, documentation-only dependency review  
**Status:** Owner decision required; implementation remains blocked  
**Inputs:** OH-AUTO3-SBAIO-004, OH-AUTO3-SBAIO-005, Platform Organization,
Base assignment/ACL, tenant-isolation audit, and current architecture contracts

## 1. Executive decision

The repository contains a real **Platform Organization management capability**,
but it does not contain a verified **canonical organization identity and
membership authority** suitable for Staff identity-binding authorization.

The Platform Organization capability currently manages company, branch, fiscal,
branding, and hierarchy records. Its schema and services do not establish:

- authenticated user-to-organization membership;
- SBAIO Staff-to-organization membership;
- a tenant/business-unit boundary enforced across business queries; or
- organization-scoped record authorization for Staff, Leave, or Timecards.

### Recommendation

**Select Option B: establish and approve the canonical organization contract
before implementing organization-scoped Staff identity bindings.**

The existing Platform Organization records should be evaluated as a possible
source within that contract, but must not be treated as canonical merely
because `org_companies.id` exists. No organization identifier may be invented
or inserted into a binding schema under this assignment.

### Final verdict

| Area | Verdict |
|---|---|
| Platform Organization management capability | **Implemented, but administrative rather than membership authority** |
| Canonical organization identity | **Unresolved** |
| Existing user/company membership | **Not verified** |
| Existing Staff/company membership | **Not verified** |
| Organization-scoped authorization | **Not verified** |
| Option A — reuse existing canonical authority | **Not currently supported by evidence** |
| Option B — establish canonical contract first | **RECOMMENDED** |
| Option C — organization-independent binding | **Not approved; owner decision required** |
| Stage 1 identity-binding implementation | **BLOCKED** |
| Next execution milestone | **Owner decision on organization contract, not another dependency audit** |

## 2. Existing organization-authority inventory

### 2.1 Platform Organization schema

`apps/Platform/modules/Organization/migrations/001_create_organization_tables.sql`
defines:

- `org_companies`: company code/name, legal and tax metadata, currency,
  timezone, contact/address/branding fields, primary/active flags, and a unique
  company code;
- `org_branches`: `company_id`, branch code/name, contact/address fields, active
  flag, and uniqueness per company/branch code;
- fiscal settings and branding tables keyed by `company_id`.

`004_create_hierarchy.sql` defines `org_hierarchy` with `company_id`, parent
relationships, department/region/cost-center types, and company-scoped unique
hierarchy codes. It establishes a company-owned hierarchy tree, not user or
Staff membership.

### 2.2 Platform Organization service behavior

`OrganizationService` provides company listing, primary-company resolution,
company lookup, branch management, fiscal settings, branding, and hierarchy
operations. The service selects the primary company for platform display and
uses `company_id` to scope organization-owned records such as branding and
hierarchy.

This is evidence of organization-management data ownership. It is not evidence
of a canonical authorization context because the reviewed service does not
provide a user membership resolver, Staff membership resolver, effective
organization context, or cross-business query-scope contract.

The service also contains legacy primary-company seeding from existing settings.
That behavior makes `primaryCompany()` a display/configuration convenience, not
a safe substitute for authenticated organization membership.

### 2.3 Organization route and permission boundary

`apps/Platform/modules/Organization/routes.php` protects organization pages and
mutations with `organization.view` / `organization.manage`, CSRF, and
authenticated session bootstrapping. This proves that organization management
is governed by Platform permissions.

It does not prove that a permitted user belongs to the selected company, that
Staff records belong to a company, or that business queries must carry the
company boundary. The permission boundary is administrative access to the
Organization surface, not a general organization-membership contract.

### 2.4 Base user assignment and scope model

`plugins/Base/Services/UserDashboardAssignmentService` defines:

- user dashboard assignments keyed by `user_id`;
- assigned apps, access profiles, permissions, visibility, role packs, and
  workspace-profile fields;
- `user_operational_scopes` with machine, part, task, department, branch-code,
  and ownership-role fields; and
- user/module visibility and role-duty records.

The operational scope model is app/module operational scope. Its `branch_code`
is a free-form operational attribute and is not a foreign key to
`org_branches.id`; no `company_id`, organization membership, or tenant key is
present. Assigned apps and permissions determine capability access, not legal
company membership.

The assignment service therefore cannot serve as the canonical organization
authority for Staff identity bindings.

### 2.5 Authenticated user identity

Core setup defines the authenticated `users` record and Base adds user account,
role, assignment, and operational-scope attributes. The reviewed declarations
do not establish a user-to-company membership relation or a repository-wide
tenant context. Core identity remains the authority for `users.id`; no SBAIO
change may redefine that authority.

### 2.6 Repository-wide architecture evidence

The existing tenant-isolation audit states that `org_companies`,
`org_branches`, fiscal, branding, and hierarchy are Platform organization
management data, while users do not carry a repository-wide company/tenant/
branch scope enforceable across business queries. It also records that
operational business tables generally lack `company_id`, `tenant_id`,
`organization_id`, and `branch_id`.

The future-architecture planning brief independently records that business
state is currently single-tenant and company/branch context is deferred. The
business ownership contract keeps business meaning in apps/modules and ACL
authorization truth outside business apps.

These records reinforce the source review: Platform Organization is a candidate
administrative foundation, not an already-enforced tenant or membership model.

## 3. Option comparison

### Option A — Reuse an existing canonical organization authority

**Description:** Treat an existing Platform organization identifier and
membership/scope contract as authoritative, then bind Staff identity to it.

**Current evidence:** Platform has `org_companies.id`, `org_branches.company_id`,
and `org_hierarchy.company_id`, but no verified user membership, Staff
membership, effective organization context, or business-query enforcement.

**Required owner approvals:**

- Platform Organization owner confirms what `org_companies.id` means and its
  lifecycle;
- Platform identity/governance owner confirms authenticated membership and
  account validity semantics;
- ACL owner confirms organization-scoped authorization behavior;
- SBAIO confirms Staff membership and binding policy;
- Timecards owner confirms future organization-scoped consumption.

**Ownership boundary:** Platform owns the organization identity and membership
contract; SBAIO owns Staff binding and Leave meaning; ACL owns hard allow/deny;
Timecards owns consumption and historical reconciliation.

**Data-model consequence:** Stage 1 may reference the approved Platform key only
after its semantics, membership, and enforcement are documented. No new local
organization table is needed if all contracts are proven.

**Authorization implication:** Every Staff/Leave/Timecard authorization query
must resolve and enforce the same organization context. Organization management
permission alone is insufficient.

**Compatibility risk:** Treating the current company registry as canonical now
would create false uniqueness and authorization confidence. Primary-company
selection and branch code are not membership evidence.

**Migration dependency:** No migration can safely create organization-scoped
binding uniqueness until the canonical key and membership source are approved.

**Uniqueness invariant:** One active `(organization, user)` and one active
`(organization, Staff)` binding, enforced transactionally by the approved data
model.

**Failure states:** Missing membership, inactive organization, inactive user or
Staff, duplicate active binding, organization mismatch, and ambiguous scope all
fail closed.

**Rollback/verification:** Verify foreign/reference integrity and concurrent
uniqueness in a separately authorized disposable database; rollback only newly
created binding artifacts.

**Assessment:** Preferred only if the missing membership and enforcement
contracts are first verified and approved. That proof is absent today.

### Option B — Establish a canonical organization contract first

**Description:** Platform and relevant owners define the organization identity,
membership, scope, lifecycle, and enforcement contract before SBAIO implements
organization-bound Staff bindings.

**Required owner approvals:**

- Platform Organization owner: identity semantics and lifecycle;
- Platform identity owner: relation to authenticated `users.id`;
- ACL owner: membership and organization-scoped authorization;
- SBAIO Staff owner: Staff membership and binding use;
- Timecards owner: downstream scope/provenance requirements;
- organization/data governance owner: migration and historical rules.

**Ownership boundary:** Platform owns the canonical organization contract and
membership/scope adapter; SBAIO consumes it for Staff binding and owns domain
policy; ACL enforces hard authorization; Shell/Workspace Profile only shape
authorized presentation and do not become scope truth.

**Data-model consequence:** The contract may reuse `org_companies` and related
tables, extend them with approved membership structures, or define a separately
owned canonical boundary. The choice must be made by Platform owners; SBAIO
must not create a competing tenant authority.

**Authorization implication:** Organization membership becomes an explicit input
to record authorization rather than an inference from primary company, branch
code, department, app assignment, or role label.

**Compatibility risk:** Until the contract exists, organization-independent
legacy business rows remain single-tenant and cannot be represented as safely
scoped multi-organization data. No silent backfill is permitted.

**Migration dependency:** Contract first; membership and Staff mapping second;
SBAIO binding relation third; Leave lifecycle and Timecard provenance later.

**Uniqueness invariant:** Once the canonical key is approved, enforce one active
binding per organization/user and organization/Staff. Before then, no binding
schema or fabricated organization value is authorized.

**Failure states:** The same fail-closed binding states apply, plus unavailable
or contradictory organization membership evidence.

**Rollback/verification:** Contract and membership fixtures must prove active,
revoked, inactive, duplicate, cross-organization, and ambiguous cases before
SBAIO migration. Disposable concurrency and rollback proof is required before
production.

**Assessment:** **Recommended.** It resolves the circular dependency without
inventing organization identifiers and aligns with the repository's explicit
single-tenant/deferred-scope architecture.

### Option C — Deliberately organization-independent binding

**Description:** Approve a global single-organization model and bind `users.id`
to `sbaio_staff.id` without an organization key.

**Required owner approvals:**

- SBAIO owner explicitly confirms global Staff identity semantics;
- Platform owner confirms that no organization boundary is required for this
  product scope;
- ACL owner confirms global record authorization is intentional;
- Timecards owner accepts global Leave/Staff consumption;
- security/data governance owner accepts the non-tenant risk.

**Ownership boundary:** SBAIO owns global Staff binding policy; Platform still
owns `users.id`; ACL still owns permissions. Organization management remains a
separate administrative feature and cannot be claimed as scope.

**Data-model consequence:** A unique active `(user)` and `(staff)` binding could
be used, with no organization field. Later organization support would require
new keys, migration, and conflict resolution.

**Authorization implication:** A valid binding would authorize Staff identity
globally within the single deployment. It would not protect against future
company separation without a breaking scope migration.

**Compatibility risk:** The current product is documented as single-tenant, but
the presence of organization-management tables means global identity could be
mistaken for legal-company authorization. It would also preclude safe use of
multiple companies unless the contract is revisited.

**Migration dependency:** No organization migration initially, but later
organization support would require re-keying bindings and all dependent records.

**Uniqueness invariant:** One active binding per user and one active binding per
Staff globally, with historical revocation.

**Failure states:** Missing, duplicate, revoked, inactive, stale, and ambiguous
bindings fail closed; organization mismatch is not applicable by decision.

**Rollback/verification:** Verify global uniqueness under concurrency and record
the explicit single-organization decision as a security boundary. Rollback must
preserve binding history.

**Assessment:** Not selectable by the Worker. It is permissible only after an
explicit owner decision that organization-independent identity is intentional;
no such approval exists.

## 4. Recommended dependency graph

```text
OWNER DECISION: Option B
        |
        v
Platform canonical organization contract
  - identity and lifecycle
  - user membership
  - Staff membership relationship
  - scope resolution and enforcement
        |
        v
Platform/ACL authorization contract
  - organization-scoped permissions
  - deny/fail-closed semantics
        |
        v
SBAIO Staff binding contract
  - users.id <-> sbaio_staff.id
  - active uniqueness within approved organization
  - revocation/reassignment history
        |
        v
Stage 1 identity-binding implementation (separate authorization)
        |
        +--> Staff lifecycle/termination policy
        |
        +--> Supervisor relation decision and service
        |
        v
Leave lifecycle implementation
        |
        v
Approval provenance and legacy reconciliation policy
        |
        v
Timecard integration
```

The first three nodes are prerequisites. Stage 1 cannot begin at the fourth
node until the first two owner contracts are approved. Supervisor, Leave, and
Timecard nodes are not Stage 1 dependencies that may be bypassed; they are later
gates for later capabilities.

## 5. Smallest Stage 1 that becomes possible after approval

After Option B and the Platform/ACL contracts are approved, the smallest safe
Stage 1 remains the identity-only binding slice from OH-AUTO3-SBAIO-005:

- one SBAIO-owned historical binding relation;
- reference to the approved Platform organization identity, not a local
  invented identifier;
- server-derived `users.id`, Staff ID, organization context, and audit actor;
- database-enforced active uniqueness per approved organization/user and
  organization/Staff;
- create, revoke, and replacement policy with immutable history;
- resolver that fails closed on missing, duplicate, revoked, inactive, stale,
  mismatched, or ambiguous evidence;
- no email, employee code, name, branch name/code, role label, app assignment,
  browser-supplied Staff ID, or primary-company fallback;
- no Leave UI, Leave mutation, supervisor approval, Timecard query/mutation,
  provider restoration, or production rollout.

### Stage 1 readiness conditions

Stage 1 becomes **READY for a separate implementation assignment** only when:

1. Option B is explicitly approved by Platform and SBAIO owners.
2. The canonical organization key and membership relationships are documented.
3. Platform/ACL confirms server-side organization-scoped authorization.
4. SBAIO approves Staff binding, revocation, and termination semantics.
5. The exact schema and migration are reviewed against the approved contract.
6. Database-free binding probes are prepared and pass.
7. A separately authorized disposable database plan exists.

Until all seven conditions are met, Stage 1 remains **BLOCKED**.

## 6. Owner decision required now

The next action is an owner decision, not another broad investigation:

> **Platform and SBAIO owners must explicitly choose Option B and define whether
> the current Platform Organization tables are to become, or merely support, the
> canonical organization contract.**

The decision must identify, without invented values:

- the canonical organization identifier;
- the authenticated user membership relation;
- the Staff membership relation;
- active/inactive lifecycle semantics;
- organization-scoped permission and query enforcement;
- migration ownership and rollback authority.

If owners instead choose Option C, that must be recorded as an explicit global
single-organization security decision. The Worker must not infer Option C from
the current single-tenant architecture.

## 7. Scope and safety record

This review did not perform application implementation, schema or migration
changes, database/SQL execution, Core changes, browser/HTTP tests, activation,
deployment, commit, or push. It did not create organization identifiers,
bindings, membership rows, or owner approvals. Auto 1/2 work and unrelated
working-tree artifacts remain outside this decision package.

## 8. Final READY/BLOCKED verdict

**Recommended option:** B — establish and approve the canonical organization
contract first.  
**Owner decision required:** Platform + SBAIO + ACL/organization/data governance
must approve the organization identity, membership, and enforcement contract.  
**Stage 1 implementation:** **BLOCKED** until that decision and contract exist.
  
**Leave/Timecard implementation:** **BLOCKED** and remains separately gated.  
**Next milestone:** owner decision; if approved, authorize a separate identity-
only Stage 1 implementation assignment. If not approved, redirect Auto 3 to an
independently implementable product milestone rather than inventing organization
scope.
