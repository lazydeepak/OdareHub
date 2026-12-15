# Manufacturing/ProductionEntries — Work

## Current Focus

IPM-038 bounded organization-scoped target monitoring and IPM-linked submission
identity on the existing ProductionPlans/ProductionEntries surfaces, without
introducing a production-order release lifecycle or competing execution
subsystem.

## In Progress

- [x] OH-MFG-LIFECYCLE-USABILITY-01 (DEV, 2026-12-16): explicit
  administrative lifecycle actions (Open/Post/Cancel) via a
  lifecycle-only mode inside the existing update transaction —
  strict id/expected/target input, locked-state transition validation
  with stale rejection, unrelated fields preserved verbatim from the
  locked row (no snapshot replay), shared executor so ordinary edit
  compatibility is preserved. Lifecycle panel + evidence-first
  timeline on the edit surface; QC presentation stays independent.
  Database-free probe **32/32**; lifecycle **22/22**, update integrity
  **33/33**, IPM-042 **57/57**, disposition **64/64**; gates pass.
  Baseline `f9519cd` (published atop `0f8c1bf`, another slot's commit
  that landed in the shared tree during implementation).
- [x] OH-MFG-ORG-SELECTION-01 (DEV, 2026-12-16): ProductionEntries
  organization-selection usability — shared `resolveMonitoringAdmission`
  (strict parse, single-eligible auto-select with independent membership
  proof, malformed/unavailable fail-closed) now drives the overview
  report form and the shift report; the entries index gained an
  eligible-organization selector that explicitly preserves the legacy
  all-unlinked branch as the absent-selection default (no auto-select);
  export/report/shift navigation carries organization context only when
  admitted (no `organization_id=0` links, deliberate reset preserved).
  Database-free probe **39/39**; IPM-038 **38/38**, execution navigation
  **46/46**, shift report **79/79**, organization input **105/105**;
  architecture gates PASS. Baseline `e8f1359`.
- [x] OH-MFG-ENTRY-DELETE-INTEGRITY-01 (2026-12-15): administrative
  deletion made transactionally coherent (locked revalidation,
  plan→entry locks, single transaction with/without ledger table,
  explicit disposition refusal, gone-verification, in-transaction
  audit, independent post-commit sync). Retention policy for Posted
  entries and exact QC/Dispatch dependents explicitly left open.
  Database-free probe **24/24**; regressions/gates pass.
- [x] OH-MFG-SHIFT-REPORT-01 (2026-12-15): date-and-shift production
  report extending the existing overview report contribution —
  owner-local shift report service, canonical report/export/print
  routes with short-path aliases, strict admission before retrieval
  and CSV headers, recorded-vs-Posted Product-grain summaries with
  exact decimal arithmetic, bounded coverage with explicit
  incomplete states. Database-free probe **70/70**; IPM-038/lifecycle
  regressions and architecture gates pass. Authenticated/print/DB
  qualification deferred; posting authority unchanged.
- [x] OH-MFG-ENTRY-UPDATE-INTEGRITY-01 (2026-12-15): administrative
  ProductionEntry update made transactionally coherent — locked
  revalidation (plan→entry), entry+ledger+audit in one transaction,
  after-state verification, positive-to-zero balance recalculation,
  independent post-commit coverage/handoff. Database-free probe
  **33/33**; regressions and architecture gates pass. Posting-authority
  Owner decision remains pending and unchanged.
- [ ] OH-MFG-EXECUTION-NAV-01 (form-context continuity + exact-plan index
  filter) implemented 2026-12-15; see Completed. Disposable qualification
  blocker below is unchanged.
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

- [x] 2026-12-15 — OH-MFG-EXECUTION-NAV-01: explicit plan/organization
  navigation now establishes form context through the pure
  `ProductionEntryPlanReferenceService::resolveFormContext` — a different
  explicit plan drops all previous-attempt session values and the stale
  submission identity (fresh identity downstream; fingerprint binding in
  `create()` unchanged), same-plan retries preserve the feedback loop,
  malformed explicit references fail closed without downgrading to generic
  unlinked creation. Index gained an exact `production_plan_id` filter
  admitted against the persisted plan organization (fail-closed `1=0`
  otherwise, no legacy fallback). Canonical GET index/add routes
  registered; short GETs redirect, POST form target unchanged. Probe
  **40/40**; bounded form correction 2026-12-15: the add template no longer
  lossy-casts linked plan/organization hidden fields and renders no usable
  form (either variant) when the intended linked context is invalid,
  contradictory or denied — controller passes `linked_context_failed`
  (probe now **46/46**, incl. controller-to-view contract checks).
  IPM-037 **53/53**, IPM-038 **38/38**. IPM-042 probe drift (2 failures from
  later leader-authority vocabulary in the untouched detail view) was
  reconciled test-only in `e2657a1` by scoping its panel assertions to the
  quality panel region — now **57/57** with no QC assertion weakened.
  Evidence:
  `modules/ProductionEntries/Tests/probe_execution_navigation.php`.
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
