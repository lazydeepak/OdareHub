# IPM-030 Mold Revision Release, Supersession, and Archival

**Date:** 2026-11-29  
**Verdict:** **PASS — IPM-030 lifecycle qualification complete.**

## Scope

This slice adds InjectionMolding-owned lifecycle mutations for releasing an
eligible draft, atomically superseding the current released revision, and
archiving superseded revisions; and archiving abandoned drafts without release
evidence.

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
| `draft` | archive | `archived` with `released_at` and `released_by_user_id` remaining NULL |

At most one current released revision is verified after each successful
release. Historical revision IDs, numbers, and engineering fields are
preserved. Audit events are required before commit for supersession, release,
and archival.

## Schema correction

The original `001_create_ipm_mold_revisions.sql` constraint required
`released_at` for every `archived` row, incorrectly assuming every archived
row had previously been released. The forward
`002_allow_archived_draft_revisions.sql` migration replaces only that check:

```sql
status NOT IN ('released', 'superseded')
OR released_at IS NOT NULL
```

This preserves genuine release evidence for released and superseded rows while
allowing abandoned drafts to archive with both release columns NULL. Historical
migrations remain unchanged. The migration is applied through the existing
module migration ledger and is idempotent on replay.

The owner-authorized Core correction is limited to the two existing migration
services. The exception requires the trusted application key and migration
filename, exact raw-SQL SHA-256, target table, named constraint, and exact
replacement predicate. Modified same-name content and every unrelated
non-additive operation remain blocked by the unchanged additive-only policy.

## Verification

- IPM-029 draft contract regression: **18/18**
- IPM-030 lifecycle contract: **14/14**
- Governed disposable authenticated lifecycle acceptance: **68/68**
- Covered CSRF, management authorization, first release, supersession,
  current-release uniqueness, historical immutability, superseded archival,
  abandoned-draft archival without release evidence, cross-organization denial, ordinary
  operator denial, rollback after supersession failure, and concurrent release.
- Fresh installation and upgrade migration ledger checks passed, including
  replay idempotency and preservation of released evidence.
- Disposable cleanup and installed-service preservation: **PASS**
- Committed activation gate remains literal `return false`.

Commit/connection failure injection was not claimed; rollback and affected-row
checks remain implemented, while the disposable trigger proof covered rollback
after supersession had occurred but candidate release failed.

## Follow-up

IPM-031 should cover the comprehensive revision workspace and navigation.
