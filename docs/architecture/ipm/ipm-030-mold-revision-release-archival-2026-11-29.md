# IPM-030 Mold Revision Release, Supersession, and Archival

**Date:** 2026-11-29  
**Verdict:** **BLOCKED — release/supersession and superseded archival
qualified; abandoned-draft archival is blocked by the existing schema contract.**

## Scope

This slice adds InjectionMolding-owned lifecycle mutations for releasing an
eligible draft, atomically superseding the current released revision, and
archiving superseded revisions. Abandoned-draft archival fails closed until
its schema contract is separately qualified.

Hard deletion, restoration, production-order integration, Part 360
integration, family-mold restructuring, effective-window policy, and runtime
ownership activation remain outside this slice.

## Authorization and ownership

Routes reuse Manufacturing app access, `manufacturing.manage`, CSRF, and the
existing `ProductOrganizationScope` membership resolver. The service rechecks
the permission and canonical Products mold ownership before mutation. Ordinary
`app_user`, `operator`, `worker`, and display authorities cannot release or
archive independently.

Every lifecycle transaction locks the canonical `part_molds` row first, then
locks organization-matching revisions. Missing, NULL-owned, cross-organization,
malformed, or inconsistent ownership fails closed.

## Lifecycle behavior

| From | Operation | Result |
|---|---|---|
| `draft` | release | `released`; one current release becomes `superseded` in the same transaction |
| `released` | release/edit/archive | denied |
| `superseded` | archive | `archived` |
| `archived` | edit/release/archive/restore | denied |
| `draft` | archive | denied with explicit schema-qualification blocker |

At most one current released revision is verified after each successful
release. Historical revision IDs, numbers, and engineering fields are
preserved. Audit events are required before commit for supersession, release,
and archival.

## Schema blocker

The existing `001_create_ipm_mold_revisions.sql` check constraint requires
`released_at` for every `archived` row. That is incompatible with truthful
archival of an abandoned draft. Setting `released_at` or
`released_by_user_id` during archival would fabricate release evidence.

A proposed check replacement was tested and rejected by the governed
`AppSchemaSyncService`, which intentionally permits additive schema operations
only. No Core/schema-sync policy was bypassed and no historical migration was
modified. An owner-authorized, migration-governed schema qualification is
required before abandoned-draft archival can be completed.

## Verification

- IPM-029 draft contract regression: **18/18**
- IPM-030 lifecycle contract: **14/14**
- Governed disposable authenticated lifecycle acceptance: **66/66**
- Covered CSRF, management authorization, first release, supersession,
  current-release uniqueness, historical immutability, superseded archival,
  abandoned-draft fail-closed behavior, cross-organization denial, ordinary
  operator denial, rollback after supersession failure, and concurrent release.
- Disposable cleanup and installed-service preservation: **PASS**
- Committed activation gate remains literal `return false`.

Commit/connection failure injection was not claimed; rollback and affected-row
checks remain implemented, while the disposable trigger proof covered rollback
after supersession had occurred but candidate release failed.

## Follow-up

IPM-031 should cover the comprehensive revision workspace and navigation after
schema qualification. Abandoned-draft archival cannot be marked complete until
that schema decision is implemented and qualified through the governed
disposable migration path.
