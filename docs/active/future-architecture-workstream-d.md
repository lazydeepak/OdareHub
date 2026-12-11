# Future Architecture Workstream D — Composition, UX, Search, Scale, Operability

Status: Active pressure-test brief.

Canonical authority: `docs/architecture/odarehub-future-architecture-planning-brief.md`.

## Objective

Expose failure modes around unified experience, reporting/search projections, progressive complexity, authorization visibility, scale, and operational burden before any Shared/Foundation restructuring.

## Focus

- unified UX versus backend identity/storage/ownership reality
- composed projections, read models, indexes, search, dashboards, analytics, and reporting
- projection truth: source domains, freshness/staleness, ACL filtering, rebuild behavior, current/effective/historical state
- progressive complexity and the small-business null case
- permissions visibility, delegated administration, and authorization below presentation
- performance, indexing, archival, partitioning, disaster recovery, export/offboarding, and developer cognitive load
- avoiding hidden sources of operational truth in dashboards, indexes, or reports

## Required common gauntlet

Address these seven scenarios from this workstream's perspective:

1. multi-role object
2. multi-company contextual truth
3. historical audit
4. correction/merge-split
5. partial cross-domain failure
6. extension lifecycle
7. small-business null case

## Method

Stress-test composed UX and read models without assuming unified storage or ownership. Compare direct reads, projections, composition services, and indexes. Make staleness, authorization, rebuild, and historical semantics explicit.

## Boundaries

- Do not redesign the canonical brief.
- Do not make implementation changes or migrations.
- Do not introduce runtime projection infrastructure.
- Do not restructure Shared/Foundation code, schema, storage, or runtime behavior.

## Required output

Produce the workstream deliverables listed in the canonical brief, with special attention to Projection Truth Rule violations, scale risks, small-business operational burden, and read-model decisions safe to defer.
