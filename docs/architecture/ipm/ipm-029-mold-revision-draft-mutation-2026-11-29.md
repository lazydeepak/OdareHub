# IPM-029 Mold Revision Draft Mutation — 2026-11-29

## Status

**PASS for owner-authorized disposable draft mutation acceptance; committed
runtime activation remains disabled.**

## Scope

IPM-029 adds the InjectionMolding-owned create and edit workflow for
organization-scoped mold revision drafts. It does not implement release,
supersession, archival, deletion, production references, or Part 360
integration.

Products remains the canonical mold owner. InjectionMolding resolves validated
membership context, locks and admits the canonical mold through the existing
Products seams, and owns only the dependent revision workflow.

## Contract and implementation

- `MoldRevisionMutationService` exposes create-draft and update-draft only.
- Both mutations remain behind the literal
  `ProductMoldMutationAdmission::isRuntimeActivationEnabled()` gate.
- The organization is derived from `OrganizationMembershipContext`; client
  identity, lifecycle, and revision-number fields are rejected.
- Creation locks the canonical mold and allocates the next revision number
  under the lock; the database uniqueness constraint remains authoritative.
- Updates lock the canonical mold and existing revision, and accept only
  `draft` rows.
- Both paths validate affected rows, perform scoped read-after-write
  verification, require audit success before commit, and roll back on failure.
- POST routes require Manufacturing app access, `manufacturing.manage`, and
  CSRF.

## Evidence

- IPM-011 module foundation: **43/43**
- IPM-012 ownership contract: **38/38**
- IPM-018 organization consistency: **22/22**
- IPM-019 scoped read service: **20/20**
- IPM-020 qualification contract: **30/30**
- IPM-029 database-free mutation contract: **18/18**
- IPM-029 governed disposable authenticated acceptance: **45/45**
- Disposable runner: cleanup passed and installed service preserved.
- PHP lint, JSON validation, shell syntax, architecture gates, and diff
  hygiene passed for the final slice.

The disposable acceptance covered successful create/edit, invalid CSRF,
audit persistence, released-row edit denial, cross-organization denial,
rollback-preserving failures, and two concurrent creates receiving revision
numbers `1` and `2` without duplicate identity.

## Explicit non-authorization

This evidence does not authorize committed runtime activation, production
database access, release/supersession/archival behavior, draft deletion,
family/multi-product semantics, effective-window policy, maintenance
ownership, or production-reference integration. The literal activation gate
remains `return false`.
