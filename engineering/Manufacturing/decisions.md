# Manufacturing — Decisions

### 2026-12-15 — Demand preview coverage and membership-failure honesty (OH-OPS-BUSINESS-CONTINUITY-01 final closeout)

**Status:** Accepted and implemented.

The preview establishes demand-module admission before querying and
requires existing Product records with positive persisted
organization at the SQL boundary; membership resolution outcomes are
classified through `ProductOrganizationScope::membershipFailureKind()`
so non-throwing malformed/unavailable resolver results fail the
preview closed as unavailable evidence instead of silently shrinking
it to an empty population. Truncation is disclosed consistently,
including on empty previews after a bounded scan, and purchasing
availability remains independent of Manufacturing evidence
availability. The administrative Product contract for this surface is
documented in the controller: application access + demand-module
access + per-Product organization membership (operator assignment
scopes are confined-surface contracts and are not imported here).

**Evidence:** `probe_demand_procurement_continuity.php` (**41/41**);
architecture gates PASS.

### 2026-12-15 — Demand preview admission integrity (OH-OPS-BUSINESS-CONTINUITY-01 closeout)

**Status:** Accepted and implemented.

The demand preview now establishes demand-module admission before any
query, requires existing Product records with positive persisted
organization at the SQL boundary, applies membership admission before
the 25-row preview limit (bounded 200-row scan with conservative
truncation disclosure), and keeps Manufacturing availability
independent of purchasing availability. Legacy NULL-organization
products no longer enter the new projection (existing broader
dashboard behavior outside the projection is unchanged).

**Evidence:** `probe_demand_procurement_continuity.php` (**28/28**);
architecture gates PASS.

### 2026-12-15 — Demand-to-procurement purchasing continuity projection (OH-OPS-BUSINESS-CONTINUITY-01)

**Status:** Accepted and implemented (read-only).

The administrative Demand Workspace now previews generated procurement
demands (bounded, admission before limit) with purchasing
relationships prepared exclusively by Procurement's
`purchasingLinksForManufacturingDemands()`: Manufacturing owns demand
selection and Product-organization admission (current Product
ownership as a present read boundary, labeled legacy-unlinked when
absent — never historical demand ownership); Procurement owns
relationship selection and disclosure behind `procurement.view` +
Requests module access + verified membership, checked before any
purchasing query. States are scope-aware: exact / multiple /
incomplete / no admitted match / not intaken (only when zero
candidates exist globally) / not authorized / unavailable, with no
hidden-record counts or identifiers exposed. Linked rows navigate to
the existing Procurement report trace under its own admission.
Decision E, intake, generation, and all mutation paths are unchanged.

**Evidence:** `probe_demand_procurement_continuity.php` (**20/20** —
behavioral classification incl. multiple/incomplete/no-admitted/
not-intaken); Procurement queue/trace/report regressions pass;
architecture gates PASS.

### 2026-12-15 — Dispatch admission integrity and governance-authorization closeout (OH-MFG-DISPATCH-CONTINUITY-01 completion)

**Decision status: IMPLEMENTED.**

Exact dispatch admission now always establishes the persisted
ProductionPlan — existence, organization parity with the entry, and
Product parity — regardless of machine-assignment restrictions;
unrestricted scope no longer means unrestricted record integrity.
Current-plan and actual-entry machine restrictions apply on top of that
integrity baseline, and organization membership is still proven through
the upstream chain. A populated QC reference is exact only when that QC
record itself chains to the admitted entry (`qc_exact`); an unlinked
contextual QC reference beside an exact production link is presented as
production-exact with the QC identity withheld, never promoted.
`dispatchExactContext()` additionally requires independent Dispatch
module access (`canAccessModule('dispatch')` via the established
platform contracts) on top of production scope and leader-view
permission, admits the upstream context itself for legitimately empty
collections (invalid/nonexistent/unauthorized upstream contexts are
denied, never valid-empty), and the projection discloses its 20-record
bound as a preview limit.

Administrative governance authorization is closed at the existing
rules: `approvalAction()` now engine-validates reject and every
lifecycle action (registry permission, current state, mandatory
reason/note) before the direct service writes that previously enforced
none of them, unlock-override additionally requires the reopen registry
permission, and lifecycle effects actually performed are audited via
the existing `auditWorkflowLifecycle()` (engine governance events are
not claimed for direct writes). The released finalize sequence now
runs inside one transaction (status write, transition record, ledger
sync) with handoff synchronization moved post-commit so a secondary
failure can never misreport a committed transition as nonexistent.
The legacy confined dispatch create now enforces the established
mutating-profile, Dispatch-module, and Product-assignment restrictions
before its unchanged INSERT; OH-AUTO4-MFG-002 remains blocked for
confined mutation as recorded previously.

**Evidence:** `probe_dispatch_continuity.php` (**48/48**); handoff
continuity **27/27**; architecture gates PASS.

### 2026-12-15 — Confined exact dispatch context and mutation dependency reconciliation (OH-MFG-DISPATCH-CONTINUITY-01)

**Decision status: IMPLEMENTED (visibility); mutation remains blocked as recorded below.**

The existing confined Dispatch workspace now consumes strict exact
contexts (`dispatch_entry_id`, `production_entry_id`, `qc_entry_id`) via
`ProductionOperationService::dispatchExactContext()`: malformed identifiers
are invalid with no unfiltered fallback (the general bundle window is
suppressed under any exact navigation); `dispatch_entries.leader.view`
gates dispatch evidence and an explicit QC context additionally requires
`qc_entries.leader.view`; every row re-derives its upstream chain
(entry→plan→organization) with Product/plan/entry/QC parity, Product and
machine assignment scope, and persisted organization membership.
Business `dispatch_status`, governance `workflow_state`/`approval_status`,
and fulfillment `completion_status` are presented as separate fields;
handoff tracking appears only under `ops.handoff.view`. Handoff dispatch
lines link into this context; no administrative destination is exposed.
No confined dispatch mutation was added.

**Quantity/release findings (no policy changed).**
`DispatchWorkflow::validateRelease()` applies order-outstanding, QC-link,
stage-allowance, and ledger checks for released outcomes, and
`releasableQcQty()` is `pass_qty` minus previously released quantity for
the **same** QC identity. It does not verify approved QC governance,
Posted production, or execution-chain parity (parity at link level was
added this assignment), and multiple inspections of one entry each carry
their own pass-quantity allowance, so they can double-count the same
physical output unless stage/ledger allowances happen to cap it. There
are no reservation/locking semantics against concurrent writers. No
cumulative-release policy was invented; a read-only breakdown must never
be labeled an available-to-dispatch balance.

**Confined creation-path finding (no behavior change applied).**
`POST /u/dispatch/create` is a direct Shell INSERT (product/date/
quantity/destination only; status `Ready`, approval `Draft`, completion
`draft`): no DispatchWorkflow validation, no Product existence/assignment
or fulfillment-mode check beyond a positive id, no organization, no
exact linkage, and no transition/ledger/handoff/audit recording. Gating
or removing it requires the unresolved operator-eligibility and
record-scope decisions below, so it is documented and left intact rather
than silently narrowed by an invented rule.

**OH-AUTO4-MFG-002 reconciliation (still BLOCKED for mutation).** Against
the seven-point irreducible dependency: (1) eligible profiles/per-action
keys — **unresolved** (no approved confined dispatch actor contract);
(2) record-scope predicate — read-side exact-chain admission now exists
and is reusable, mutation scope still needs Owner approval;
(3) one canonical state machine mapping dispatch_status /
workflow_state+approval_status / completion_status — **unresolved**
(three coexisting vocabularies, incl. the finalize bypass corrected
this assignment); (4) migration-owned schema readiness — **unresolved**
(runtime `ensureSchema()` DDL is the current pattern); (5) one
transaction boundary — admin create partially establishes one
(insert+ledger+transition), engine governance path does not;
(6) audit authority/failure semantics — **unresolved** (separate
transition-history and governance-event authorities);
(7) duplicate/concurrent semantics — **unresolved** (no submission
identity or unique key on dispatch_entries). A narrow Draft-only
creation facade is technically constructible without release authority
(`DispatchWorkflow::prepareForSave` with status Draft triggers no
release/ledger checks; downstream Ready/Partial/Dispatched transitions
remain gated), but it is **not** implemented here: eligibility of
confined actors to record even a Draft, and its record scope, are
precisely decisions (1)–(2). Recording a planned entry, preparing
fulfillment, authorizing release, recording dispatch, and confirming
completion remain five separately authorize-able acts.

**Evidence:** `probe_dispatch_continuity.php` (**38/38**); handoff
continuity **27/27**; architecture gates PASS.

### 2026-12-15 — Exact dispatch relationship admission and bounded admin corrections (OH-MFG-DISPATCH-CONTINUITY-01)

**Decision status: IMPLEMENTED.**

Confined dispatch evidence now passes every candidate through the pure
`ProductionOperationService::dispatchRelationshipAdmitted()` admission:
Product, ProductionPlan, ProductionEntry, and (under QC evidence
authority) QCEntry references must all agree with the admitted upstream
chain; a populated contradictory reference excludes the row, absent
optional references are not contradictions, and at least one exact
anchor (admitted entry or admitted QC identity) is required.
Organization admission is inherited from the admitted upstream entry
(dispatch rows carry no organization identity). Without QC authority a
populated QC reference admits only via the exact production link and
the QC identity remains stripped.

Bounded administrative corrections on existing paths only: strict
identifier parsing replaces lossy `(int)` coercion for dispatch record
and link identities on create/update/draft/transition/approval;
create/update assert populated-link consistency (existence, Product
parity, entry/plan/QC agreement) before save; `DispatchWorkflow::
validateRelease()` now rejects daily-order/QC links belonging to
another product and QC links contradicting populated entry/plan
references; and the governance `finalize` path (released outcome) now
passes `DispatchWorkflow::transition()` release validation — recording
its lifecycle transition, ledger sync, and handoff sync — instead of
writing `Dispatched` directly. No fulfillment-mode, quantity-allocation,
or lifecycle policy was changed; exact-linked organization admission
for admin mutation and cumulative multi-inspection release authority
remain unresolved dependencies for the mutation proposal.

**Evidence:** `apps/Manufacturing/Tests/probe_dispatch_continuity.php`
(**24/24**, behavioral admission cases incl. contradiction exclusions);
handoff continuity **27/27**; architecture gates PASS.

### 2026-12-15 — Record-linked handoff visibility is descriptive tracking evidence (OH-MFG-HANDOFF-CONTINUITY-01)

**Decision status: IMPLEMENTED.**

The confined recorded-entry workspace now discloses existing
`handoff_tracking` evidence for exact admitted records through a new
read-only `HandoffBoardService::exactTracking()` seam: one persisted row by
exact entity/stage, decorated with the board's existing SLA policy, with no
schema initialization, no synchronization, and no actor-identifying fields
(owner role label and an explicit-assignment flag only). Disclosure gates:
`ops.handoff.view` for tracking rows (the board's established visibility
authority), the existing `qc_entries.leader.view` boundary for QC-linked
evidence, and `dispatch_entries.leader.view` for dispatch records. Dispatch
rows qualify only by persisted `production_entry_id` or an admitted exact
`qc_entry_id` with Product parity; non-admitted QC linkage is stripped, and
contextual (Product/date/quantity) association is never presented as exact.
Denied, unavailable, absent, and present evidence are distinct states.
Presentation is descriptive only — stored tracking state (ready/blocked/
released/entered) is shown alongside authoritative business state with an
explicit note that tracking proves neither posting, approval, release, nor
dispatch. No new table, stage registry, assignment model, SLA system,
notification, or mutation was introduced; shift-handoff notes and the admin
board are unchanged.

**Tracking-consistency finding (recorded dependency, not redesigned here):**
governance transitions (approve/reject/reopen/cancel/finalize) do not
synchronize `qc_to_dispatch` tracking, whose sync is quantity-driven
(pass-quantity based). Reject/reopen/cancel can therefore leave a stale
“ready” tracking row. This increment mitigates descriptively (business
quality state is shown next to tracking state); correcting stage-entry/
release semantics — e.g. an authoritative sync invocation point or
governance-aware stage rules — is a subsequent assignment candidate.

**Evidence:** `apps/Manufacturing/Tests/probe_handoff_continuity.php`
(**27/27**); operator recording **56/56**, QC recording **45/45**, QC
approval **48/48**, disposition **42/42**; architecture gates PASS.

### 2026-12-15 — Disposition quantity range contract

**Decision status: IMPLEMENTED.**

Disposition quantities are parsed as exact integer ten-thousandths by a general, overflow-safe parser. The `DECIMAL(14,4)` column bound (at most 10 whole digits and 99,999,999,999,999 units) is applied only to submitted disposition quantities at the insertion boundary, via `submittedQuantityUnits()`. Values outside a contract are rejected as `null`; they are never clamped, truncated, rounded, or converted to zero. The parser documents a 64-bit integer runtime requirement.

Rejected quantities (`DECIMAL(14,2)`) and accumulated disposition totals legitimately exceed the column bound and must keep parsing exactly; the general parser supports up to the signed 64-bit unit limit.

The storage bound is additional to the existing rule that dispositions cannot exceed the entry's rejected quantity.

Evidence: `apps/Manufacturing/modules/ProductionEntries/Tests/probe_production_disposition_contract.php` (**64/64**).

### 2026-12-15 — Rejected edit input restoration

**Decision status: IMPLEMENTED.**

Rejected ProductionPlans edit input may be restored for presentation only,
through session state bound to the exact plan id and authenticated user,
consumed once and expiring after ten minutes. Only whitelisted editable fields
are restored; persisted governance, identity, ownership, organization, and
engineering fields remain authoritative. Pinned plans exclude Product and
planned quantity, and locked plans restore nothing.

This does not change submission authority, authorization, lifecycle, or
persistence behavior. The Core `EntityStore` double write and ignored update
result remain separate Core debt.

Evidence:
`apps/Manufacturing/modules/ProductionPlans/Tests/probe_production_plan_edit_feedback.php`
(**31/31**).

### 2026-12-15 — Organization identifier input contract

**Decision status: IMPLEMENTED.**

Organization selection input is parsed into `absent | selected | invalid`
before any resolution. Absent covers a missing parameter, an empty string, and
the existing zero sentinel. Selected requires a canonical positive decimal
string or positive integer that is representable. Leading zeros, trailing
characters, decimal/scientific notation, negatives, arrays, booleans, floats,
overflow, and whitespace-padded values are invalid and never reach
`ProductOrganizationScope` or a legacy branch. The membership resolver remains
the admission authority for a selected identifier.

Evidence:
`apps/Manufacturing/Tests/probe_organization_selection_input.php` (**105/105**).

### 2026-12-15 — Parts search Unicode length contract

**Decision status: IMPLEMENTED.**

The parts search limit is **80 Unicode code points** in both the Manufacturing
consumer and Shell navigation normalization. Code points are counted with
`mb_strlen` when available and a `/u` regex fallback otherwise. The HTML
`maxlength` counts UTF-16 code units, so supplementary-plane characters may be
stricter in the browser; that residual difference is documented, not claimed
equal.

Malformed UTF-8 is rejected. The existing 120-byte selector prefix keeps its
byte limit but truncates on a UTF-8 boundary so no character is split.

Evidence:
`apps/Manufacturing/Tests/probe_parts_search_unicode.php` (**27/27**),
`apps/Shell/Tests/probe_operator_parts_search_context.php` (**38/38**).

### 2026-12-12 — Stale Supply/Workflow report declarations removed

**Decision status: IMPLEMENTED (declaration cleanup).**

The Supply and Workflow modules declared `manufacturing.supply.overview` and
`manufacturing.workflow.overview` with `Views/report.php` and `Views/export.php`
that never existed; neither module has a view, controller, or report route, so
the registry entries could only 404. The declarations were removed instead of
inventing unspecified report content.

Re-add each report with a real view, export, and route once the owner defines
what it should show. `platform.company_setup.overview` is Platform-owned and
outside this change.

Evidence: `docs/architecture/archive/audits/report-contribution-audit.md` (G-05).

### 2026-12-12 — Leader authority implementation

**Decision status: APPROVED AND IMPLEMENTED (source level; qualification blocked).**

- Machine operational state is recorded evidence with a fixed vocabulary and is
  never derived from `status`, `is_active`, plan rows, or queue counts.
  Interventions are append-only, organization-owned, single-open, and restore
  the recorded prior state when closed.
- Dispositions are append-only `rework|reject|scrap` records bounded by the
  entry's recorded rejected quantity; QC links must be exact and no yield,
  defect rate, or quality score is derived.
- Shift normalization is read-only and preserves historical values.
- Shift handover reuses `handoff_tracking` through a `shift_handover` stage.
- Machine availability remains `unavailable`; this adds no scheduling,
  reservation, allocation, release, or execution authority.

Evidence:
`docs/architecture/leader-authority-owner-decision-packages-2026-12-12.md`.

### 2026-12-12 — Leader shift exception board and operator locale ownership

**Decision status: IMPLEMENTED (read-only).**

The existing operator machines view may show one consolidated exception list
built only from already scope-filtered workboard rows: delayed jobs, waiting QC,
then at-risk jobs. Rows are deduplicated by machine, product, and planned
quantity (the more urgent classification wins), bounded to 20, and link only to
existing `/u/{username}/machines?machine_id=` filters. It adds no availability,
scheduling, allocation, or release meaning.

Operator labels are owner-scoped: `apps/Manufacturing/Resources/lang/{en,ja,ne}.php`
overlay Core's `app/Locale` in `load_locale()`, so additive operator features need
no Core change. Legacy Core keys remain until a separately approved cleanup.

Evidence:
`docs/architecture/archive/audits/leader-experience-dependency-reconciliation-2026-12-12.md`,
`apps/Manufacturing/Tests/probe_operator_shift_exceptions.php` (**14/14**).

### 2026-12-12 — IPM-044A owner decision package

**Decision status: APPROVED AND IMPLEMENTED (database-free) 2026-12-12.**

The six IPM-044 prerequisites (machine catalog policy, legacy NULL-row policy,
`PartMachineMap` meaning, engineering acceptance policy, machine read
permission, and snapshot policy) were approved as recommended in
`docs/architecture/ipm/ipm-044a-machine-evidence-read-boundary-owner-decisions-2026-12-12.md`.

Machines and PartMachineMap remain the owners of machine identity and
Product–Machine eligibility. The implemented seam adds nullable organization
ownership migrations (committed, not executed), organization-admitted read
projections that exclude NULL-owned rows, an InjectionMolding compatibility
evidence boundary over explicit snapshots, and ProductionPlans packet states
limited to `machine_catalog_unavailable`, `eligibility_unavailable`,
`not_eligible`, `compatibility_unresolved`, `confirmed_incompatible`, and
`engineering_evidence_only`.

`machine_availability` remains `unavailable`: no maintenance, scheduling,
reservation, allocation, telemetry, or release authority exists. The packet's
`mold_changeover` estimate is descriptive engineering evidence only. Operational
qualification remains blocked by missing owner-controlled `OH_IPM_*`
attestation.

### 2026-12-03 — IPM-042 ProductionEntries quality traceability integration

**Decision status: OWNER-APPROVED — bounded detail-surface implementation.**

The existing ProductionEntries edit/detail surface may display the existing
`QcTraceabilityService` organization-scoped read model. The consumer remains
read-only and exact-link only. It displays QC identity/type/lifecycle,
checked/pass/fail quantities, historical attribution, and production-quantity
completeness. Multiple rows remain individual and use the read model's
deterministic `production_date DESC, qc_entry_id DESC` order with its existing
bound of 200 rows; no repeated inspections are combined.

The consumer requires the persisted ProductionEntry organization to resolve
through the existing authenticated membership context and independently
requires the existing `qc_entries.leader.view` authorization. Missing
authorization, organization context, read-model failure, and absent exact
evidence render non-disclosing localized states. No QC drill-down, new route,
permission, metric, report, export, mutation, release, disposition, or
ProductionPlans integration is included.

This records implementation scope only; actual disposable qualification remains
blocked by missing owner-controlled `OH_IPM_*` attestation.

### 2026-12-04 — IPM-043 proposed production control boundary

**Decision status: PROPOSED — no implementation authorization.**

The next Manufacturing increment should be a read-only readiness packet on the
existing ProductionPlans detail surface, followed separately by an explicit
production-release decision. ProductionPlans remains planning authority and
ProductionEntries remains recorded-execution authority. `InProgress`, an IPM
planning reference, or a pinned mold revision must not be treated as release.

Recommended policy options:

1. **Recommended:** ProductionPlans owns a distinct `Released` state and
   permission after readiness checks; ProductionEntries admits execution only
   from `Released`.
2. ProductionPlans owns the release decision but delegates a cross-stage
   release check to Workflow; this adds coordination without changing domain
   ownership.
3. ProductionEntries infers release at first execution; **not recommended**
   because it conflates planning and recorded achievement.

The read-only readiness packet may proceed with explicit unresolved states and
existing read authority. Release mutation requires owner decisions for blocker
semantics, machine shared-catalog/availability authority, MaterialManagement
inventory-read authority, and whether staffing is a release prerequisite.
Material reservations, procurement requests, stock movement, staff assignment,
machine allocation, cancellation/correction lifecycle, and operational
deviation decisions remain deferred.

### 2026-12-04 — IPM-043 read-only readiness packet implementation

**Decision status: IMPLEMENTED — bounded read-only projection; release mutation
remains unapproved.**

The existing ProductionPlans detail surface may display an organization-
admitted readiness packet. The packet reuses the existing organization
membership, ProductionEntries Posted-only reporting, and InjectionMolding
read-only revision seams. It displays exact planning identity, immutable
historical snapshot evidence, recorded execution, and explicit unresolved or
unavailable resource states.

The packet must not produce an overall readiness score, infer machine/material/
staffing availability, treat theoretical material requirements as inventory,
or treat `InProgress`, workflow approval, planning references, or pinned
snapshots as production release. Production release remains
`not_authorized` until the separate owner decisions above are approved.

Evidence:
`docs/architecture/ipm/ipm-043-production-control-readiness-boundary-closeout-2026-12-04.md`.

### 2026-12-06 — IPM-044 machine authority assessment

**Decision status: ASSESSMENT COMPLETE — implementation not authorized.**

Machines remains the canonical machine/specification owner and PartMachineMap
remains the Product–Machine eligibility owner. InjectionMolding owns the pure
explicit-snapshot compatibility assessment; ProductionPlans may consume only
organization-admitted evidence; ProductionEntries remains historical execution
evidence.

Current Machines and PartMachineMap schema/controller paths do not establish
organization ownership. Machine `status`, `is_active`, plan dates, queue
counts, historical machine IDs, and active Product–Machine mappings must not be
treated as operational availability, maintenance validity, scheduling,
allocation, reservation, production release, or execution authority.

The recommended next slice is an owner-approved, organization-admitted,
read-only machine and Product–Machine evidence seam consumed by the existing
ProductionPlans readiness packet. It must preserve separate eligibility,
engineering compatibility, and availability states. No machine-readiness
implementation starts until the machine catalog policy, legacy-row policy, map
semantics, engineering acceptance policy, permission, and snapshot policy are
decided.

Evidence:
`docs/architecture/ipm/ipm-044-machine-compatibility-availability-authority-assessment-2026-12-06.md`.

### 2026-12-03 — IPM-041 QC consumer readiness

**Decision status: PROPOSED — technically bounded; implementation blocked.**

`QcTraceabilityService` is the only supported IPM-040 consumer seam. A future
consumer should begin in the existing ProductionEntries surfaces because
ProductionEntries owns recorded execution. It must remain read-only,
organization-admitted, exact-link only, and descriptive.

No user-facing quality evidence, QC drill-down, ProductionPlans integration,
historical mold/revision integration, report, export, dashboard, widget,
permission, or route is approved by this assessment. The owner must approve
the exact fields, lifecycle/incomplete states, multiple-row behavior,
organization/permission boundary, and the prohibition on derived quality
metrics before implementation.

The direct QC writers in `ProcessingOperationService` and
`DemandWorkExecutionGeneratorService` remain legacy compatibility paths. No
IPM correction is justified without evidence that either path is an
IPM-linked admission bypass.

Evidence:
`docs/architecture/ipm/ipm-041-qc-consumer-readiness-assessment-2026-12-03.md`.

### 2026-12-03 — IPM-040 QC traceability foundation

**Decision status: IMPLEMENTED — bounded source foundation; qualification
pending.**

QCEntries now has an additive nullable exact `production_entry_id` reference.
Only canonical QC create/update admission may use it, and only after the
persisted ProductionEntry organization, Product, plan, and IPM snapshot chain
are admitted. Existing unlinked/legacy QC writes remain compatible and are not
backfilled. The read-only projection preserves QC lifecycle and descriptive
checked/pass/fail quantities, with explicit incomplete historical attribution.

Production rejection remains distinct from QC failure or ledger synchronization.
No defect, disposition, lot/batch, corrective-action, release, inventory,
staffing, report/export, dashboard, route, Core, or IPM-041 behavior was added.
Qualification remains blocked by missing owner-controlled `OH_IPM_*` evidence.

### 2026-12-01 — IPM-036 ProductionPlans revision admission

**Decision status: IMPLEMENTED — bounded opt-in integration.**

- The existing ProductionPlans `approve` action remains a generic workflow
  transition (`Planned` to `InProgress`); it is not treated as a production
  release boundary.
- Exact InjectionMolding revision pinning occurs only on the existing
  `ProductionPlanService::create()` path when all organization, mold, revision,
  and Product admission identities are explicitly supplied.
- New pinned plans require validated organization membership, a genuinely
  released revision, and Product/mold/revision organization identity parity.
  Ordinary legacy plan creation remains unchanged.
- The forward migration keeps `organization_id` and all IPM pin/snapshot fields
  nullable so historical plans are not backfilled or reinterpreted.
- Engineering inputs, explicit assumptions, and the complete IPM-035 result are
  stored as immutable JSON text snapshots under the `ipm-036-v1` contract
  marker. Material availability, machine availability, staffing, scheduling,
  allocation, procurement, and operational readiness remain unresolved data.
- Revision identity and snapshot fields cannot be changed through
  `ProductionPlanService::update()`. Revision release remains solely owned by
  `MoldRevisionMutationService`.
- Second-pass review also makes pinned `product_id` and `planned_qty`
  immutable, preserving correspondence between the plan and its IPM-035
  calculation snapshot.

### 2026-12-01 — IPM-037B execution integrity and monitoring prerequisites

**Decision status: PARTIAL — source correction accepted; owner policy approval
and disposable qualification remain pending.**

Linked ProductionEntry admission now uses the existing transaction boundary:
the authoritative plan row is locked with `FOR UPDATE`, the existing
organization/Product/`InProgress`/snapshot contract is revalidated under the
lock, and entry plus ledger synchronization commit or roll back together.
This preserves the planning-reference boundary and does not turn generic
approval into production release.

The accompanying owner package keeps organization-scoped monitoring,
duplicate-submission identity, cancellation/deletion history, effective
achievement state, release authority, material/inventory, machine, and staff
authority unresolved until explicitly approved. IPM-038 remains unimplemented.

Evidence:
`docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`.

### 2026-12-02 — IPM-038A production monitoring integrity review

**Decision status: PARTIAL — one projection defect corrected; disposable,
authenticated HTTP, browser, and concurrency qualification remain blocked.**

The second pass found that `COALESCE(SUM(...), 0)` in organization monitoring
and Production Queue projections converted a Posted record with a missing
quantity into a false zero. The projections now return an explicit unavailable
value whenever any included Posted record is incomplete, carry an incomplete
count through the queue, and render localized incomplete states. Database
DECIMAL sums remain text-bound at the monitoring boundary; no new arithmetic or
ownership authority was added.

Evidence: IPM-038A focused coverage **38/38**, IPM-037B **53/53**, and
`docs/architecture/ipm/ipm-038a-production-monitoring-integrity-review-2026-12-02.md`.

### 2026-12-02 — IPM-039 QC traceability read-model assessment

**Decision status: PROPOSED — assessment complete; implementation not approved.**

QCPlans/QCEntries remain the inspection planning and quality-decision owners.
ProductionEntries remains the recorded-execution owner, and production
rejections remain distinct from QC failures and any future scrap/disposition.
The current repository does not prove exact QC-entry-to-ProductionEntry
traceability, organization-scoped QC visibility, historical mold/revision
attribution, or quality-metric semantics. Existing QC quantities and reports are
descriptive records only until owner policy and record admission are established.

The next eligible slice is a separately approved read-only,
organization-admitted QC traceability projection that reuses existing QC
workflow/audit authorities and preserves incomplete or legacy-unattributed
states. QC-ORG-01 through QC-EXPORT-09 and valid `OH_IPM_*` qualification
attestation remain prerequisites.

Evidence:
`docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`.

### 2026-12-01 — IPM-035A ProductionPlans integration boundary

**Decision status: REVIEW COMPLETE — superseded for implementation by the
explicit IPM-036 bounded decision recorded above.**

ProductionPlans remains the owner of planned-record lifecycle and workflow.
InjectionMolding remains the owner of released mold-revision identity and the
pure `MoldProductionRequirementCalculator`. The existing plan
`reference_doctype/reference_name` pair is generic provenance, not an exact
revision pin. The future pin must be admitted at the existing
`ProductionPlanService::create()` boundary using the exact released revision
read seam; it must not be added during status transition or by calling the
revision release operation as a side effect.

The future plan record requires an owner-approved organization contract and
immutable release-time engineering, planning-assumption, and calculation
snapshots. Existing `production_plans` has no organization, revision,
material, or calculation snapshot fields. The coverage `createDraft()` path's
fallback machine selection is not sufficient for revision-pinned admission.
IPM-035 feasibility remains separate from plan workflow: machine compatibility,
machine availability, material stock, and staff availability remain unresolved
unless independently authorized evidence is supplied.

Material-master organization ownership and inventory-read authority remain
unresolved. Gross theoretical material requirements may be reused, but no
inventory quantity, reservation, procurement, allocation, staffing assignment,
or production readiness may be claimed.

Evidence:
`docs/architecture/ipm/ipm-035a-production-plans-integration-readiness-2026-12-01.md`.

At the time of this review, no IPM-036 code, schema, route, Core, historical
migration, activation, or database operation was authorized or performed.

### 2026-11-30 — IPM-034 material reference and calculation boundary

**Decision status: ACCEPTED FOR BOUNDED IMPLEMENTATION; operational material
movement and runtime activation remain disabled.**

InjectionMolding may hold one nullable live `part_material_map.id` reference on a
revision, with an explicit combined/decomposed loss mode. The mapping is
admitted only through the canonical mold's organization-owned Product; material
master ownership remains unverified because `materials` and
`part_material_map` have no organization column. No material master, BOM,
inventory ledger, or procurement authority is duplicated.

Combined mode applies one all-inclusive revision allowance and excludes separate
runner, mapping scrap, and rejection additions. Decomposed mode adds distinct
mapping scrap, rejection, and runner/sprue components without compounding.
Regrind is only a source split of gross, never an added quantity. BOM remains
read-only reference context and never supplies material identity or calculation
quantities. Inventory remains unavailable.

Evidence:
`docs/architecture/ipm/ipm-034-material-bom-integration-2026-11-30.md`.

Closeout: final revalidation and independent second-pass review confirmed the
bounded decision. Migration `004` was exercised only in the governed disposable
qualification; no installed database, runtime activation, material movement, or
Core/Auth/ACL/schema-ownership decision was added. Material-master organization
ownership remains an unresolved owner decision for a later migration-owned slice.

### 2026-11-29 — IPM-033 minimum process configuration boundary

**Decision status: ACCEPTED FOR THIS BOUNDED SLICE; qualification complete.**

InjectionMolding remains the owner of the revision-linked process
configuration because its existing `ipm_mold_revisions` row already carries
the immutable engineering identity and the draft/released/superseded/archived
lifecycle. IPM-033 will add only production-engineering values needed for
deterministic theoretical calculations: effective productive cavities, setup
duration, mold changeover duration, expected process-loss allowance, individual
part weight, and runner/sprue weight. Existing revision `cycle_time_sec` and
`cavity_count` remain authoritative and are reused.

No second process-configuration table or approval lifecycle is introduced.
Machine-specific temperatures, pressures, speeds, cooling/holding settings,
material identity/drying/preparation, BOM consumption, operational yield,
availability, capacity allocation, scheduling, execution, quality records, and
safety limits remain outside this slice. Existing global Machines and
PartMachineMap data cannot be treated as organization-scoped revision
configuration or compatibility confirmation.

Released and historical revisions remain immutable because the existing
mutation service accepts edits only for `draft` rows and release validation
will validate the new fields. Missing values remain missing; no engineering
defaults or safe operating limits are invented. Calculations expose theory
only and never imply guaranteed good output, machine availability, production
authorization, or executable instructions.

Evidence:
`docs/architecture/ipm/ipm-033-process-configuration-foundation-2026-11-29.md`.

### 2026-11-29 — IPM-032 compatibility foundation boundary

**Decision status: ACCEPTED READ-ONLY FOUNDATION; shared machine-catalog
authorization and downstream planning remain deferred.**

Products remains the canonical mold owner. InjectionMolding owns revision
workflow and a pure compatibility assessment boundary. Machines remains the
owner of global machine/specification records, and PartMachineMap continues to
mean Product–Machine production eligibility only. Existing Product machine
assignments, production plans, and production entries do not establish
mold/revision engineering compatibility and must not be used as such.

No new compatibility table is authorized in this slice. The assessment accepts
explicit revision and machine snapshots, reports represented contradictions as
`confirmed_incompatible`, and fails closed to `unresolved` when values are
missing or engineering dimensions are not represented. The IPM-031 workspace
does not load the global machine catalog and therefore reports `unassessed`
with the requirements visible for engineering review.

No positive compatibility result is treated as safety certification,
production authorization, availability, capacity, scheduling, allocation, or
execution approval. Runtime mold/revision mutation remains disabled.

Evidence:
`docs/architecture/ipm/ipm-032-mold-machine-compatibility-foundation-2026-11-29.md`.

### 2026-11-29 — IPM-031 workspace composition boundary

**Decision status: ACCEPTED READ-ONLY WORKSPACE; MUTATION ACTIVATION DEFERRED.**

Use the existing `/apps/manufacturing/injection-molding/revisions` index route
as the InjectionMolding workspace entry point. It composes the existing
Products-owned organization context and canonical mold identity with the
InjectionMolding-owned revision read/mutation seams; it does not create a
second mold master, Product projection, shell, or lifecycle service.

The workspace may display canonical mold/Product identity, bounded search and
pagination, revision history, current release state, and persisted release
evidence. Draft creation/editing/release/archival controls remain hidden while
the committed Products mold activation gate is literal `false`; the existing
backend routes and services remain authoritative for separately qualified
disposable execution.

### 2026-11-29 — IPM-030A abandoned-draft archival schema correction

**Decision status: COMPLETE QUALIFICATION.**

The existing archived-row CHECK incorrectly required release evidence for every
archived revision. Because abandoned drafts have no release event, IPM-030A
adds the forward migration `002_allow_archived_draft_revisions.sql`, replacing
only that constraint. `released` and `superseded` continue to require
`released_at`; archived drafts retain NULL release evidence. No historical
migration, separate archive table, deletion path, or general migration policy
relaxation was authorized.

The owner separately authorized the narrowly scoped Core correction in
`AppSchemaSyncService` and `AppMigrationService`: only this exact trusted
application/migration identity, SHA-256 content, target table, named
constraint, and replacement predicate may bypass the additive-only SQL
classifier. All other migration SQL remains subject to the existing policy.

The existing InjectionMolding migration ledger applies the change on fresh
install and upgrade and skips it on replay. The lifecycle service now archives
draft and superseded rows through the same lock, transaction, audit, and
verification boundary.

Evidence:
`docs/architecture/ipm/ipm-030-mold-revision-release-archival-2026-11-29.md`.

### 2026-11-29 — IPM-030 revision lifecycle implementation boundary

**Decision status: COMPLETE; superseded by IPM-030A schema qualification.**

InjectionMolding owns release, supersession, and archival workflow while
Products remains canonical mold owner. Lifecycle transactions lock the mold
first, validate the membership organization against both ownership identities,
recheck `manufacturing.manage`, require audit before commit, and fail closed on
affected-row, read-after-write, rollback, or lifecycle-consistency failure.
Ordinary operators cannot independently release engineering revisions.

The existing migration-owned check constraint required `released_at` for
archived rows. IPM-030A corrected that through a forward migration without
fabricating release evidence or changing historical migration files.

Current released archival, released/superseded restoration, archived
restoration, hard deletion, and production integration remain denied.

Evidence:
`docs/architecture/ipm/ipm-030-mold-revision-release-archival-2026-11-29.md`.

### 2026-11-23 — IPM-008 central Product read boundary

**Decision status: Bounded foundation implemented; broader activation deferred.**

Use `ProductReadService` as the Products-owned organization-aware read seam.
Its public methods accept only `OrganizationMembershipContext`, never a raw
organization ID, and apply the owner predicate in every Product lookup.
`ProductScanAdmissionService` remains responsible for converting QR request
input into validated context and delegates the actual read to the central seam.

Only QR Product scanning adopts the seam. Existing Products detail/list/search,
selector, BOM, Data Exchange, Shell, and operational reads are not migrated
until their callers provide an explicit, membership-validated organization
context compatible with their existing assignment and aggregate semantics.
NULL-owned legacy rows are not assigned or exposed by tenant-scoped reads.

Evidence: Product read boundary **14/14**, QR boundary **36/36**, Product
ownership **26/26**, Item mapping **19/19**, Platform context **16/16**,
membership authority **30/30**, and isolated source-root **17/17**. Database
acceptance remains blocked by missing governed `OH_IPM` attestation.

### 2026-11-23 — IPM-009 Product detail read boundary blocker

**Decision status: BLOCKED — do not activate Part 360 through the read seam.**

The canonical `/apps/manufacturing/products/360` route and `/products/360`
compatibility alias reach the same `ProductsController::part360()` handler,
but neither establishes a validated organization selection. The handler also
builds a broad Part 360 projection: product-linked operational records,
materials, molds, machines, and responsibility users. Current related
migrations do not provide a uniform organization ownership contract for these
secondary datasets, and the global material/machine/user reads cannot be
treated as protected merely because the primary Product row is filtered.

Do not infer organization from Product ownership, creator, assignment, or
`item_ref`; do not add an unrestricted fallback. Keep Part 360 explicitly
unmigrated until an owner-approved context contract and per-secondary-dataset
authorization disposition exist.

Evidence: `docs/architecture/ipm/ipm-009-product-detail-read-blocker.md`;
detail blocker **20/20**; Product read **14/14**; QR **36/36**; ownership
**26/26**; Item mapping **19/19**; Platform context **16/16**; membership
authority **30/30**; isolated source-root **17/17**.

### 2026-11-23 — IPM-010 Part 360 organization context and secondary ownership

**Decision status: COMPLETE CONTRACT — Part 360 activation remains blocked.**

Reuse `ProductOrganizationScope` and the existing Platform
`AuthenticatedOrganizationContextResolver`. Part 360 must receive an explicit
selected organization only as resolver input, re-resolve it on every request,
and pass only the opaque membership context to `ProductReadService` and future
scoped projections. Missing, malformed, unauthorized, switched, NULL-owned,
cross-organization, and nonexistent cases fail closed with a generic outcome.
No second resolver, session framework, inferred Product ownership, creator,
assignment, `item_ref`, BOM, or Shared Item authorization is allowed.

The secondary matrix classifies product-linked orders/production/QC/dispatch
rows, polymorphic handoff rows, Product-owned but legacy-unowned molds/maps,
global materials/machines, and identity/assignment-backed responsibility data.
Product linkage alone is not an authoritative inherited organization contract.
Global catalogs and available-user data cannot enter a tenant-safe response
without an approved shared/independent authorization policy. The current
Part360 response must not be partially filtered or silently degraded.

Full Part 360 closure is not a prerequisite for InjectionMolding development.
Proceed with the already-defined Manufacturing-owned `InjectionMolding` module
contract/scaffold and additive `ipm_*` schema design, requiring mandatory
organization ownership on new IPM tables and preserving existing Products,
Machines, BOM, MaterialManagement, QC, and Dispatch masters. Defer Part 360
integration until its complete projection has a per-source authorization
disposition and governed database proof.

Evidence: `docs/architecture/ipm/ipm-010-part360-organization-context-and-secondary-ownership.md`;
IPM-010 probe **24/24**; prior Product/QR/ownership/mapping/context/membership
and isolated-source-root evidence remains passing.

### 2026-11-29 — IPM-023 authenticated controller acceptance

**Decision status: PASS for disposable acceptance only; do not activate
committed runtime enforcement yet.**

Accept the owner-authorized **20/20** authenticated controller-level proof as
evidence that the canonical and `/products` compatibility mold create/delete
closures converge on the expected active admission, CSRF, app-access,
organization membership, transaction, lock, affected-row, and exact-owner
behavior when executed in a staged disposable source root. The proof uses an
ephemeral test overlay only; `isRuntimeActivationEnabled()` remains literal
`return false` in committed source.

The evidence covers successful admin/lead creation, exact owned deletion,
unauthenticated and app-access denial, invalid CSRF, missing membership,
cross-organization and NULL-owned preservation, spoofed ownership rejection,
and mold/Product identity mismatch. It does not establish safe Part 360
visibility, disposition of existing NULL-owned molds, Migration 007 or
ordinary PluginManager lifecycle acceptance, or authorization for committed
activation.

Evidence:
`docs/architecture/ipm/ipm-023-controller-acceptance-2026-11-29.md`.

### 2026-11-29 — IPM-024 ordinary PluginManager lifecycle acceptance

**Decision status: PASS for disposable acceptance only; committed runtime
activation remains unauthorized.**

Accept the owner-authorized **38/38** lifecycle proof as evidence that the
existing PluginManager can install Base, Products, and InjectionMolding in
dependency order, apply Products Migration 016 and the InjectionMolding
revision migration through its own ledger, tolerate unchanged historical
Migration 007 duplicate-column/index steps, and replay existing installations
without duplicate ledger rows or ownership backfill. Missing dependencies and
incomplete revision schema fail closed before successful readiness reporting.

The proof used only the attested disposable environment and preserved the
installed MySQL service. No production lifecycle, migration bytes, runtime
activation, Part 360 visibility, NULL-owned disposition, or revision mutation
policy was inferred.

Evidence:
`docs/architecture/ipm/ipm-024-plugin-manager-lifecycle-2026-11-29.md`.

### 2026-11-29 — IPM-025 organization-scoped Part 360 mold projection

**Decision status: PASS for inactive internal projection; live integration is
not authorized.**

Accept the Products-owned `PartMoldScopedReadService` as the smallest coherent
read boundary for future Part 360 mold integration. It accepts only an opaque,
membership-validated `OrganizationMembershipContext`, validates the canonical
Product/mold relationship in SQL, requires both Product and mold ownership
predicates, and excludes NULL-owned molds without fallback filtering or
disclosure. The static contract proof passed **18/18** and disposable MySQL
acceptance passed **14/14**.

The existing admin and operator Part 360 paths remain unchanged because wiring
the projection now would implicitly decide legacy NULL-owned visibility and
the broader secondary-dataset authorization matrix. The recommended default
is to keep NULL-owned molds hidden until authoritative owner disposition is
approved. No attribution, backfill, transfer, deletion, or runtime activation
was performed.

Evidence:
`docs/architecture/ipm/ipm-025-part360-mold-visibility-2026-11-29.md`.

### 2026-11-23 — IPM-011 InjectionMolding foundation and mold revision schema

**Decision status: COMPLETE FOUNDATION — schema preparation only; runtime
revision management remains blocked.**

Create the Manufacturing-owned `InjectionMolding` module through the existing
`plugin.json`, `migrations`, `install.php`, `update.php`, `uninstall.php`, and
`PluginManager` lifecycle. The module has no active routes, mutation service,
UI, Part 360 integration, BOM integration, recipe, production, genealogy,
scheduling, costing, or maintenance workflow.

The canonical mold master remains Products-owned `part_molds.id INT`. It has
no authoritative `organization_id` or membership binding. Therefore
`ipm_mold_revisions.organization_id INT NOT NULL` is a future authorization
anchor, not proof that the referenced mold is organization-authorized. No
ownership is inferred from Product, creator, assignment, `item_ref`, BOM, or
Shared Item identity.

The additive revision table uses a new `BIGINT UNSIGNED` key, required
`mold_id` and `organization_id` foreign keys, `(mold_id, revision_no)`
uniqueness, explicit draft/released/superseded/archived states, release
evidence checks, effective-window validation, audit-user references, and
`ON DELETE RESTRICT` for all identity references. Released immutability,
overlap prevention, replacement relationships, and mutation authorization
remain future service-level contracts.

Evidence:
`docs/architecture/ipm/ipm-011-injection-molding-module-foundation-and-mold-revisions.md`;
module foundation probe **43/43**. `OH_IPM` database acceptance remains
pending and no database or infrastructure operation occurred.

### 2026-11-29 — IPM-020 Consolidated database qualification readiness

**Decision status: ACCEPTED for covered database contracts; runtime activation
and unresolved lifecycle policy remain blocked.**

Use the existing `OH_IPM` path in
`scripts/testing/run_business_integrity_regression.sh`; do not create a
parallel database runner. The new `ipm-consolidated` dispatch invokes one
InjectionMolding-owned qualification probe after the existing configuration
identity and live process/socket/datadir authorizers pass.

The qualification sequence stages the effective pre-016 Products schema
through migrations 001–006 and 008–015 against a legacy mold shape. Historical
Migration 007 remains unchanged: the AppMigrationService additive authority
rejects its standalone `CREATE INDEX`, while the ordinary PluginManager
lifecycle and Products install hook remain a separate qualification item. The
sequence creates namespaced legacy rows, then installs and replays
Migration 016 through the real migration ledger. It then applies the revision
migration and verifies the source-complete mold admission,
transaction/lock, and organization-scoped revision-read contracts in one
fresh disposable database. Fixture operations, including the final revision
table failure injection, are confined to that runner-owned database and are
followed by existing full teardown.

No production activation setting is changed. `ProductMoldMutationAdmission`
remains disabled, InjectionMolding routes remain inactive, and revision
mutation/lifecycle policy remains unresolved. The qualification probe exits
before bootstrap with status `2` when exact `OH_IPM_*` evidence is absent or
contradictory.

Evidence:
`docs/architecture/ipm/ipm-020-consolidated-database-qualification-readiness.md`;
IPM-020 contract probe **18/18**; authorized runner consolidated probe
**38/38**; runner suites **4/4**; disposable authorizer **9/9**;
configuration guard **24/24**; isolated-source-root **17/17**; cleanup and
installed-service preservation **PASS**. The Products affected-row correction
uses `SELECT ROW_COUNT()` after prepared mutations and IPM-017 remains
**17/17**. No production database was accessed. Runtime mold admission remains
literal `false`, revision routes/mutations remain inactive, and lifecycle
transition/release/supersession/archival/deletion/transfer policy remains
separate and unresolved.

### 2026-11-29 — IPM-022 Mold ownership enforcement activation review

**Decision status: NOT READY — keep runtime enforcement disabled.**

IPM-021 proves the Products admission component, equivalent parameterized SQL,
transaction/rollback, canonical-row locking, affected-row semantics,
concurrency, migration schema, and revision read contracts. It does not prove
authenticated execution of the future active `ProductsController` branches
because `ProductMoldMutationAdmission::isRuntimeActivationEnabled()` remains
literal `false` and the disposable probe intentionally avoids HTTP/controller
boot.

Migration 007 was reviewed and intentionally left unchanged because historical
migration bytes are part of installed-system evidence. Existing module
installation uses the PluginManager migration ledger and the Products install
hook's idempotent index path, but that ordinary lifecycle was not exercised by
IPM-021. The accepted owner-authorized run passed **38/38** for the
AppMigrationService qualification scope, not for full Migration 007
ordinary-lifecycle acceptance.

Activation remains blocked by the unscoped Part 360 mold projection, unresolved
NULL-owned legacy mold disposition, missing authenticated runtime acceptance
of both route aliases, and absent authorized installed-schema/legacy-data
evidence. No ownership backfill, transfer, existing-database inspection,
runtime toggle, or revision mutation implementation is authorized.

Evidence:
`docs/architecture/ipm/ipm-022-mold-ownership-enforcement-activation-review.md`;
IPM-020 contract probe **19/19**; IPM-017 **17/17**; corrected disposable
qualification **38/38**; architecture/deployment readiness PASS.

### 2026-10-30 — OH-AUTO4-MFG-002 dispatch lifecycle contract resolution

**Decision status: BLOCKED — owner approval is required before implementation.**

Current Manufacturing source has two administrative dispatch lifecycle
families. The `DispatchOpsService` family lacks operator record scope,
complete transitions, transaction/rollback, and audit semantics. The
DispatchEntries workflow family has assignment/permission/scope checks and
history/audit mechanisms, but its state machine does not match the Fulfillment
`draft/ready/prepared/completed` contract and its transaction boundary is not
an operator guarantee. Existing operator admission proves identity and app/
view access, not dispatch-record mutation authority.

No first operation is independently safe without an approved dispatch-specific
profile/action mapping, exact record-scope predicate, canonical transition
mapping, atomic persistence/audit contract, and duplicate/concurrency policy.
No code or regression probe was added. Evidence:
`docs/architecture/archive/oh-auto4/oh-auto4-mfg-002-dispatch-lifecycle-contract-resolution.md`.

### 2026-10-30 — OH-AUTO4-MFG-001 dispatch lifecycle dependency reconciliation

**Decision status: BLOCKED — implementation requires an explicit Manufacturing
operator authority contract.**

The current repository still supports administrative dispatch lifecycle paths,
but no approved operator record scope maps an authenticated `/u/*` operator to
an exact dispatch entry. The existing `DispatchOpsService` methods also lack
the complete legal transition, transaction/rollback, audit, and idempotency
contract required for safe operator exposure. The stronger module workflow
path is administrative and cannot be treated as operator authorization.

`docs/architecture/archive/oh-auto4/oh-auto4-mfg-001-dispatch-lifecycle-dependency-reconciliation.md`
records the evidence and required owner decisions. No lifecycle operation,
route, schema, authorization, or regression probe was added.

### 2026-10-25 — OH-AUTO3-MFG-UX-001 Assembly/QC range control

**Status:** Implemented and verified offline under the existing operator
preference contract

**Decision**

Assembly and QC operator views may expose a direct, read-only GET selector for
the already-supported `today`, `7d`, and `30d` ranges. Shell composition
validates the query value and maps it to the existing adapter day argument;
invalid or missing values retain the saved `date_range` preference. The view
controls remain confined to the same `/u/{username}/assembly` and
`/u/{username}/qc` routes.

No new preference value, permission, scope rule, lifecycle transition, route,
schema, or mutation contract is introduced.

**Evidence**

`apps/Manufacturing/Tests/probe_operator_assembly_qc_scope.php` passes
**16/16**. PHP lint and diff hygiene pass. No database, HTTP, deployment,
activation, or Core operation occurred.

### 2026-10-25 — OH-AUTO3-MFG-OWN-001 active Assembly/QC operator boundary

**Status:** Implemented and verified offline under existing Processing authority

**Decision**

The active `/u/assembly` and `/u/qc` surfaces must use the existing
Manufacturing operator authority before returning records. The bounded
correction reuses `ProcessingOperationService`'s established assignment,
Manufacturing app/module, lane, denied-scope, and `part_ids` decision; it adds
no permission, scope field, transition, or schema contract.

The Shell composer now passes the authenticated operator to both owner
adapters. Assembly applies the returned part predicate before its existing
query limit and fails closed when Assembly authority is absent. QC passes the
operator through to the existing `QcLeaderDashboardService`, whose established
part/task filtering then applies; missing or denied QC authority fails closed
before provider reads.

Unscoped adapter calls retained for non-operator compatibility consumers are
outside this bounded `/u/*` correction and were not expanded into new runtime
surfaces.

**Evidence**

`apps/Manufacturing/Tests/probe_operator_assembly_qc_scope.php` passes **8/8**;
existing Processing scope coverage passes **35/35**. PHP lint and diff hygiene
pass. No database, schema, Core, route, deployment, activation, or production
operation occurred.

### 2026-10-25 — OH-AUTO3-MFG-SCOPE-002 Production operator authorization remediation

**Status:** Implemented and verified offline under accepted SCOPE-001

**Decision**

The accepted remediation uses the existing `production` module authority,
assignment profiles, and machine/part scope. Manufacturing now owns the
Production operator projection and record-level mutation decision. Shell only
retains CSRF, same-user redirect, and presentation composition responsibilities.

Status mutations and plan creation delegate through
`ProductionPlanService`/EntityStore, preserving canonical workflow, approval
status handling, and hooks. Direct Shell Production reads and writes were
removed from the active operator path.

Historical `Pending`, spaced `In Progress`, and underscored `in_progress` values
are not silently treated as canonical mutation states. Only exact canonical
`Planned -> InProgress -> Completed` actions are emitted and accepted.

**Evidence**

`apps/Manufacturing/Tests/probe_operator_production_authorization.php` passes
**14/14**. Existing Processing **35/35**, machine **24/24**, Parts **14/14**
and **18/18**, work/process **23/23**, PHP lint, architecture, deletion-family,
and deployment-readiness checks are part of delivery validation.

**Boundaries**

No new role, permission, scope field, schema, migration, Core change, database
operation, route, deployment, activation, or production acceptance was added.

### 2026-10-25 — OH-AUTO3-MFG-SCOPE-001 Production operator authorization contract

**Status:** Contract design complete — implementation requires owner decision

**Decision**

The active Production operator surface has a verified ownership and
authorization defect. Shell directly reads `daily_orders` and
`production_plans` without pre-limit operator scope and directly updates a
Production plan by opaque ID. Manufacturing must own the authorized
projection, record-level mutation decision, canonical transition validation,
and delegation through the existing ProductionPlan workflow/entity path.

`ProductionOperationService::build()` provides reusable scoped row-query
logic, but its administrative `scopeForUser()` method is not sufficient for
operator admission or mutation authority. `ProductionPlanPolicies` also does
not provide record scope. The existing Shell mutation bypasses approval-status
synchronization and owner hooks.

No new role, permission, scope field, schema, audit table, or framework is
authorized. The exact Production module authority token, empty-scope meaning,
canonical status aliases, and required EntityStore audit context require
Manufacturing owner confirmation before implementation.

**Evidence**

See `docs/architecture/archive/oh-auto3/oh-auto3-mfg-scope-001-production-operator-authorization-contract.md`.
Existing Processing, Machines, Parts, and work/process baselines remain
independently verified; they were not reimplemented.

**Disposition**

**OWNER DECISION REQUIRED.** No Production runtime implementation or cosmetic
redirect correction should proceed until the authority points are resolved.

### 2026-10-24 — OH-AUTO3-MFG-002 machine workboard filter boundary

**Status:** Implemented and verified under bounded authorization

**Decision**

Shell transports only the two existing machine-workboard query keys. The
Manufacturing machine service owns their validation and semantics. Positive
decimal machine IDs and existing `machines.section` values are accepted;
invalid nonblank values return an empty filtered projection rather than being
coerced into an unrestricted workboard. Existing user scope is resolved before
the filter query, and the existing KPI, ordering, and limit behavior remains
unchanged for valid filters.

**Evidence**

Database-free machine filter probe: **24/24**; existing machine projection
probe: **27/27**; PHP lint, architecture, deletion-family, deployment-readiness,
operator-confinement, and business-app/module checks passed. No database or
HTTP execution was performed.

**Boundaries**

No new route, permission, scope authority, mutation, schema, migration, Core,
admin, display, or unrelated Manufacturing workflow change was made.

## Decision Log

### 2026-10-20 — OH-AUTO2-MFG-004 Processing status redirect context preservation

**Status:** Implemented and verified under bounded authorization

**Decision**

The confirmed MFG-003 usability defect is corrected in the existing Processing
operator view. Assembly and QC status forms now submit a server-rendered return
URL that preserves valid `processing_date` and `product_id` context while
remaining on `/u/{username}/processing`.

Invalid dates, missing filters, and products absent from the server-rendered
product list do not enter the query string. Existing redirect normalization,
CSRF validation, Manufacturing status authorization, record IDs, status values,
and creation redirects remain unchanged.

**Evidence**

Rendered-form redirect probe: **21/21**; Processing scope: **35/35**;
work/process summary: **23/23**. No database or HTTP execution was performed.

**Boundaries**

No new route, permission, lifecycle behavior, schema, migration, Core,
Fulfillment, Material, SBAIO, or unrelated-owner change was made.

### 2026-10-20 — OH-AUTO2-MFG-003 Processing operator workflow completeness

**Status:** Assessment complete — bounded usability correction recommended; implementation not authorized

**Decision**

The Processing operator workflow is functionally complete across assignment
projection, separate Assembly/QC authority, action presentation, CSRF, record
scope, legal status checks, feedback, and same-user confinement. Existing
offline evidence passes Processing **35/35** and work/process summary **23/23**.

One concrete usability defect remains: Assembly/QC status forms redirect to the
bare Processing path and drop the active `processing_date` and `product_id`
context. The status mutation and flash still occur, but the updated row can
disappear from the selected result window after redirect.

**Consequence**

Recommend a future small **IMPLEMENT** task to preserve the existing selected
context in status-action redirects. It must reuse the current authority,
status, CSRF, and redirect-confinement contracts and must not reopen completed
scope hardening or expand into execution-progress, Fulfillment, Material, or
live database work. MFG-003 itself made no production change.

**Evidence**

See `docs/architecture/archive/oh-auto2/oh-auto2-mfg-003-processing-operator-workflow-completeness-assessment-2026-10-20.md`.

### 2026-10-20 — OH-AUTO2-MFG-002 Fulfillment dispatch operator contract

**Status:** Blocked — contract resolution required; no implementation authorized

**Decision**

The existing `DispatchOpsService::markReady()`, `prepare()`, and `complete()`
methods are administrative lifecycle operations, not an operator-ready
contract. Their routes enforce admin route access and CSRF, but the service
loads and updates dispatch rows by opaque ID without operator record scope.
The methods call runtime `ensureSchema()`, do not establish transaction or
rollback boundaries, and do not invoke the existing audit authority. The
transition checks also do not form a complete `draft -> ready -> prepared ->
completed` state machine.

All three actions are therefore **BLOCKED** for operator exposure. The
administrative implementation must be reused rather than duplicated only
after explicit existing-policy mapping, exact record-scope authority, legal
status transitions, migration/transaction resolution, audit semantics, and
idempotency behavior are established.

**Evidence**

See `docs/architecture/archive/oh-auto2/oh-auto2-mfg-002-fulfillment-dispatch-operator-contract-2026-10-20.md`.

### 2026-10-20 — OH-AUTO2-MFG-001 Manufacturing operator workflow assessment

**Status:** Assessment complete — implementation not authorized

**Decision**

The Manufacturing operator surfaces are substantially implemented: scoped Parts,
Processing plan/status actions, Production plan actions, Fulfillment creation,
read-only machine/assembly/QC monitoring, and handoff notes/acknowledgment are
all evidenced in source. Completed scope and read-safety work must not be
reissued as product tasks, and the disabled runtime is not evidence of a source
defect.

The strongest independently shapeable product gap is the dispatch lifecycle:
operator Fulfillment creates dispatch entries but does not expose the existing
`DispatchOpsService::markReady()`, `prepare()`, or `complete()` operations.
Machine/assembly execution progress is a higher-dependency second candidate;
operator handoff ownership is lower-confidence because role ownership is not
established.

**Consequence**

Dispatch lifecycle continuation may be considered as a future
`OH-AUTO2-MFG-*` implementation assignment only after explicit approval of
operator roles, status transitions, record scope, transaction/audit behavior,
and isolated proof. No Material aggregate restoration, Core change, schema,
activation, or live database operation is authorized by this assessment.

**Evidence**

See `docs/architecture/archive/oh-auto2/oh-auto2-mfg-001-manufacturing-operator-workflow-gap-assessment-2026-10-20.md`.

### 2026-10-16 — OH-AUTO2-112 Material record-scope contract investigation

**Status:** Blocked — OPTION C

Existing authoritative scope evidence supports bounded machine/product query
patterns, but no complete Material source-to-scope relationship exists for
the aggregate's independent material, ledger, reservation, order, capacity,
demand, and plan inputs. `MaterialAccessService::canAccessAny()` remains
module authority only. No whole-domain authority was found, and the Material
aggregate must remain suppressed until an owner-approved source-level contract
is established.

### 2026-10-16 — OH-AUTO2-111 disable unsafe Material aggregate

**Status:** Accepted — immediate fail-closed containment

The `manufacturing.me.material_summary` hook and trusted capability descriptor
are removed from executable Manufacturing `/me` metadata. The provider source
and `summaryReadOnly()` remain preserved for traceability and future review,
but the governed registry cannot discover, admit, load, or invoke the
whole-domain aggregate. Six navigation capabilities remain unchanged. Record-
scoped aggregation is deferred to a separately authorized owner contract.

### 2026-10-16 — OH-AUTO2-111 disable unsafe Material aggregate

**Status:** Accepted — immediate fail-closed containment

The `manufacturing.me.material_summary` hook and trusted capability descriptor
are removed from executable Manufacturing `/me` metadata. The provider source
and `summaryReadOnly()` remain preserved for future separately authorized work,
but the governed registry cannot discover/admit/load/invoke the aggregate.
Six navigation capabilities remain unchanged. No record-scope redesign is
introduced in this containment milestone.

### 2026-10-16 — OH-AUTO2-109 bounded Material summary extraction

**Status:** Accepted — one aggregate contribution admitted

The Material Management aggregate is admitted through a separate provider only
because its existing read-only service path has isolated zero-write/schema/
demand evidence and its existing module ACL is required. The provider does not
invoke the composite Manufacturing callback or dynamic widget registries. It
emits aggregate counts and an existing route only; record rows and identities
remain outside the contribution. Other operational regions remain suppressed.

### 2026-10-16 — OH-AUTO2-108 operational `/me` provider boundary

**Status:** Accepted — operational providers remain suppressed

Manufacturing's existing app/module authority is necessary but does not prove
record-level visibility for broad order, approval, or module-widget aggregates.
The Material Management read-only summary is independently safe from schema
preparation, but the composite host summary cannot be admitted as a whole.
Monitoring remains blocked until every contributing module supplies equivalent
scope and read-safety evidence. No new Manufacturing scope field or generic
read-only flag is added.

### 2026-10-16 — OH-AUTO2-105 Manufacturing host provider admission

**Status:** Accepted — reuse existing Platform policy before collection

Manufacturing `/me` summaries and module widget registries must prove the
existing Platform app/module access policy before loading provider files or
running operational queries. Approval-inbox aggregation additionally requires
the existing Ops module authority. Missing policy, user, app, or module
evidence fails closed. This is not a new authorization model and does not
change canonical module routes.

Material Management continues through the OH-AUTO2-104 non-mutating summary
path. Record-level scope reconstruction beyond the existing unrestricted
Platform view contract remains deferred.

### 2026-10-16 — OH-AUTO2-104 Material Management host summary boundary

**Status:** Accepted — explicit non-mutating host summary path

The `/me` Material Management summary uses `summaryReadOnly()`, which checks
required source tables before reading and disables both Material schema
preparation and Demand schema/recalculation while the summary is assembled.
Missing or incompatible storage returns an unavailable empty result to the
host contribution; the widget registry suppresses its contribution instead of
rendering fabricated zero activity.

The existing `summary()` and ordinary Material Management consumers retain
their schema-backed behavior. This decision does not authorize broader
provider scope reconstruction or change host authorization; unrestricted
provider record-scope risks remain deferred.

### 2026-10-16 — OH-AUTO1-098 containment visibility and personal signals

**Status:** Accepted — explicit Shell visibility; no signal restoration

The existing `scope_containment` payload is now carried through the Shell
admin `/me` composition boundary. A non-unrestricted contained state renders a
localized unavailable notice; it is never rendered as an empty or verified-zero
queue. Explicit unrestricted behavior remains unchanged.

Personal notifications and role links remain suppressed. The current
notification readers call schema initialization and an escalation sweep, and
notification rows contain role/user targeting plus operational entity
references and action URLs. The role-inbox path similarly initializes schema
and fetches broad handoff/entity details. No independently authorized,
non-mutating, scope-safe signal source was established, so this milestone does
not restore either signal family or introduce alternate queries.

The existing Base context `ensureSchema()` dependency remains unresolved and
outside this milestone.

**Evidence:** containment visibility **14/14**; restricted containment
**21/21**; worker/task **41/41**; role-home **26/26**; machine projection
**27/27**; architecture **49/49**; deletion **28/28**; deployment readiness
PASS.

### 2026-10-16 — OH-AUTO1-097 restricted-scope My Work containment

**Status:** Accepted — fail-closed containment without Core changes

The broad My Work projection must not expose records or derived counts to a
user with non-empty machine, part, task-type, department, branch, or ownership
scope because the selected shared sources do not apply those predicates before
their limits. Manufacturing now contains those scopes before handoff,
approval, or operational queue collection and returns the existing payload
shape with explicit unavailable containment state.

Malformed scope and the established denied sentinel also fail closed. An
explicitly empty, structurally valid scope retains its existing owner-defined
unrestricted meaning. This is containment, not a replacement authorization
system and not post-limit filtering.

The fix remains in `apps/Manufacturing`; Core `MyWorkEntityQuery`, the shared
adapter, Base context resolution, routes, schema, and scope fields are
unchanged. The existing transitive Base `ensureSchema()` dependency remains
outside this milestone.

**Evidence:** restricted-scope probe **21/21**; work/process summary **23/23**;
Processing **35/35**; Parts **14/14**; machine projection **27/27**.

### 2026-10-15 — OH-AUTO1-096 scope-safe work/process summary

**Status:** Accepted — bounded Assembly/QC dashboard contribution

**Decision**

The operator dashboard may show a compact Manufacturing work/process summary
only from the existing `ProcessingAdapter` projection. Assembly and QC lanes
are included only from that projection's exact authority flags and already
scope-filtered rows. The summary does not consume the broad My Work queue,
query broader records, or treat area labels as authorization.

Same-user Processing links are checked through the existing operator GET route
authority; a missing or denied resolver omits the link. An authorized empty
lane remains visible as empty, while denied or unavailable evidence produces no
lane or count. Area labels remain presentation-only.

Process-stage descriptions, machine/production summaries, new area fields,
permissions, routes, migrations, Core changes, and database/browser operations
remain outside this milestone because their required authority or product
attribute contracts were not established.

**Evidence**

The isolated summary/render proof passes **23/23**. Existing Processing,
worker-task, and role-home proofs pass **35/35**, **41/41**, and **26/26**.

### 2026-10-15 — OH-AUTO1-095 work/process-area authority inventory

**Status:** Accepted as inventory and implementation boundary

**Decision**

Manufacturing does not currently have an independent authoritative
`work_area` or `process_area` scope dimension. Existing authorization is based
on resolved assignment evidence, active app/module authority, machine/part/task
operational scope, existing permissions/duties, and owner-specific record and
transition checks.

`MyWorkContributionService::primaryWorkArea()`, `crossWorkAreas()`, and
`workAreaForItem()` remain presentation classifications. They must not grant
record visibility, action access, or mutation authority. Product stage paths
and handoff stages remain workflow classification, not user scope.

The broad shared My Work queue is not accepted as a scope-safe source for a
future area/process projection because its current runtime-backed and legacy
queries do not consistently apply resolved machine/part predicates before
limits. The Core query path remains unchanged and outside this milestone.

**Consequence**

The next bounded milestone may expose computed area/process presentation only
from already-authorized Manufacturing projections and existing route authority.
It must not add new area fields, permission catalogs, migrations, Core changes,
or infer authority from labels. The proposed boundary is recorded as
OH-AUTO1-096 in
`docs/architecture/archive/oh-auto1/oh-auto1-095-work-process-area-authority-inventory.md`.

**Evidence**

The inventory cites the Base assignment/scope resolver, operational-scope
migration, Manufacturing Processing/Production/Machines boundaries, operator
contribution service, stage transition contract, and shared My Work query paths.

### 2026-10-15 — OH-AUTO1-094 Processing authority closure

**Status:** Accepted

**Decision**

Processing remains a mixed operator surface, but Assembly and QC are separate
existing module authorities. Manufacturing now grants the Assembly lane only
from the exact `assembly` module token and the QC lane only from the exact
`qc` token; `processing` and `processing_operation` are not aliases for either
lane. Unauthorized lanes are not queried or projected, and both lane authority
flags are handed to Shell for action rendering.

The existing interaction profile remains mutation authority at POST time.
`read_only` and `display` profiles fail inside the Processing authority gate
before Processing record lookup or writes for both create and status
operations. The existing Assembly schema preparation remains after this
authority gate and is not moved or broadened. However, the caller-owned Base
`UserDashboardAssignmentService::resolveUserContext()` invokes its existing
`ensureSchema()` before returning context, so this milestone does not claim
that all transitive schema initialization occurs after authorization. That
cross-owner dependency remains unresolved and unchanged. No new permission
framework or scope dimension was introduced.

**Evidence**

The isolated Processing proof passes **35/35**, including authoritative
`readonly_observer`, `materials_readonly`, `read_only` duty, display, mixed,
missing, and malformed evidence; Assembly-only/QC-only workers; neither-
module, mixed-record, both read-only status denials, exact lane authority, all
four POST authority calls, and GET/POST mutation-eligibility consistency. The
proof does not inject `interaction_profile`; Processing derives mutation
eligibility from the existing resolved assignment evidence and fails closed
when positive authority evidence is absent or malformed.

### 2026-10-15 — OH-AUTO1-093 scope-aware Processing workspace and mutation gates

**Status:** Accepted

**Decision**

Manufacturing owns the operator Processing projection and authority. The
operator adapter delegates to `ProcessingOperationService::operatorFocus()`;
it requires authenticated Manufacturing assignment, existing Platform module
access, and strict positive `part_ids` scope before querying products, assembly
demands, or QC plans. Scope predicates are applied before ordering and limits.

The four existing operator POST handlers call
`authorizeOperatorMutation()` before any schema initializer or write. Creation
checks the requested product; status changes resolve the target plan's product
and current status, then preserve only the existing assembly and QC
transitions. `read_only`/`display` profiles, denied/malformed/mixed scopes,
out-of-scope products, and unauthorized modules fail closed. No new scope
dimension or permission framework was introduced.

### 2026-10-15 — OH-AUTO1-092 non-mutating Part360 operator read

**Status:** Accepted

**Decision**

`Part360Service::build()` remains the existing admin entry point and retains
schema initialization. A shared private calculation path now supports the
owner-controlled `buildReadOnly()` entry point, which skips both schema
initializers and reuses the existing Part360 projection logic. The operator
detail contribution calls only this read-only entry point.

The isolated fake DB proves the authorized projection executes no mutation
method and emits only SELECT/SHOW reads. Missing `part_molds` schema fails as
an unavailable read and does not invoke repair. The transitive
`PartExecutionRouteResolver` is pure; no Part360 downstream service contains
write SQL outside the skipped initializers.

### 2026-10-15 — OH-AUTO1-091 detail authority and read-only boundary

**Status:** Accepted with blocker

**Decision**

Manufacturing continues to declare Part-detail business actions, while Shell
filters those actions before rendering through same-user `/u/{username}/*`
normalization and the existing Platform GET route authority. Inaccessible,
cross-user, malformed, or read-only-profile actions are omitted; part access
does not imply mutation permission.

The isolated fake-row provider shares strict selector reconciliation with the
runtime boundary. Conflicting direct IDs, mixed direct/text selectors, array or
malformed selectors, unauthorized search/part-number matches, and denied scope
all fail closed.

The authorized Part360 path remains explicitly non-certified as read-only:
`Part360Service::build()` calls both schema initializers before its reads, and
those initializers can execute CREATE TABLE and ALTER TABLE operations. This
milestone does not modify that broad service or introduce a second data engine.

### 2026-10-15 — OH-AUTO1-090 operator Parts scope boundary

**Status:** Accepted

**Decision**

Manufacturing owns the operator Parts selection boundary through
`OperatorPartsWorkspaceService`. It requires authenticated identity, active
Manufacturing assignment, enabled app state, Products module access, and a
present scope object. Part restrictions are applied in the SQL predicate before
the list `LIMIT`; direct IDs, part numbers, and search selection use the same
authorized predicate.

`OperatorPartDetailContributionService` resolves an authorized product before
calling `Part360Service::build()`. Unauthorized or unavailable products return
the existing empty detail state, so Part360's schema initialization is never
reached for them. The operator read path itself adds no schema initialization.

Explicit empty `part_ids` remains the established authorized-unrestricted case;
missing, malformed, zero, negative, or denied scope fails closed. Shell only
passes authenticated context and renders the owner-provided projection.

### 2026-10-15 — OH-AUTO1-089 fail-closed scope normalization

**Status:** Accepted

**Decision**

`MachinesAdapter` accepts only explicit empty arrays or canonical positive
machine/part IDs in the owner scope response. Integer casts are not used to
interpret scope tokens: alphabetic, suffixed, zero, negative, mixed, and
contradictory values fail closed. The existing owner `[-1]` sentinel is
recognized as denied scope; denied scope publishes no operator rows, machine
choices, sections, or derived work KPIs.

Quantity provenance uses the same strict normalization. A provenance record
with malformed or denied restrictions cannot authorize quantity totals, even
when the main scope is valid. Explicit empty restrictions remain the existing
authorized-unrestricted case only when the owner provides them as valid arrays.

### 2026-10-15 — OH-AUTO1-088 machine projection consistency

**Status:** Accepted

**Decision**

`MachinesAdapter::projectScopedData()` consumes the actual owner response
shape: `scope.scope_machine_ids` and `scope.scope_part_ids`. Missing or
malformed scope is rejected rather than interpreted as unrestricted. The
normalized scope is used consistently for job rows, assigned machines,
filters, top-level sections, and count KPIs. Part-only restrictions narrow
machine choices to machines represented by authorized scoped records.

Quantity totals are published only when the owner response includes matching
`MachineLeaderDashboardService::fetchPlanRows` complete-window provenance.
Otherwise the adapter suppresses them as unavailable; it never sums truncated
queue slices as totals.

### 2026-10-15 — OH-AUTO1-087 machine scope handoff

**Status:** Accepted

**Decision**

The Shell operator composer passes the authenticated user to the existing
Manufacturing `MachinesAdapter`; it no longer invokes the machine dashboard
service with `null`. The adapter requires resolved Platform context, active
Manufacturing assignment, machine-module access, and a present scope object.
Missing identity or scope evidence fails closed. An existing resolved empty
machine/part scope retains its established authorized-unrestricted meaning.

`MachineLeaderDashboardService` remains the owner of scope-aware SQL and task
type behavior. Its machine filters and sections are narrowed to the effective
machine scope, and the adapter applies a pure post-projection guard so rows,
assigned-machine lists, filters, sections, and count KPIs cannot diverge.
Display composition calls the adapter with explicit `display` mode and no
operator identity; no operator permission is reused for display authorization.

**Consequences**

- Machine and part restrictions apply to current work, queues, delayed/QC
  records, filters, sections, and count KPIs.
- No new scope policy, route, schema, or business logic exists in Shell.
- The existing display surface remains read-only and preserves its prior
  display-owned data path.

### 2026-09-15 — Workflow Services Composer Autoload Mapping (Scoped, Candidate A)
**Status:** Accepted (scoped loader/contract authorization; not yet committed)

**Context**
Manufacturing Workflow module declares `Plugins\Workflow\Services\*` classes under `apps/Manufacturing/modules/Workflow/Services/`, and six known consumers reference those FQCNs directly (DispatchEntries, ProductionPlans, QCEntries controllers, `apps/Manufacturing/Services/MyWorkContributionService.php`, `plugins/Base/Services/GovernanceInboxService.php`). Only one `Plugins\Workflow\Services\` class (`WorkflowGovernance`) had an `App\Core\WorkflowGovernance` compatibility bridge (documented as "Compatibility bridge only", zero runtime consumers), which also created a hidden load-order dependence for every other `Plugins\Workflow\Services\*` class.

**Decision**
Add exactly one PSR-4 mapping to `composer.json`:
`"Plugins\\Workflow\\Services\\": "apps/Manufacturing/modules/Workflow/Services/"`.
Workflow consumers already use `Plugins\Workflow\Services\*`; this compatibility bridge is not the primary runtime API. The mapping removes the hidden bridge/load-order dependence for Workflow Services only and does NOT authorize general migration of all `Plugins\` families; broader `Plugins\` loader policy remains a separate architecture decision.

**Consequences**
Removes hidden load-order dependence and enables cold Composer resolution of Workflow Services FQCNs. The `App\Core\WorkflowGovernance` bridge remains in place as legacy compatibility. No namespace promotion (`Plugins\{Module}` remains compatibility vocabulary per `docs/architecture/current-ownership-inventory.md` §5.1).

**Evidence**
Gate rule: `docs/architecture/current-ownership-inventory.md:82` (compatibility vocabulary must not be removed/normalized without loader/contract authorization and architecture approval — satisfied by scoped authorization; mapping is additive, nothing removed or normalized). Prior precedent: `Platform\` PSR-4 mapping added without separate ADR. `composer validate` PASS; acceptance tests AT-1..AT-6 recorded in task report.

### YYYY-MM-DD — Decision title
**Status:** Proposed / Accepted / Superseded

**Context**
Why the decision was needed.

**Decision**
What was decided.

**Consequences**
What this enables, constrains, or requires next.

**Evidence**
Relevant validation, source references, or implementation links.

### 2026-11-23 — IPM-004 Product mapping cardinality and tenant boundary
**Status:** Accepted for bounded schema; runtime mutation deferred

**Context**
Products has a nullable `item_ref` compatibility field. The Products service
rejects duplicate references, while the BOM module resolves opaque integer
refs through Products. The Shared Items extension contract says one Shared
Item may be presented in different Manufacturing contexts. Products has no
authoritative organization ownership contract.

**Decision**
Use a Products-owned many-to-one mapping: `product_id` is unique, while
`item_id` is not. Enforce both exact-type foreign keys with `RESTRICT` deletes.
Do not add tenant fields, infer organization ownership, create Shared Items,
backfill legacy rows, or add a runtime mapping mutation path.

**Consequences**
The schema supports multiple Manufacturing representations of one canonical
Shared Item without changing Product or BOM behavior. A future one-to-one
constraint requires stronger evidence and an explicit owner decision. Runtime
writes and tenant-scoped reads remain unavailable until Product organization
ownership is established through the Platform authenticated organization
context contract.

**Evidence**
`PartItemRefService::validateItemRef()`, the Shared Items extension contract,
`BomService` resolution joins,
`apps/Manufacturing/modules/Products/migrations/014_product_item_map.sql`,
and `docs/architecture/ipm/ipm-004-product-item-mapping-completion.md`.

Verification evidence: Product mapping contract probe **19/19** and the
governed disposable mapping run passed. The runner uses `--no-defaults`,
loopback-only binding, temporary attested resources, and `--mysqlx=0` only for
the isolated MySQL 9.6 process; installed and production configuration remain
untouched.

### 2026-11-23 — IPM-005 Product organization ownership dependency

**Status: Bounded audit complete; implementation blocked pending owner decision.**

Products has no organization column, no organization-aware create/import
contract, and no Product-owned adapter over the Platform authenticated
organization context. Existing Manufacturing app access, Product assignment,
role checks, and `products.360.view` authorization do not establish tenant
ownership.

The repository-wide audit found 71 Manufacturing PHP files with direct Product
SQL or Product-backed verification/query paths. Grouping aliases and shared
callers produced 48 distinct enforcement surfaces: 20 Products operations, 20
Manufacturing consumers, 5 Shell consumers, 2 Platform QR consumers, and one
non-user maintenance path. Forty-seven normal-user surfaces are confirmed
unscoped by organization membership. This is not evidence of a current
cross-organization violation because Product ownership is not modeled; it is
confirmed evidence that those surfaces would bypass a future ownership
boundary. `/qr/product/scan` is the one confirmed public Product disclosure
surface.

No Product ownership was inferred, no legacy NULL row was backfilled, and no
runtime mapping path was added. The recommended contract requires explicit
selected organization membership for new Products, organization-scoped denial
of legacy NULL rows, immutable ordinary ownership, separately audited
reassignment, and Product-owner-derived mapping authorization. Stage 3 is the
earliest enforceable boundary for new Product ownership; Stage 5 is the
earliest system-wide boundary after all 47 normal-user surfaces are closed.
Evidence:
`docs/architecture/ipm/ipm-005-product-organization-ownership-dependency-reconciliation.md`.

### 2026-11-23 — IPM-006 Product organization ownership implementation

**Decision status: Implemented in source; database acceptance remains blocked
pending governed disposable MySQL evidence.**

Manufacturing Products uses one Products-owned admission boundary,
`ProductOrganizationScope`, which delegates selected-organization validation to
the existing Platform authenticated organization-context resolver. The form,
CSV import, and legacy Product-import commit paths all pass the resulting opaque
`OrganizationMembershipContext` to `ProductCreationService`; raw request
organization IDs are never accepted by the persistence service.

The migration is additive and nullable. Ordinary creation assigns verified
ownership; ordinary upsert preserves same-organization ownership and rejects
legacy NULL-owned or differently owned existing Products. Form creation and
import batches retain transaction rollback boundaries. Platform demo seeds and
database-only fixtures remain explicitly outside ordinary-user admission.

The implementation is active by default when the Products module runtime is
loaded; no feature flag or inactive enforcement claim is made. The module
migration must be installed/updated before ordinary Product creation is used.
No installed database was migrated or activated during this session. Governed
acceptance remains a separate prerequisite.

Evidence: database-free ownership contract **26/26**, Product Item mapping
contract **19/19**, isolated source-root safety **17/17**, architecture gates
PASS, deployment readiness PASS, and the governed database probe
INCONCLUSIVE/exit 2 without attested `OH_IPM` infrastructure.

### 2026-11-23 — IPM-007 Product access-closure preparation

**Decision status: Planning accepted; runtime enforcement not authorized.**

The next bounded milestone is Product access-closure preparation, not mold
revision. The first independently testable slice is the public
`GET /qr/product/scan` boundary because IPM-005 identified it as the one
confirmed public Product disclosure path and one of the 47 unscoped future
bypasses. The safe default is to deny unscoped public Product lookup until an
owner-approved authenticated or signed/opaque scan policy exists.

The implementation-ready sequence is recorded in
`docs/architecture/ipm/ipm-007-product-access-closure-preparation.md`.
It preserves Product, BOM, Shared Item, `item_ref`, assignment, and operator
scope contracts; requires a Products-owned read-admission seam before direct
consumer edits; and keeps legacy NULL rows intact without inferring
ownership. The first slice requires a database-free contract probe before any
runtime change and governed `OH_IPM` acceptance before deployment or
activation.

### 2026-11-23 — IPM-007 QR Product scan boundary implementation

**Decision status: First bounded slice implemented; database acceptance pending;
remaining Product access closure not authorized.**

The public QR route remains reachable and retains its existing
`product_id`/`part_number` payload. It no longer performs an unscoped Product
lookup. `ProductScanAdmissionService` delegates organization admission to the
existing `ProductOrganizationScope` and Platform membership resolver, then
requires `products.organization_id` to match the verified opaque context.

Anonymous requests, missing or invalid context, NULL-owned Products,
cross-organization Products, and nonexistent or malformed identities all
receive the same generic unavailable result. Authenticated action links remain
available only when the owner-filtered Product detail is admitted. The
request organization value is never treated as proof and no public token or
new tenancy framework was introduced.

Evidence: QR boundary probe **33/33**, Product ownership contract **26/26**,
Product Item mapping contract **19/19**, and PHP lint. Governed database
acceptance remains unexecuted and is still required for persistence, migration,
authorization, enumeration, and response compatibility claims.

### 2026-11-23 — IPM-012 mold ownership contract and revision activation readiness

**Decision status: COMPLETE CONTRACT — implementation and revision activation
deferred.**

Select Option A: `part_molds.organization_id` is the future authoritative
owner. The canonical master remains Products-owned, has `INT` identity, and is
currently Product-scoped by `UNIQUE(product_id, mold_code)`. No repository
evidence supports legitimate multi-organization sharing of one physical mold.
Option B requires a separate owner-approved shared-mold relation contract.

The two creation aliases
`/apps/manufacturing/products/molds/add` and `/products/molds/add` converge on
`ProductsController::createMold()`. The two deletion aliases
`/apps/manufacturing/products/molds/delete` and `/products/molds/delete`
converge on `ProductsController::deleteMold()`. Existing app access, CSRF, and
lead/admin assignment checks remain mandatory; future validated organization
membership admission is additive. Neither handler currently persists or checks
mold ownership.

`PartEngineeringSchemaService::ensureSchema()` currently runs from the mold
create/delete handlers, neighboring Product engineering writes,
`Part360Service::build()`, and `Products/install.php`. The install hook is
preparation; runtime callers must be retired only after migration and
installation compatibility proof.

Future revision operations must match `ipm_mold_revisions.organization_id` to
the authoritative mold owner under transaction/row-lock protection. Existing
NULL-owned molds and revisions referencing them remain preserved but denied by
organization-scoped APIs; no ownership is inferred or backfilled. Release,
supersession, archival, and revision routes remain unavailable.

Evidence:
`docs/architecture/ipm/ipm-012-mold-ownership-contract-and-revision-activation-readiness.md`;
IPM-012 contract probe **38/38**; no database or runtime change.

### 2026-11-23 — IPM-013 Product Mold Ownership Schema and Admission Foundation

**Decision status: PREPARATORY FOUNDATION COMPLETE — enforcement deferred.**

Added Products migration `016_part_molds_organization_ownership.sql` with
nullable `part_molds.organization_id`, an ownership index, and a restrictive
organization FK. Existing NULL rows are preserved; no backfill or inference
from Product, creator, assignment, or revision organization is performed.

Added `ProductMoldOwnership` as a database-free Products component. Organization
selection delegates to the existing Platform membership resolver through
`ProductOrganizationScope`; mold admission requires the resulting opaque
`OrganizationMembershipContext` and exact mold-owner equality. Missing,
malformed, NULL-owned, and cross-organization rows fail closed without
disclosing the mold row.

The component is intentionally not wired into mold handlers, aliases, Part 360,
runtime DDL, or revision routes. Future revision consistency still requires
authoritative mold ownership, revision-owner equality, transactional row locks,
restrictive deletion, and an explicit ownership-change policy.

The obsolete IPM-010 scaffold assertion was corrected without weakening its
Part 360 protection checks; IPM-010 now passes **24/24**.

Evidence:
`docs/architecture/ipm/ipm-013-product-mold-ownership-foundation.md`;
Product mold ownership probe **45/45**; IPM-011 **43/43**; IPM-012 **38/38**;
no database or runtime activation.

### 2026-11-23 — IPM-014 Governed Database Qualification and Mold Admission

**Decision status: SOURCE ADMISSION QUALIFIED — RUNTIME ENFORCEMENT BLOCKED.**

No owner-controlled `OH_IPM` disposable-database evidence is present:
repository/source-root identity, resource root, loopback process/socket/datadir,
test credentials, configuration identity, and cleanup attestation are all
missing. No database entry point was run. Installed, development, production,
and incident database targets remain prohibited.

The existing `ProductMoldOwnership` component is sufficient as the
database-free admission foundation. It requires an opaque
membership-validated `OrganizationMembershipContext`; explicit creation
selection supplies the future owner value, while existing mold admission
requires exact organization equality. NULL-owned legacy molds, malformed or
spoofed selections, missing context, and cross-organization molds fail closed
without disclosure.

Runtime activation is intentionally withheld. The current mold form does not
provide explicit organization context, deletion receives only mold/product
identifiers, and Part 360 does not establish validated organization context.
Activating one handler or inferring ownership from Product, creator,
assignment, session, or revision data would create a partial authorization
path. Both canonical and compatibility aliases, existing app/CSRF/lead-admin
checks, seven runtime schema callers, Part 360, and inactive revision routes
remain unchanged.

Evidence:
`docs/architecture/ipm/ipm-014-governed-database-qualification-and-mold-admission.md`;
IPM-014 source probe **37/37**; IPM-013 **45/45**; no database execution.
Next eligible milestone: IPM-015 after owner-controlled `OH_IPM` evidence and
explicit organization-context delivery are supplied.

### 2026-11-23 — IPM-015 Mold Ownership Admission Implementation

**Decision status: SOURCE IMPLEMENTATION COMPLETE — RUNTIME ACTIVATION
BLOCKED.**

Use `ProductMoldMutationAdmission` as the Products-owned mutation seam. It
reuses `ProductMoldOwnership` and the existing Platform membership context.
Creation accepts only an explicit membership selection and derives the stored
owner from the opaque context; client-supplied mold/owner organization fields
are rejected. Deletion reads only the target identity and owner, checks Product
identity, admits exact organization ownership, and uses an owner-scoped delete
predicate. Denials are generic and do not return the protected row.

Both canonical and compatibility aliases converge on the same handlers and
retain app access, CSRF, and lead/admin assignment checks. Part 360, existing
runtime schema callers, mold relationships, and inactive revision workflows
remain unchanged.

The handler integration is guarded by the literal
`ProductMoldMutationAdmission::isRuntimeActivationEnabled(): false`. This is
intentional: no owner-controlled `OH_IPM` database evidence is available, the
current mold form does not provide explicit organization context, and the
runtime `ensureSchema()` compatibility path remains unresolved. No partial
handler activation or ownership backfill is authorized.

Evidence:
`docs/architecture/ipm/ipm-015-mold-ownership-admission-implementation.md`;
IPM-015 **36/36**; IPM-014 **40/40**; IPM-013 **47/47**; IPM-010–012 pass;
no database execution. Next milestone is governed Migration 016 qualification
and authenticated runtime acceptance, not revision activation.

### 2026-11-29 — IPM-016 Mold Organization Context Delivery

**Decision status: IMPLEMENTED — IPM-015 RUNTIME ACTIVATION REMAINS BLOCKED.**

Use the existing Products context-delivery convention for mold mutations:
forms submit an explicit `organization_id` selection, the shared route closure
forwards it, and `ProductMoldMutationAdmission` reuses
`ProductOrganizationScope` and the Platform membership resolver. The value is
never treated as ownership proof. Creation derives ownership only from the
returned opaque `OrganizationMembershipContext`; deletion revalidates current
membership and exact mold ownership before its eventual owner-scoped delete.

No session or stale context is reused. Organization switching is per-request;
missing, malformed, revoked/stale, unauthorized, and cross-organization
selection fails closed. Existing app access, CSRF, lead/admin assignment,
canonical/compatibility aliases, Part 360, runtime DDL, mold relationships,
and revision inactivity are preserved.

Evidence:
`docs/architecture/ipm/ipm-016-mold-organization-context-delivery.md`;
IPM-016 database-free probe and the IPM-010–015 regression set. Governed
`OH_IPM` qualification is **NOT RUN**. Next milestone remains owner-authorized
Migration 016 disposable qualification and authenticated runtime acceptance;
do not enable IPM-015 or revision workflows before those proofs.

### 2026-11-29 — IPM-017 Mold Ownership Transaction Safety

**Decision status: IMPLEMENTED — IPM-015 and revision runtime activation remain
blocked.**

The active-gated mold mutation paths must use same-connection transaction
boundaries. Creation checks exactly one affected insert row before commit.
Deletion locks the exact canonical mold row with `FOR UPDATE`, revalidates
membership/ownership while holding the lock, deletes with exact Product and
organization predicates, and requires exactly one affected row. Rollback and
commit failure are non-success paths. The inactive legacy path remains
unchanged.

Migration 016 remains the sole source authority for nullable mold ownership
DDL; runtime schema preparation does not duplicate that ownership DDL. The
canonical mold remains Products-owned. Revision rows retain mandatory mold and
organization identities and restrictive history, but no revision service,
route, or mutation is active. Future revision writes require a transaction
that locks the canonical mold and proves organization equality from validated
context; that contract is a prerequisite, not an implementation in IPM-017.

Evidence:
`docs/architecture/ipm/ipm-017-mold-ownership-transaction-safety.md`;
IPM-017 database-free probe plus the IPM-010–016 regression set. Governed
`OH_IPM` qualification is **NOT RUN**. Next independently actionable
milestone is disposable Migration 016 qualification and authenticated
concurrency acceptance, followed separately by an approved revision
consistency contract.

### 2026-11-29 — IPM-018 Mold Revision Organization Consistency Contract

**Decision status: CONTRACT COMPLETE — revision runtime remains inactive.**

The canonical ownership invariant for every future organization-scoped
revision operation is:

```text
validated OrganizationMembershipContext.organizationId()
  == part_molds.organization_id
  == ipm_mold_revisions.organization_id
```

Products remains the mold master owner; InjectionMolding owns dependent
revision history. Future revision mutations must resolve the existing
Products-to-Platform context, lock the canonical mold before the revision,
revalidate equality in the same transaction, use exact owner predicates,
validate affected rows, and treat rollback/commit failure as non-success.
Lookups deny before disclosure for missing, NULL-owned, cross-organization,
malformed, or inconsistent rows.

The existing schema supports mandatory revision organization, canonical mold
and organization FKs, `(mold_id, revision_no)` uniqueness, all four lifecycle
states, release evidence checks, and restrictive deletion. It does not prove
mold/revision organization equality, define lifecycle authority/overlap/
supersession policy, or define ownership transfer. These remain explicit
pre-activation gaps; default ownership-transfer behavior is deny until an
owner-approved audited policy exists. No speculative schema, service, route,
permission, or revision workflow was added.

Evidence:
`docs/architecture/ipm/ipm-018-mold-revision-organization-consistency.md`;
IPM-018 database-free probe plus IPM-010–017 regressions. Database
qualification and actual MySQL concurrency acceptance are **NOT RUN**.
Next independently actionable milestone is a read-only, context-scoped
revision lookup/projection contract.

### 2026-11-29 — IPM-029 Mold Revision Draft Mutation

**Decision status: PASS for owner-authorized disposable draft mutation
acceptance; committed runtime activation remains disabled.**

InjectionMolding owns draft revision create/edit workflow while Products
remains canonical mold owner. The mutation service must receive an opaque,
validated `OrganizationMembershipContext`, lock and admit the canonical mold
through Products ownership, and derive revision organization and actor identity
from trusted context rather than client payload.

Creation allocates `MAX(revision_no) + 1` while the canonical mold is locked;
the schema uniqueness constraint remains a second boundary. Editing locks the
mold and revision and accepts only `draft` rows. Both paths use explicit
transaction rollback, affected-row checks, scoped read-after-write
verification, and audit-before-commit. POST routes require Manufacturing app
access, `manufacturing.manage`, and CSRF.

This decision authorizes only the owner-controlled disposable proof of the
bounded draft workflow. It does not authorize committed activation, release,
supersession, archival, deletion, effective-window policy,
family/multi-product semantics, maintenance ownership, production references,
Part 360 integration, or production database access.

Evidence: `docs/architecture/ipm/ipm-029-mold-revision-draft-mutation-2026-11-29.md`;
IPM-029 contract **18/18** and disposable acceptance **45/45**.

### 2026-11-29 — IPM-019 Organization-Scoped Mold Revision Read Service

**Decision status: SOURCE IMPLEMENTATION COMPLETE — internal read only;
runtime revision workflows remain inactive.**

`MoldRevisionReadService` is the sole new revision read seam. Its individual
lookup and bounded mold listing accept only opaque
`OrganizationMembershipContext` evidence and enforce, in SQL, equality among
the validated organization, canonical `part_molds.organization_id`, and
`ipm_mold_revisions.organization_id`. Missing, NULL-owned, cross-organization,
mismatched, malformed, and incorrect mold/revision combinations return no
protected data. No application-side filtering follows an unscoped query.

The service uses explicit fields, parameter binding, deterministic
`revision_no DESC, revision_id DESC` ordering, maximum 100-row pages, and no
global count metadata. Database failures are distinguished through a generic
internal `MoldRevisionReadException`; database details are not projected.
Lifecycle values are returned as stored without current-state or transition
semantics. No routes, controllers, UI, Part 360 integration, or mutation
authority were added.

Evidence:
`docs/architecture/ipm/ipm-019-organization-scoped-mold-revision-read-service.md`;
IPM-019 database-free probe plus IPM-010–018 regressions. Database
qualification and actual MySQL acceptance are **NOT RUN**. Next milestone is
owner-controlled disposable read qualification, followed by lifecycle policy
decisions before any mutation implementation.

### 2026-11-29 — IPM-026 Part 360 mold projection integration

**Decision status: INTEGRATED AND QUALIFIED IN DISPOSABLE ACCEPTANCE;
production activation remains unauthorized.**

Use `ProductOrganizationScope` to resolve the selected organization on every
admin and operator Part 360 request. Pass only the resulting opaque
`OrganizationMembershipContext` to `Part360Service::buildWithScopedMolds()`,
which replaces only the mold projection with
`PartMoldScopedReadService`. No Product-only inference, creator/assignment
inference, raw organization-ID read API, duplicate resolver, or unscoped mold
fallback is permitted for these Part 360 flows.

The UI must distinguish unavailable organization scope from a successful empty
organization-owned mold result. Counts, fit summaries, selectors, and mold
actions remain hidden when scope is unavailable. Cross-organization and
`NULL`-owned molds remain preserved but undisclosed. Existing secondary
Part 360 datasets retain their separate, unresolved authorization boundaries
and are not newly claimed as organization-scoped by this decision.

Authenticated disposable acceptance passed **27/27** with same-organization,
cross-organization, `NULL`-owned, missing-context, compatibility-route, CSRF,
rollback, and cleanup coverage. Runtime mold ownership activation remains
literal `return false`; revision workflows remain inactive. No installed or
production database, legacy ownership modification, deployment, or activation
was performed.

Evidence:
`docs/architecture/ipm/ipm-026-part360-mold-integration-2026-11-29.md`.

### 2026-11-29 — IPM-027 mold ownership enforcement and activation readiness

**Decision status: SOURCE CORRECTION COMPLETE; DISPOSABLE ACCEPTANCE PASSED;
PRODUCTION ACTIVATION READY WITH CONDITIONS.**

While runtime admission remains disabled, mold creation and deletion must fail
closed. There is no permitted legacy insert without `organization_id` and no
permitted `id`-only deletion fallback. When a separately authorized active
overlay is exercised, creation must derive ownership from the validated
membership context, and deletion must lock, admit, delete with organization
equality, and validate one affected row inside the existing transaction.

IPM-026 and eventual active mutation enforcement are a single operational
release sequence. The committed gate remains `false`; only the existing
isolated test-source overlay may exercise active behavior. No legacy
NULL-owned attribution, backfill, transfer, quarantine, deletion, revision
mutation, installed database access, deployment, or activation is authorized by
this decision.

Before any activation, obtain target-schema/migration-ledger evidence for
Migration 016, a read-only NULL-owned/dependent-row inventory, application
compatibility evidence, deployment ordering, rollback ownership, and explicit
owner authorization for the activation change. Restrictive foreign keys and
legacy ownership ambiguity are not to be bypassed by rollback or inference.

Evidence:
`docs/architecture/ipm/ipm-027-mold-ownership-enforcement-2026-11-29.md`.

### 2026-11-29 — IPM-028 mold revision lifecycle and roadmap reconciliation

**Decision status: PROPOSED BUSINESS RULES; OWNER APPROVAL REQUIRED.**

Retain the existing four revision states. The recommended V1 lifecycle is:
editable `draft`, validated `released`, replacement-only `superseded`, and
terminal `archived`. Use one current released revision per canonical
Products-owned mold; release a replacement by locking the mold, validating the
new snapshot, superseding the prior release, and releasing the new revision in
one transaction. Allocate positive revision numbers server-side under the
mold lock and never reuse numbers.

Released engineering snapshots are immutable. Mold geometry, cavity/family
configuration, clamp/shot requirements, runner, cycle, dimensions, weight, and
machine compatibility changes require a new revision. Repair, inspection,
cleaning, preventive maintenance, and routine process parameters are not
revisions and require a future Maintenance/process-event owner contract.
Future production orders must pin the exact released `(mold, revision,
organization)` identity.

The existing schema lacks replacement links, active-release uniqueness,
approval/change evidence, production references, machine-fit children, and
multi-product mold relationships. Do not add these speculatively. Owner
decisions are required on release authority, archive-versus-delete for drafts,
effective-window scheduling, family/multi-product semantics, maintenance
ownership, and production-reference timing.

The broader direction remains in the existing Manufacturing roadmap/workspace:
reuse Products, BOM, Machines, PartMachineMap, MaterialManagement, planning,
execution, QC, Dispatch, Procurement, and SBAIO Staff/scheduling capabilities.
Do not create parallel Inventory, HR, warehouse, packaging, logistics, or
telemetry systems without an owner and evidence-based boundary decision.

Evidence:
`docs/architecture/ipm/ipm-028-mold-revision-lifecycle-and-manufacturing-roadmap-2026-11-29.md`.

### 2026-12-28 — Operator planned-plan adjustment and SBAIO staffing seam (Leader Passes 2-3)

**Status:** Implemented in the served dev tree under Owner direction (2026-12-28); publication reconciliation pending (`OH-LEADER-RECONCILE-PUBLISHED-01` in `docs/progress.yaml`).

Operator plan adjustment extends from Draft-only to Draft + Planned (workflow draft/approved) through the confined operator editor, keeping every existing guard: mutating scope, assignment scope, organization membership, unlocked, unpinned, `FOR UPDATE` lock, and canonical `ProductionPlanService::update()`. InProgress, submitted, rejected, locked, and pinned plans remain non-editable through this path; pinned quantity immutability is preserved by construction.

Manufacturing readiness consumes SBAIO's scheduled-staff evidence seam (`StaffingAvailabilityReadService`) descriptively: recorded scheduled counts merge into the staffing lane without altering requirement/authorization semantics, and absence of SBAIO evidence leaves the unavailable stub intact. Legacy null-organization admission is unchanged (fail-closed); no parallel HR, inventory, or staffing system is created.

**Evidence:** umbrella brief Passes 2-3 in `docs/active/OH-LEADER-WORKSPACE-USABILITY-01.md`; probes 44/44 + 51/51 + readiness 50/50; PHPStan and architecture gates PASS on the served tree.

### 2026-12-28 — Manual and QRCode ledger writes use the mutation boundary (OH-MFG-INVENTORY-MUTATION-01 Pass 157)

**Status:** Implemented and disposable-qualified under `OWNER-DEC-20261228T064309Z-03`; **technically accepted by Planner (Pass 158)** after independent rerun of the recorded criteria. Owner acceptance remains pending. Persistent execution (Decision D) is not authorized by this decision.

Manual `LedgerController::postEntry` now delegates to `LedgerMutationService::post` inside its caller transaction (`participateInTransaction=true`), preserving the caller's movement sign mapping. Identity-bearing calls replay exactly once. No-identity manual calls allocate `MAX(source_id)+1` for the module under the Product lock; a cross-product duplicate collision rolls back and retries allocation from a fresh transaction (bounded at five attempts) rather than reusing a stale snapshot. Unknown Products fail closed before any ledger write.

Both global and per-product QRCode rebuild paths in `LedgerMaintenance` now sync through `LedgerMutationService::post` with `QRCode` source identity, replacing direct inserts, manual exists-checks, and `balance_after=0` placeholders. Global transactional rebuilds participate in the rebuild transaction; non-transactional rebuilds use the service's independent product-locked transactions. The other rebuild families keep their existing direct-sync paths in this increment.

**Evidence:** governed disposable `mfg-inventory-delegation` **12/12 PASS**, including 50,000 production-row rebuild convergence and uniqueness enforcement (rebuild **9.195s**, timing diagnostic only); `mfg-inventory-schema` **20/20**; ledger mutation-service probe **19/19**; writer-locking **8/8**; posting-operator **13/13**; schema variants B **22/22**, A **22/1** (sole failure = retained pre-existing digest-instrumentation baseline); PHPStan, full architecture gates, and changed-file CS check PASS. No Core, route, view/widget, schema, persistent-database, production, deployment, or dispatch-execution change was made.

## 2026-12-28 — Core ManufacturingPostPersistHelper ledger bypass recorded (Pass 234, correction pending Core authorization)

**Bypass (exact):** locked Core `app/Core/ManufacturingPostPersistHelper.php` (namespace App\Core) writes the Manufacturing-owned `stock_ledger_entries` ledger directly:
- `syncLedgerForEntry()` computes balance_after by read-modify-write (`SELECT SUM(qty_delta)` then INSERT with that balance) and inserts movement_type='PRODUCTION_IN' with `source_module=$entryType` (e.g. 'ProductionEntries') — no `LedgerMutationService::post()` call, no `uniq_source` idempotency, no product-row locking, no participation in the caller's transaction (each DB::query autocommits independently).
- `recalculateBalancesForProduct()` UPDATEs `balance_after` row-by-row in PHP.
- `deleteLedgerForEntry()` DELETEs by (source_module, source_id) without movement_type scoping.

**Callers:** `afterEntryCreated/Updated/Deleted` and the ledger methods have **no live callers** in apps/ (grep-verified); the only live helper entry points are `afterPlanCreated/Updated/Deleted` -> `recalculateCoverage()` (used by Manufacturing ProductionPlansController modules; coverage only, guarded class_exists to Plugins\Coverage). The governed live path is `ProductionEntryRecordingService::syncLedgerForEntry` / `LedgerMutationService::post` (transactional, uniq_source-idempotent, locked), used by Work Entry, production/QC/dispatch recording services. So the bypass is currently latent: reachable only by future callers of the Core helper's entry-created API.

**Smallest ownership-correct correction (needs recorded Core authorization; NOT applied):** inside Core helper, make `syncLedgerForEntry()` delegate to `\Plugins\Ledger\Services\LedgerMutationService::post($productId, 'PRODUCTION_IN', $qty, strtoupper($entryType).'-'.$entryId, $entryType, $entryId, $notes, participateInTransaction: $inTransaction)` when the class exists (class_exists guard like its existing Coverage/Handoff integrations), falling back to no-op when Manufacturing/Ledger is absent; delete `recalculateBalancesForProduct()`'s direct UPDATEs (LedgerMutationService owns balance integrity) and scope `deleteLedgerForEntry()` through the same service boundary. Transaction implications: LedgerMutationService on the independent path opens its own transaction and ensures `uniq_source` schema (DDL would implicit-commit a caller's transaction, so participant callers must pass participateInTransaction=true — the service already supports this); duplicate (source_module, source_id, movement) posts become idempotent replacements instead of duplicates; balance_after becomes service-derived under locking instead of racy read-modify-write. Dependency implication: Core would reference a Manufacturing module class behind a guard — the same pattern the helper already uses for Coverage/Handoff/Audit — or, cleaner long-term, Core loses the ledger methods entirely once no callers exist. Either way this is a Core (/app) change requiring explicit approval before editing.
