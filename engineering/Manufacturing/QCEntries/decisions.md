# Manufacturing/QCEntries — Decisions

## Decision Log

### 2026-12-15 — QC report admission completeness and quantity integrity (OH-MFG-QC-REPORT-01 correction)

**Status:** Accepted and implemented.

Organization selection is now operationally complete: an absent
selection enumerates eligible organizations through the existing
membership repository/resolver contract (`QcReportService::
eligibleMembershipsForCurrentUser()`), a single eligible organization is
auto-admitted subject to the same membership/module/scope checks,
multiple choices are presented with readable labels, and
malformed/unavailable evidence fails closed. Authority is completed
with independent QC module access (`canAccessModule('qc')`) and the
established assignment-scope contract from the QC leader workboard
(strict part_ids, QC task-type gate, sentinel/malformed denied) applied
as a Product restriction in the shared dataset — no operator mutation
profile is imposed on this administrative report, and report/summary/
preview/CSV share the one admission. Quantity integrity is hardened:
negative and nonrepresentable (beyond DECIMAL(14,2)) quantities are
rejected before any multiplication, aggregate additions are
overflow-checked with totals failing to unavailable, columns with no
parseable evidence are null rather than fabricated zeroes (legitimate
zero rows still sum to `0.00`), and the recorded pass share is computed
only over the complete mutually-consistent population. One prepared
dataset serves summary, preview, and export within a request.

**Evidence:** `probe_qc_report.php` (**67/67** — selection/scope
decisions, negative/overflow quantities, consistent-population share);
IPM-040 **68/68**; DailyOrders report **64/64**; architecture gates PASS.

### 2026-12-15 — Organization-admitted exact-linked QC operational report and CSV export (OH-MFG-QC-REPORT-01)

**Status:** Accepted and implemented.

**Context**
The registered `manufacturing.qcentries.overview` contribution rendered
from view-embedded SQL with no organization scope, no exact-linked
attribution, mismatched date scopes, approval counts independent of the
governance-precedence contract, swallowed retrieval failures, truncated
decimal quantities, broken record links, and a placeholder export view.

**Decision**
A QCEntries-owned `QcReportService` now owns filter normalization,
exact-linked dataset selection, exact-decimal summarization, bounded
preview, and CSV rows; views render prepared data only. Report and
export share one admission resolver (strict organization selection +
persisted membership + `qc_entries.leader.view`) and one dataset, so
export can never exceed report authority. The dataset admits only
persisted QCEntry→ProductionEntry→ProductionPlan chains with
organization/Product/plan parity; contextual/legacy inspections stay
available through their existing paths and are excluded here. The
principal period is the inspection-recording date (inclusive,
fourteen-day default, 366-day bound); production date is descriptive.
Quality state reuses the single `QcTraceabilityService` SQL expression
(extracted this assignment and now shared with `entries()`);
entity/workflow/approval states are shown distinctly, and approval is
never presented as pass. Quantities are exact-decimal
inspection-event totals: repeated inspections may recount output,
unclassified quantity is never auto-passed, missing/contradictory
quantities are counted and excluded from affected sums rather than
zero-filled, and a zero denominator renders no percentage. Export is
a real CSV (UTF-8, standard quoting with explicit empty escape,
formula neutralization, canonical quantities, no snapshots/audit/
actor data), bounded at 5,000 rows with truncation disclosed, and
headers are sent only after successful retrieval. Canonical
report/export/edit routes are registered with legacy aliases retained
as redirects; no new registry, engine, permission, or lifecycle was
introduced.

**Evidence:** `probe_qc_report.php` (**49/49** — actual filter/decimal/
summary/CSV behavior); IPM-040 **68/68**, IPM-042 **57/57**; prior
reporting regressions (DailyOrders 64/64, ProductionQueue 52/52,
ProductionPlans 54/54) pass; architecture gates PASS. Authenticated
rendering and database-backed aggregation remain deferred.

### 2026-12-15 — Current-plan machine authority in confined QC guards (OH-MFG-HANDOFF-CONTINUITY-01 correction)

**Status:** Accepted and implemented.

**Context**
Both confined QC guards derived planned-machine assignment from the
ProductionEntry's stored `planned_machine_id` snapshot. The snapshot is
historical execution evidence; it does not establish the associated
ProductionPlan's current machine assignment, and exact-linked admission
already locks that plan.

**Decision**
The traceability link now also carries the locked plan's current
`plan_machine_id`; both shared operations lock and verify the
ProductionPlan row (identity, organization, Product, machine parity with
the admitted link) before guard evaluation and pass it to the guard.
`plannedMachineAllowed()` requires positive current-plan machine identity
in exact plan/organization/Product parity with the entry and inside the
production assignment scope; missing plan evidence fails closed. The
historical snapshot is preserved on the entry but never consulted for
assignment. Presentation uses the independently admitted selected plan
the same way.

**Evidence:** `probe_operator_qc_recording.php` (**45/45** — snapshot-outside/
current-plan-inside allowed; snapshot-inside/current-plan-outside denied;
missing plan denied); `probe_operator_qc_approval.php` **48/48**;
approval integrity **59/59**; IPM-040 **68/68**.

### 2026-12-15 — Confined QC governance through the shared operation (OH-MFG-OPERATOR-QC-APPROVAL-01)

**Status:** Accepted and implemented.

**Context**
The confined recorded-entry workspace could record inspections and
dispositions but could not exercise the now-coherent governed approval
operation; an authorized actor had to leave the operator wrapper for
inspection review. The shared seam also executed its guard only in the
linked branch, and the quality derivation let stale legacy approval signals
override explicit governance states.

**Decision**
`ProcessingOperationService::approveOperatorQcInspection()` is the confined
facade over the one shared `transitionQcInspection()` operation (the same
seam the administrative handler uses). It requires the complete authority
intersection — Processing QC mutation capability and profile, production
assignment scope, `qc_entries.leader.view` evidence authority, the requested
action's registry permission (plus the existing lock-override contract for
`unlock_override`), persisted organization membership, and exact persisted
linkage — and re-evaluates assignment in a guard against the locked
ProductionEntry inside the shared transaction. Submitted identities are
never trusted: persisted linkage is authoritative, contradictory submitted
entry identities fail closed, and unlinked inspections are rejected before
the seam (which independently refuses guarded unlinked governance and
requires positive plan parity). The recording lifecycle predicate is
deliberately not reused for governance: eligibility is owned by the engine
and the QC row's established approval preconditions, matching the
administrative contract. Presentation (`operatorQcApprovalActions()`)
mirrors the same intersection from registry rules and engine state
derivation without schema initialization on the read path; POST
revalidates everything. Actions appear in a compact disclosure in the
existing recorded-entry evidence cell, with reason inputs where the
registry requires them, confined applied/denied/invalid feedback naming
the actual action, and return to the same confined production context.
Approval implies no posting, completion, disposition, inventory, or
dispatch authority. Evidence precedence and the guarded-seam/plumbing
corrections landed in the preceding commit (`3b9f8d5`).

**Evidence:** `probe_operator_qc_approval.php` (**45/45** — actual guard and
presentation helper, submit-only and read-only denials, unlinked/order
contracts); `probe_qc_approval_integrity.php` **59/59**; IPM-040 **68/68**;
IPM-042 **57/57**; architecture gates PASS. Authenticated browser and
database-backed transition qualification remain deferred.

**Handover continuity (inspection recorded for the next increment)**
The confined wrapper already has shift-handoff notes (`/u/handoff`,
create/ack) and the Manufacturing admin handoff board already tracks
record-linked stages (waiting for QC, QC passed awaiting release, dispatch
hold/blocked) via `HandoffTrackingContributionService`/`HandoffBoardService`.
What is missing confined-side is record-linked tracking visibility: the
operator handoff surface shows free-text notes only, so an operator cannot
discover an exact record's pending responsibility or downstream dispatch
context from the wrapper. Recommendation: expose the existing tracking
projection read-only in the confined workspace next; dispatch actions
follow from that evidence rather than a new handover mechanism.

### 2026-12-15 — Exact-linked-only guarded governance, evidence precedence, and overflow-safe summaries (OH-MFG-OPERATOR-QC-APPROVAL-01 corrections)

**Status:** Accepted and implemented.

**Context**
The shared `transitionQcInspection()` seam executed its `$linkedGuard` only
inside the persisted-link branch, so a guarded (confined) caller could have
governed a legacy unlinked inspection by falling through that branch. The
quality-state derivation also let a stale legacy `status = 'Approved'`
fallback override explicit non-approved governance states, and the complete
disposition summary guarded individual grouped totals but not their sum.

**Decision**
A supplied guard now contracts for exact-linked governance only: guarded
invocations reject records without a positive persisted ProductionEntry link,
and every exact-linked governance record must carry a positive persisted
ProductionPlan reference in exact parity with the admitted link (a missing
plan reference is never an optional filter). Legitimate administrative legacy
behavior (no guard) is unchanged. Quality derivation precedence is now
unambiguous in both the SQL projection and the mirrored pure
`QcTraceabilityService::qualityStateFor()` helper: approved/finalized
workflow states approve; any other explicit workflow signal blocks; then
approval_status Approved approves and any other explicit approval signal
blocks; the legacy entity-status fallback applies only when both governance
signals are genuinely absent. Contradictory/unrecognized evidence never
becomes approved. Notification storage is initialized before the governance
transaction (public `NotificationService::ensureSchema()`), administrative
return destinations reject protocol-relative URLs, and disposition summary
aggregation fails closed on integer overflow. No historical rows are
modified and no contextual QC records are reinterpreted.

**Evidence:** `probe_qc_approval_integrity.php` (**59/59**, including 16
behavioral approve→reopen→resubmit→approve derivation cases with stale legacy
status); IPM-040 **68/68**; disposition continuity **42/42**.

### 2026-12-15 — Governed approval coherence: dual-state derivation and one transition operation (OH-MFG-QC-APPROVAL-INTEGRITY-01 completion)

**Status:** Accepted and implemented.

**Context**
Governed approvals moved `workflow_state`/`approval_status` but never the
entity `status`, while the exact-linked projection derived
`quality_state` solely from `status = 'Approved'` — a valid approval
continued to read `not_final` downstream. Ordinary editing could also
produce approval-sensitive entity states without governance effects, and
the edit form synchronized handoff before validating the record or its
linked admission.

**Decision**
Quality derivation now recognizes every authoritative approval signal with
explicit precedence (governance cancelled/rejected first, then workflow
approved, approval_status Approved, legacy status Approved) — read-side
only; no fields are mechanically synchronized and legacy rows are
reinterpreted nowhere. All governance transitions flow through one
QCEntries-owned `transitionQcInspection()` seam (initialization before the
transaction, locked QC+execution rows, locked-chain consistency, guard,
engine transition, commit) consumed by the administrative handler; the
engine remains sole validator/recorder of transition, audit, and governance
events. Ordinary editing can no longer enter Submitted/Approved/Rejected/
Cancelled (governed actions only; Draft→Open preparation editing retained,
entity guard unchanged). Edit-form admission now precedes handoff sync, and
record lookup requires strict identity parsing. Canonical approval-action
POST registered alongside the preserved alias handler.

**Evidence:** `probe_qc_approval_integrity.php` (**37/37**);
IPM-040 **68/68**; architecture gates PASS.

### 2026-12-15 — Authoritative QC approval operation and bypass closures (OH-MFG-QC-APPROVAL-INTEGRITY-01)

**Status:** Accepted and implemented.

**Context**
`approvalAction()` used its own action→status map (`submit → Open`) through
`QCEntryService::quickStatusUpdate()`, bypassing the established governance
mechanism: the route admitted any of three permissions for every action,
the controller performed no per-action authorization or organization
admission, `Submitted` was unreachable through governed actions, and
ordinary create/update status fields could enter approval-sensitive states
without the corresponding authority or mandatory reasons.

**Decision**
The approval handler now delegates to `WorkflowTransitionEngine::transition()`
(the same authoritative mechanism as ProductionPlans approval): per-action
registry permissions (`workflow.qc_entry.submit/approve/reject/reopen/
finalize/cancel`), state + reason validation, assignment-scope validation,
and the established transition/governance/audit events — no second audit
event added. Exact-linked records additionally require persisted
organization/Product/plan parity and membership before any transition;
legacy unlinked records keep their established contract. `unlock_override`
keeps its existing lock-authority + locked + mandatory-reason requirements
mapped to reopen. Approve/finalize keep `validateForApproval()`. Creation
can now only enter Draft/Open; ordinary-edit status changes into
approval-sensitive states (Submitted/Approved/Rejected/Cancelled) must pass
the same engine validation. Registered entity lifecycle definitions are
unchanged; the engine's `workflow_state`/`approval_status` synchronization
remains the established dual-state contract. No confined approval route was
added — that integration is proposed in the delivery report.

**Evidence:** `probe_qc_approval_integrity.php` (**35/35** against the actual
registry, guard, and policy); IPM-040 **68/68**, IPM-042 **57/57**.

### 2026-12-15 — Complete confined QC admission intersection and locked-chain validation (correction)

**Status:** Accepted and implemented.

The confined guard now also requires independent `qc_entries.leader.view`
evidence authority, production-scope Product assignment, planned-machine
assignment, and a strict Draft/Open/Posted lifecycle set (unknown/missing
statuses fail closed; Cancelled remains excluded). Presentation eligibility
(`can_record_qc`) mirrors the same intersection. Traceability admission
gained a bounded locking option used by the recording service: the exact
chain is admitted under `FOR UPDATE`, the locked entry row is compared
field-by-field against the admitted link before the guard runs, and
validated canonical DECIMAL(14,2) texts reach persistence without float
round-tripping. No concurrency qualification is claimed beyond this
source-level ordering.

**Evidence:** `probe_operator_qc_recording.php` (**43/43**).

### 2026-12-15 — Confined exact-entry inspection recording (OH-MFG-OPERATOR-QC-RECORDING-01)

**Status:** Accepted and implemented.

**Context**
Exact inspections could only be recorded administratively; confined QC
recording was contextual QC-plan progress with auto-pass semantics and no
exact-entry linkage (and could overwrite exact-linked rows, corrected by
the `production_entry_id IS NULL` selection exclusion).

**Decision**
One shared `QcEntryRecordingService::recordExactInspection()` (extracted
in the preceding commit) now also serves the confined operator route. The
facade in `ProcessingOperationService` intersects the established
authorities: QC mutation capability + can_mutate (Processing operator
scope), production assignment scope (machine/Product), persisted-
organization membership, and exact-chain admission — all revalidated
against the locked entry row inside the transaction. Product/organization/
plan derive from the admitted chain; entry status is server-fixed to the
existing Open semantics; failed-quantity ledger effects are preserved
verbatim; no approval, posting, disposition, or duplicate-replay protection
is claimed (QC has no submission-identity column — recorded limitation).
Cancelled entries are ineligible confined; Draft/Open/Posted follow the
existing traceability admission (no invented status predicate).

**Evidence**
`QcEntryRecordingService`, `ProcessingOperationService::{recordOperatorQcInspection,qcRecordingGuardDecision}`,
Shell `POST /u/{username}/production/qc/record`, operator production view,
`probe_operator_qc_recording.php` (**34/34**), `probe_operator_recording.php` (**56/56**).

### 2026-12-15 — Shared exact-inspection recording operation (OH-MFG-OPERATOR-QC-RECORDING-01, extraction)

**Status:** Accepted and implemented (behavior-preserving extraction).

The exact-linked creation branch (admission, insert, failed-quantity ledger
sync, commit, coverage/handoff/audit) moved verbatim into
`QcEntryRecordingService::recordExactInspection()` with structured
created outcomes distinguishing actual ledger insertion and post-commit
follow-up failures; workflow/audit initialization precedes the transaction
for every consumer. The administrative controller delegates traceability
resolution and ledger sync and keeps session feedback, generic unlinked
creation, and all destinations unchanged. IPM-040 probe assertions were
retargeted to the service source without weakening guarantees (**68/68**).

### 2026-12-15 — Raw-input exact quantity and identity validation (OH-MFG-OPERATOR-QC-RECORDING-01 correction)

**Status:** Accepted and implemented.

Exact-linked quantities are now validated from the original submitted values
before any float conversion (`validateExactQuantities()` accepts only
canonical DECIMAL(14,2)-representable decimals; malformed strings, excess
scale, overflow, arrays and non-finite values fail closed; omitted
pass/fail keep unclassified-zero semantics with no pass fabrication on
create or update). The add form distinguishes absent from malformed
organization context (malformed fails closed without persisted-org
derivation replacing it), performs no linked lookup with malformed
identifiers, rejects contradictory explicit Product/Plan parameters and
incompatible optional QCPlan/DailyOrder references instead of silently
replacing them, and presents admitted Product/Plan as fixed context.

**Evidence:** `probe_ipm040_contract.php` (**68/68** incl. raw-input matrix).

### 2026-12-15 — Exact-linked creation path, form context and quantity integrity (OH-MFG-QC-EXACT-RECORDING-01)

**Status:** Accepted and implemented.

**Context**
`create()` called `resolveTraceabilityLink($data, null)`, whose unconditional
immutable-link assertion treated every new exact-linked creation as
retroactive attribution of a legacy row and rejected it. The add form also
preferred stale session state over explicit navigation and lossy-cast linked
identities, and the generic pass/fail normalizer fabricated pass=checked for
exact inspections with omitted evidence. The contextual QC progress writer
could select and overwrite an exact-linked record sharing its QC plan.

**Decision**
Immutability asserts now guard existing records only (`$existing !== null`);
creation admission remains solely `admitProductionEntry()`. Historical
immutability is unchanged. Form context resolves through the pure
`QcTraceabilityService::resolveFormContext` (explicit different entry drops
previous-attempt state; malformed references fail closed with no usable form
and no generic downgrade; same-entry restoration preserved), organization
and Product derive from the admitted execution chain, and exact-linked
quantities are validated explicitly (`validateExactQuantities`) with the
generic pass-fabricating normalizer bypassed on that path (remaining
unclassified quantity stays unclassified — no production-output equality
invented). The contextual writer now selects only `production_entry_id IS
NULL` rows. Canonical QC index/add GET routes registered with short-path
redirect aliases; POST targets unchanged.

**Evidence**
`QcTraceabilityService::{resolveFormContext,validateExactQuantities}`,
`QCEntriesController::{addForm,create,update,resolveTraceabilityLink}`,
`ProcessingOperationService::updateQcProgress`,
`probe_ipm040_contract.php` (**53/53** incl. decision-path coverage).

### 2026-12-03 — IPM-040 exact QC execution linkage and traceability foundation
**Status:** Accepted and implemented; qualification pending

**Context**

The owner-approved QC-LINK-03, QC-ORG-01, QC-VIS-02, QC-STATE-04,
QC-HIST-01, QC-LEGACY-01, QC-METRIC-05, QC-AUDIT-08, and QC-EXPORT-09
decisions authorize exact execution identity, organization admission from the
linked production chain, immutable historical mold/revision attribution,
explicit legacy/incomplete states, descriptive checked/pass/fail quantities,
existing audit/workflow reuse, and no new report/export surface.

**Decision**

Add nullable `qc_entries.production_entry_id` with no historical backfill.
Canonical QC create/update admission may persist an exact ProductionEntry only
when Product, plan, organization, and immutable IPM snapshots match through
the persisted ProductionEntry → ProductionPlan chain. Legacy and unlinked
records remain unattributed. The read-only projection is organization-scoped
by the exact linked execution, exposes QC lifecycle and descriptive quantities,
and labels incomplete historical snapshot chains without deriving yield,
defect, scrap, disposition, or production-quality metrics.

**Consequences**

QCPlans/QCEntries remain inspection and quality-decision owners; ProductionEntries
and ProductionPlans remain execution/planning authorities. Existing direct
legacy QC writers remain unlinked. No route, report, export, dashboard, widget,
permission, Core, or IPM-041 work is introduced. Disposable migration,
transaction, concurrency, and authenticated-path qualification remains blocked
until valid owner-controlled `OH_IPM_*` attestation.

**Evidence**

`docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`;
`apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php`;
`apps/Manufacturing/modules/QCEntries/Tests/probe_ipm040_contract.php`.

### 2026-12-02 — IPM-039 QC traceability assessment
**Status:** Proposed

**Context**

Existing QC plans and entries contain inspection quantities, workflow state,
Product references, and optional planning references, but the repository does
not demonstrate organization-scoped QC visibility or exact QC-entry-to-
ProductionEntry traceability. Product/date and plan aggregates cannot support
IPM quality metrics without attribution or semantic inference.

**Decision**

Keep QCPlans/QCEntries as the inspection planning and quality-decision owners.
Do not infer organization, lot/batch, mold/revision, defect, measurement,
disposition, scrap, corrective-action, yield, or quality-rate semantics. The
next eligible work is an owner-approved, read-only, organization-admitted
traceability projection that reuses existing QC workflow/audit authorities and
preserves legacy-unattributed and incomplete states.

**Consequences**

No schema, route, permission, workflow, report/export, dashboard, or database
implementation is approved by this assessment. QC-ORG-01 through QC-EXPORT-09
must be resolved before implementation or qualification. ProductionEntries
remains the recorded-execution authority and QC failure quantities remain
distinct from production rejection or scrap.

**Evidence**

`docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`;
`QCEntries/migrations/001_qc_entries.sql`;
`QCPlans/migrations/001_qc_plans.sql`;
`QCEntries/Services/QcLeaderDashboardService.php`.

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
