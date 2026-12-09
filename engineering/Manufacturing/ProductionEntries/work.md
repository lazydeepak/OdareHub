# Manufacturing/ProductionEntries — Work

## Current Focus

IPM-038 bounded organization-scoped target monitoring and IPM-linked submission
identity on the existing ProductionPlans/ProductionEntries surfaces, without
introducing a production-order release lifecycle or competing execution
subsystem.

## In Progress

- [ ] Preserve the qualification blocker until valid owner-controlled
  `OH_IPM_*` evidence is available.
- [ ] Keep all release, material/inventory, machine-performance, staff/operator,
  scheduling, procurement, reservation, and cross-organization capabilities
  excluded from this slice.

## Next

- [ ] Run governed disposable acceptance only after valid attestation.

## Blocked

- Governed disposable qualification and installed-database verification remain
  blocked by missing owner-controlled `OH_IPM_*` attestation.
- No authoritative production-order release boundary exists in the current
  ProductionPlans workflow; IPM-linked entries must remain explicitly
  planning-reference records.

## Completed

- [x] Added nullable planning-reference and recorded-execution fields through
  forward migration `002_ipm037_plan_references_and_actuals.sql`; historical
  ProductionEntries remain un-attributed.
- [x] Added exact organization/Product/plan/revision/snapshot validation,
  immutable reference preservation, and strict IPM quantity validation.
- [x] Added a pure planned-versus-recorded projection that explicitly keeps
  staff, material, and release semantics unresolved.
- [x] Updated the existing ProductionPlans queue so IPM-linked actuals are
  aggregated by plan and eligible InProgress plans link into the existing
  ProductionEntries form.
- [x] Added database-free IPM-037 contract coverage: **32/32**.
- [x] Completed the second-pass review of legacy compatibility, hook-level
  immutability, queue plan attribution, route confinement, and localization.
- [x] IPM-037A corrected exact EntityStore hook arithmetic, direct linked-entry
  organization reauthorization, isolated loader portability, queue organization
  parity, and incomplete-actual reporting; focused coverage is now **49/49**.
- [x] IPM-037B added a source-level transaction boundary for linked plan
  admission: the selected plan is locked with `FOR UPDATE`, revalidated under
  the lock, and entry/ledger work commits or rolls back together. Focused
  coverage is now **53/53**.
- [x] IPM-037B consolidated owner decisions and IPM-038 scope classification in
  `docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`.
- [x] IPM-038 implemented bounded linked submission identity,
  organization-scoped monitoring, Posted-only achievement, incomplete-data
  disclosure, and existing queue/index/report/export extensions.
- [x] IPM-038A corrected incomplete Posted quantities so monitoring and queue
  projections expose unavailable values rather than false zeroes; focused
  coverage is **38/38**.

## IPM-038 implementation evidence

- [x] Organization-scoped monitoring service and route/query boundaries.
- [x] IPM-linked submission identity migration and replay/conflict handling.
- [x] Posted-only achievement projection and incomplete-data disclosure.
- [x] Database-free focused contract coverage (**32/32**).
- [x] IPM-038A integrity review and defect correction coverage (**38/38**).
- [ ] Governed disposable qualification after valid owner-controlled attestation.

## Evidence

- Starting baseline: `0ad3434` (IPM-036A closeout).
- Implementation evidence:
  `docs/architecture/ipm/ipm-037-production-entry-integration-2026-12-01.md`.
- IPM-037A review:
  `docs/architecture/ipm/ipm-037a-execution-integrity-review-2026-12-01.md`.
- IPM-037B owner package:
  `docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`.
- IPM-038 closeout:
  `docs/architecture/ipm/ipm-038-production-monitoring-submission-identity-closeout-2026-12-02.md`.
- IPM-038A second-pass closeout:
  `docs/architecture/ipm/ipm-038a-production-monitoring-integrity-review-2026-12-02.md`.
