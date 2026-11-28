# IPM-018 — Mold Revision Organization Consistency Contract

**Status:** Contract complete; no revision runtime workflow or ownership
enforcement is activated.

## 1. Purpose and ownership law

`part_molds` remains the Products-owned canonical mold master. Its
`organization_id` is the authoritative mold organization once Migration 016
has been qualified and the ownership gate is activated.

`ipm_mold_revisions` is an InjectionMolding-owned dependent history table. Its
mandatory `organization_id` is a denormalized authorization and query key, not
an independent ownership source. A revision is organization-valid only when:

```text
validated membership context organization
  == canonical part_molds.organization_id
  == ipm_mold_revisions.organization_id
```

No Product relationship, creator, assignment, revision organization alone,
session value, or raw request identifier may establish that equality.

## 2. Existing schema evidence

The existing InjectionMolding migration provides:

- `mold_id INT NOT NULL` referencing `part_molds(id)`;
- `organization_id INT NOT NULL` referencing `org_companies(id)`;
- unique `(mold_id, revision_no)` identity;
- lifecycle states `draft`, `released`, `superseded`, and `archived`;
- positive revision-number and release-evidence checks;
- restrictive deletion for mold, organization, and audit-user references.

These constraints preserve identity and history, but they do **not** prove
that the revision organization equals the canonical mold organization.
Migration 016 also leaves legacy `part_molds.organization_id` nullable.
Therefore a NULL-owned mold, a mismatched revision, or an absent mold is
unavailable to every organization-scoped revision operation.

No composite foreign key or schema change is introduced by IPM-018. Whether
database-level equality should supplement the service contract requires
qualified schema evidence and an owner-approved migration decision.

## 3. Shared authorization boundary

Every future scoped revision operation must:

1. receive an explicit organization selection;
2. resolve it through `ProductOrganizationScope`;
3. retain only the validated opaque `OrganizationMembershipContext`;
4. require the existing Products/IPM permission and assignment contract
   approved for that operation;
5. resolve and lock the canonical mold;
6. reject missing, NULL-owned, malformed, cross-organization, or inconsistent
   evidence before returning revision details or mutating state.

No revision-specific resolver, session context, ownership framework, or
duplicate mold master is allowed.

## 4. Operation consistency matrix

| Operation | Required consistency and transaction behavior |
|---|---|
| Draft creation | Resolve membership context; begin one transaction; lock the canonical mold; require positive mold ownership equal to context; insert revision organization from context; verify identity/affected row; commit. |
| Lookup/list | Resolve context before detail disclosure; use owner-scoped revision and canonical-mold predicates; exclude NULL-owned or mismatched rows. |
| Draft editing | Begin one transaction; lock canonical mold then revision; require both organizations equal context and status `draft`; update exact owner predicates; require one affected row; commit. |
| Release | Lock canonical mold then draft revision in one transaction; revalidate equality and release evidence; serialize effective-window/active-release checks under the same writer policy; update exact row; commit. |
| Supersession | Lock canonical mold and the replaced revision before successor mutation; require an approved deterministic successor/replacement contract. No implementation is authorized until that contract exists. |
| Archival | Lock canonical mold and revision; require context/equality and an approved lifecycle transition; preserve history and audit evidence. |
| Deletion | No history deletion for released, superseded, or archived revisions. A future draft-only delete must use exact owner predicates, downstream-reference checks, affected-row validation, and the existing restrictive mold FK. |

For every mutation, canonical mold locking occurs before revision locking to
establish one ordering and reduce deadlock risk. Any failure, affected-row
mismatch, lock failure, or commit failure rolls back and reports no success.
Permission and context denial occur before protected revision disclosure.
The canonical lock must be an authoritative row lock equivalent to
`SELECT ... FROM part_molds ... FOR UPDATE` on the same connection and
transaction that performs the revision mutation; an unlocked preliminary read
cannot establish ownership safety.

## 5. Lifecycle requirements

The schema states are not by themselves an authorization state machine:

- `draft` may be created or edited only under the approved mutation authority;
- `released` is immutable except through an approved supersession/archival
  transition;
- `superseded` remains immutable history;
- `archived` remains immutable history.

The existing schema check requires release evidence for released, superseded,
and archived rows. It does not define transition authority, overlap policy,
one-current-release semantics, replacement identity, or audit requirements.
Those are service-level prerequisites, not silently inferred from the enum.

## 6. Canonical ownership changes

No ownership transfer operation exists and IPM-018 does not create one. If
canonical mold ownership is changed while revisions exist, the safe behavior
is fail closed: deny the ownership change and deny organization-scoped
revision access until an owner-approved transfer policy exists.

An owner must decide whether a future transfer is permanently forbidden after
the first revision or may use an audited atomic transfer that updates the
canonical mold and every dependent revision. No backfill, automatic
reassignment, revision-organization trust, or partial transfer is permitted.
Existing inconsistent rows remain preserved but unavailable; repair requires a
separate audited data decision.

## 7. Concrete gaps and severity

| Gap | Severity | Disposition |
|---|---|---|
| No database constraint proves mold/revision organization equality | High before activation | Enforce in every future locked service transaction; consider a separate schema decision only after qualification. |
| No revision service or runtime routes exist | Intentional prerequisite | Smallest next implementation is a read-only, context-scoped revision lookup contract, not mutation or release. |
| Lifecycle enum lacks transition/authority policy | High before mutation | Owner decision required for permissions, transitions, audit evidence, and immutable states. |
| Effective-window overlap and one-current-release constraints are absent | High before release | Define and prove one writer/locking policy before release implementation. |
| No replacement/supersession identity exists | High before supersession | Owner decision required; do not add a speculative column or workflow. |
| Canonical ownership transfer policy is absent | High before any transfer | Default is deny; owner approval required before designing transfer. |

## 8. Activation boundary

IPM-018 adds no schema, service, route, UI, permission, migration, or
runtime behavior. `ProductMoldMutationAdmission::isRuntimeActivationEnabled()`
remains literal `false`, and InjectionMolding remains foundation-only.

Before activation, owner-controlled disposable qualification must prove
Migration 016 application/idempotency, legacy NULL preservation, FK/index and
restrictive-delete behavior, runtime schema compatibility, transaction and
concurrency behavior, and authenticated canonical/compatibility alias
acceptance. Revision activation additionally requires the lifecycle,
overlap, supersession, audit, permission, and ownership-transfer decisions
listed above. Database qualification and actual MySQL concurrency acceptance
are **NOT RUN**.

## 9. Verification and next milestone

`probe_ipm018_mold_revision_organization_consistency.php` verifies this
contract against the actual revision migration, Products ownership/admission,
IPM-017 transaction implementation, inactive routes/services, and all four
lifecycle states without connecting to a database. The internal read-only
projection prepared by IPM-019 is documented separately in
`ipm-019-organization-scoped-mold-revision-read-service.md`; it does not
authorize mutation or runtime activation.

The smallest independently actionable follow-up is a **read-only,
context-scoped revision lookup contract/projection** that returns only rows
proven to match the locked canonical mold and validated organization context.
It must not add mutation, release, supersession, archival, deletion, or Part
360 integration.
