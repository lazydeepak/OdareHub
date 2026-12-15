# Manufacturing/ProductionEntries — Decisions

## Decision Log

### 2026-12-16 — Explicit administrative lifecycle actions (OH-MFG-LIFECYCLE-USABILITY-01, DEV)

**Status:** Accepted and implemented.

The edit surface gains a lifecycle panel (current state, guard-permitted
transitions only as Open entry / Post entry / Cancel entry with
confirmation, Activity Timeline presented before the controls) backed
by a lifecycle-only mode of the existing update transaction. The
action accepts only id + expected/target states (canonical ID,
recognized states, route CSRF + app access); inside the shared
transaction it compares expected vs locked state (stale rejection),
resolves permitted transitions from the locked state via the registered
guard, rechecks the terminal-state edit policy, and derives every
unrelated field verbatim from the locked row — no unlocked snapshot is
ever replayed, so concurrent field edits cannot be clobbered by a
status-only act. Ordinary edit delegates to the same executor in
full-field mode; exactly one transaction/EntityStore implementation
serves both. Authority is unchanged (administrative app access +
linked-organization membership, existing transitions, no new keys, no
confined surface); QC evidence remains independent and posting implies
neither QC approval nor dispatch readiness.

**Evidence:** `probe_entry_lifecycle_action.php` (**32/32**); entry
lifecycle **22/22**, update integrity **33/33**, delete integrity
**24/24**, disposition **64/64**, IPM-042 **57/57**, shift report
**79/79**, organization selection **39/39**; architecture gates PASS.
Concurrent database behavior remains deferred qualification.

### 2026-12-16 — Monitoring organization-selection contract (OH-MFG-ORG-SELECTION-01, DEV)

**Status:** Accepted and implemented.

Overview report, shift report, and entries index now share one
owner-local admission helper (`resolveMonitoringAdmission`):
strict `OrganizationSelectionInput` parsing, eligible-organization
enumeration, single-organization auto-selection (membership still
proven independently via `resolveMonitoringContext`), and fail-closed
malformed/unavailable evidence. Explicit invalid or denied selections
never fall back to auto-selection. The entries index deliberately does
**not** auto-select: its absent-selection legacy branch (all unlinked
entries, `production_plan_id IS NULL`) is preserved as an explicit
selector option, and invalid/denied selections still fail closed.
Navigation (overview→shift, shift→overview, index export, plan-filter
reset) carries `organization_id` only when an organization was
admitted; no zero-identifier links are generated, and export is not
offered without admitted context. No authority, visibility, or
legacy-branch semantics changed.

**Evidence:** `probe_org_selection.php` (**39/39**); IPM-038 **38/38**,
execution navigation **46/46**, IPM-042 **57/57**, shift report
**79/79**, organization input **105/105**; architecture gates PASS.
Browser/database qualification remains deferred.

### 2026-12-15 — Administrative deletion transaction integrity (OH-MFG-ENTRY-DELETE-INTEGRITY-01)

**Status:** Accepted and implemented (technical integrity only).

`delete()` now mirrors the corrected update pattern: preliminary read
targets only the plan lock; one transaction always (ledger table or
not); plan→entry `FOR UPDATE`; locked existence/relationship verified;
`authorizeLinkedEntry()` revalidated on the locked row; the established
disposition restriction (FK ON DELETE RESTRICT) is refused explicitly
under lock; ledger removal and balance recalculation, service deletion,
in-transaction gone-verification (service result **and** absent row),
and lifecycle audit (`ok`-checked) precede a checked commit; coverage
and handoff run independently post-commit with pending-sync warnings.
Locking serializes against QC recording admission (same entry lock);
the legacy confined dispatch INSERT does not lock equivalently and
remains a documented residual. No QC/Dispatch tables are queried by
this controller (IPM-042 boundary preserved).

**Explicitly not decided here:** permanent retention policy for
Posted entries and for exact QC/Dispatch dependents remains an open
business decision. No new prohibition, cascade, reference clearing, or
evidence rewrite was introduced; today's effective dependent behavior
is preserved inside the coherent transaction without being endorsed.
Posted-entry deletability likewise remains undecided (no status gate
was invented from edit policy).

**Evidence:** `probe_entry_delete_integrity.php` (**24/24**); update
integrity **33/33**, lifecycle **22/22**, disposition contract
**64/64**, IPM-038 **38/38**, IPM-042 **57/57**, dispatch continuity
**48/48**, handoff continuity **27/27**; architecture gates PASS.
Database rollback/concurrency behavior remains deferred qualification.

### 2026-12-15 — Shift report targeted closeout (OH-MFG-SHIFT-REPORT-01 findings A–D)

**Status:** Accepted and implemented.

- **A (population):** `production_entries` has no FK to `products`
  (migration 001: plain indexed INT), so missing-Product entries are
  possible evidence. Retrieval now LEFT JOINs Products; a missing
  Product record classifies the row `inconsistent` with attributes
  withheld instead of disappearing from counts/coverage.
- **B (consistency):** quantity triples are validated against the
  established produced−rejected=good contract (rejected ≤ produced;
  negatives/over-scale already rejected by cent parsing).
  Contradictory triples make both recorded and Posted totals
  unavailable. Inconsistent-linkage rows never contribute to Product
  summaries; their descriptive quantities remain in entry rows only.
- **C (authorization):** verified — the declared permission
  `app.manufacturing.access` is enforced by `Auth::requireAppAccess(
  'manufacturing')` (assigned-apps/platform-admin contract) on report,
  export, and print routes independently, plus the active-report
  contribution and membership context. That is the complete established
  contract (the existing overview report uses the identical gate); no
  redundant mechanism added.
- **D (disclosure):** machine attributes use the established global
  machine catalog (same join class as index/monitoring reads);
  Product/plan attributes flow only through the parity-gated display
  fields in screen, CSV, and print — raw joined attributes are never
  rendered for inconsistent rows.

**Evidence:** `probe_shift_report.php` (**79/79**); IPM-038 **38/38**,
IPM-042 **57/57**, lifecycle **22/22**, update integrity **33/33**,
disposition contract **64/64**; architecture gates PASS.

### 2026-12-15 — Date-and-shift production report (OH-MFG-SHIFT-REPORT-01)

**Status:** Accepted and implemented (source level; runtime qualification deferred).

The existing IPM-038 overview report remains the plan-target surface; a
distinct entry-grain shift report now extends the same ProductionEntries
report contribution. Admission reuses the established contract on every
surface independently: Manufacturing app access, active
`manufacturing.production_entries.overview` contribution (verified:
`findActiveReport()` enforces installed/active lifecycle only, so routes
also establish app access explicitly), strict organization selection,
and proven membership context before any retrieval or CSV headers.
Population is persisted-organization entries for one production_date;
linkage is classified exact only with plan existence plus
entry/plan/Product organization parity, unlinked organization-owned
entries remain distinct, and contradictory evidence is inconsistent
(never downgraded, related attributes withheld). Recorded quantities
(Draft/Open/Posted) and Posted quantities are reported separately at
Product grain with exact cent arithmetic; Cancelled and unrecognized
states are counted but contribute no quantities; incomplete evidence
makes affected totals unavailable. Retrieval is bounded (2,000 rows):
overflow yields an explicit incomplete-coverage state with no partial
aggregates, preview (200) is separate from completeness, and CSV/print
share the screen dataset. No cross-Product totals, OEE, or machine
utilization claims; presence indicators replace free-text notes.

**Evidence:** `probe_shift_report.php` (**70/70**); shift vocabulary
**15/15**, IPM-038 **38/38**, IPM-042 **57/57**, lifecycle **22/22**,
update integrity **33/33**; architecture gates PASS. Authenticated
browser, print-layout, and database qualification remain deferred.

### 2026-12-15 — Administrative update transaction integrity (OH-MFG-ENTRY-UPDATE-INTEGRITY-01)

**Status:** Accepted and implemented.

The existing administrative ProductionEntry update is now transactionally
coherent without any change to its authority, lifecycle vocabulary, or
ledger semantics: a preliminary unlocked read identifies only the lock
target; inside one transaction the plan row (when linked) then the entry
row lock `FOR UPDATE`, the locked entry's plan relationship is verified
against the lock target, and authorization, immutable-reference,
quantity, and execution-detail validation all re-run against locked
evidence (the locked row is also EntityStore's `$original`, so policy and
workflow guards see authoritative state). The service update, ledger
delete/rebuild (including balance recalculation when a positive
contribution is removed or the Product changes), after-state
verification, and lifecycle audit share that transaction; begin/commit
results are checked, rollback is attempted only while the transaction is
open, and EntityStore's unconditional-true result is never trusted —
the persisted after-state is verified with normalization-tolerant
comparisons. Audit schema initialization remains outside the transaction
(statically guarded; membership resolution in this path is read-only
SELECT evidence, and hooks/validator are pure, so no DDL/implicit commit
participates). Coverage and handoff synchronization run independently
after a confirmed commit and report failures as pending sync.

**Evidence:** `probe_entry_update_integrity.php` (**33/33** — behavioral
after-state verification incl. unchanged updates and immutable-reference
rejection; single-transaction/lock-order/post-commit contracts);
entry lifecycle **22/22**, disposition contract **64/64**, operator
recording **56/56**, QC recording **45/45**; architecture gates PASS.
Database rollback/concurrency behavior remains deferred qualification.
The pending Owner posting-authority decision is unchanged; Core's
EntityStore double-write remains recorded debt outside this assignment.

### 2026-12-15 — Disposition admission completion (OH-MFG-DISPOSITION-CONTINUITY-01 correction)

**Status:** Accepted and implemented.

Plan-level admission (exact plan parity + planned/actual machine assignment),
fail-closed aggregate handling, true recent-preview querying, and preview QC
stripping were already delivered in `b1135b8`; this bounded completion adds
the remaining facade boundary: an optional QC reference now requires
independent `qc_entries.leader.view` authorization before linkage is even
attempted, distinct from disposition capability. Recording without a QC
reference remains available to otherwise eligible actors. No approval
prerequisite was introduced.

**Evidence:** `probe_disposition_continuity.php` (facade authorization contracts).

### 2026-12-15 — Confined disposition continuity through the authoritative operation (OH-MFG-DISPOSITION-CONTINUITY-01)

**Status:** Accepted and implemented.

**Context**
Disposition recording existed only administratively, although the service
already provided append-only organization-admitted evidence with a dedicated
capability (`manufacturing.disposition.record`), exact optional QC linkage,
and bounded quantity validation against recorded rejected quantity.

**Decision**
Confined leaders record dispositions through the unchanged
`ProductionDispositionService::record()` via a narrow locked-entry guard
(assignment scope + capability evaluated against the locked row inside its
transaction; administrative callers pass no guard and are unchanged). The
locked projection now carries Product/machine/plan identity, optional QC
references additionally enforce Product/Plan parity with the locked entry,
and `summarizeComplete()` provides authoritative grouped totals so summaries
never derive from the truncated 100-row preview (missing rejected quantity
is unavailable, never zero). The confined form presents remaining quantity,
category vocabulary, reason code, note, and only independently admitted
exact QC references; it creates no inventory movement, rework order, scrap
processing, or dispatch readiness.

**Evidence:** `ProductionDispositionService::{record,summarizeComplete}`,
`ProductionOperationService::recordOperatorDisposition`,
`probe_disposition_continuity.php` (**31/31**);
existing disposition contract probe **64/64**.

### Pending Owner decision — ProductionEntry posting authority (recorded 2026-12-15, OH-MFG-ENTRY-LIFECYCLE-01)

**Status:** Pending — no implementation taken.

Questions for the Owner: who may review and advance Draft entries; who may
post Open entries; should recording, review and posting be independently
assigned capabilities; should existing administrative access be reconciled
with that authority? Current evidence: administrative progression requires
only manufacturing app access + CSRF + linked-entry membership recheck, row
policy is status-only, and no dedicated posting permission exists (unlike
the disposition capability key). Planner–Worker recommendation on record is
explicit capability-based posting authority over extending the inherited
broad gate — recorded here as a recommendation, not a decision. Until
decided: no new permission keys, no confined status-mutation route, and the
transition-seam proposal in the OH-MFG-ENTRY-LIFECYCLE-01 delivery report
(non-atomic update+ledger sequence explicitly not accepted as final) stays
a proposal. Administrative lifecycle usability (below) is unaffected.

### 2026-12-15 — Administrative lifecycle interaction consumes the registered workflow (OH-MFG-ENTRY-LIFECYCLE-01)

**Status:** Accepted and implemented.

**Context**
Correction to the OH-MFG-EXECUTION-QC-01 assessment: server-side lifecycle
enforcement does exist — `ProductionEntryService::update()` →
`EntityStore::update()` → row policy (`ProductionEntryPolicies::canEdit`)
plus `EntityWorkflowGuard::validateTransition()` against the registered
definition (Draft→Open/Cancelled, Open→Posted/Cancelled, Posted/Cancelled
terminal; `field => status`). The free-text status input was therefore a
poor interaction mechanism, not an unrestricted mutation path.

**Decision**
The admin edit form now consumes that same registered definition directly:
`editForm()` passes policy editability and
`EntityWorkflowGuard::getAllowedTransitions()` results; the view renders the
current state plus only applicable next states in a select, and renders no
editable form for Posted/Cancelled records (localized locked notice).
Server-side guard, policy, linked-entry admission, ledger delete/reconstruct,
coverage, handoff and audit behavior in `update()` are unchanged. No second
workflow definition was introduced. The confined leader progression seam is
proposed in the OH-MFG-ENTRY-LIFECYCLE-01 delivery report and remains
unimplemented pending agreement on posting authority.

**Evidence**
`ProductionEntriesController::editForm`, `Views/edit.php`,
`modules/ProductionEntries/Tests/probe_entry_lifecycle.php` (**22/22**
against the actual guard and policy).

### 2026-12-15 — Entry-level scope on recorded-entry visibility (OH-MFG-ENTRY-LIFECYCLE-01 correction)

**Status:** Accepted and implemented.

Plan-level admission alone admitted every linked entry. Both recorded-entry
queries now also bind entry-level Product parity with the admitted plan and
the entry's actual machine within operator assignment scope (empty scope
keeps its unrestricted meaning), identically for preview rows and status
summary so excluded entries never contribute to Posted totals. Admission
denial is now distinguished from evidence retrieval failure, and the view
labels the 20-row preview against the complete status summary.

**Evidence:** `ProductionOperationService::operatorFocus` entry-scope
predicates, `probe_operator_recording.php` (**56/56**).

### 2026-12-15 — Recorded-entry visibility and linked QC evidence on the operator surface (OH-MFG-EXECUTION-QC-01)

**Status:** Accepted and implemented.

**Context**
Operators could record Draft output confined but could not see what they
had recorded, nor any linked QC evidence, without leaving the wrapper.

**Decision**
The operator production projection now returns a bounded recorded-entries
section for the exact selected plan — only when assignment scope admits the
plan **and** persisted-organization membership is resolved (neither alone
suffices; malformed/denied filters never fall back to an unfiltered list).
Entries are exact-plan exact-organization rows with explicit fields (no
snapshots/fingerprints), plus a per-status summary in which only Posted
good quantity is presented as achievement (incomplete Posted quantities
render unavailable, mirroring IPM-038A). QC evidence attaches per entry
only under the independent `qc_entries.leader.view` authorization via the
exact-link `QcTraceabilityService::entries()` projection, distinguishing
available / no-exact-link / unauthorized / read-model-unavailable states.
No confined exact-entry QC recording exists (the confined QC lane is
QC-plan contextual with `production_entry_id` unset), so no QC mutation
link was fabricated; that integration is recorded as a subsequent proposal.
Lifecycle finding: Draft→Posted progression today exists only as a free
status edit on the administrative entry form (app-access + CSRF + linked
membership recheck, no dedicated posting permission); no new posting
authority was introduced.

**Evidence**
`ProductionOperationService::operatorFocus` recorded-entries projection,
operator production view, `probe_operator_recording.php` (**50/50**).

### 2026-12-15 — Confined operator linked recording through the shared operation (OH-MFG-OPERATOR-RECORDING-01)

**Status:** Accepted and implemented.

**Context**
Operators could start/complete assigned plans inside `/u/*` but had no
confined way to record production output; the only recording path was the
administrative form (outside the operator wrapper).

**Decision**
The confined handler (`POST /u/{username}/production/plan/record`) invokes
the same `ProductionEntryRecordingService::recordLinkedEntry()` through
`ProductionOperationService::recordOperatorProductionEntry()`. Admission is
the intersection of both authority systems: assignment scope +
`can_mutate` (existing operator contract, re-evaluated by the locked-plan
guard inside the transaction) **and** persisted-organization membership
(existing resolver). Product derives from the locked plan, actual machine
is fixed to the planned machine for this increment, entry status is the
existing server-controlled `Draft` (no new posting authority; existing
ledger effects preserved verbatim), and submission identity/fingerprint/
replay semantics are shared with the administrative path. Rejected input
restores through the existing per-actor session lifecycle keyed to the same
plan; destinations never escape the operator wrapper. No operator
organization bypass was introduced, and presentation eligibility
(`can_record`) additionally requires membership + recordable-pin
completeness, with POST revalidation authoritative.

**Evidence**
`ProductionOperationService::{recordOperatorProductionEntry,recordingGuardDecision}`,
Shell `routes.php` record handler, operator production view,
`apps/Manufacturing/Tests/probe_operator_recording.php` (**37/37**).

### 2026-12-15 — One authoritative linked-recording operation (OH-MFG-OPERATOR-RECORDING-01, extraction)

**Status:** Accepted and implemented (behavior-preserving extraction).

**Context**
The linked-entry transaction, replay handling, ledger sync and post-commit
effects lived inside the administrative controller, making confined
operator reuse unsafe (admin redirects/session destinations) and duplication
the only alternative.

**Decision**
Extract only the linked branch into `ProductionEntryRecordingService::
recordLinkedEntry()` plus `resolvePlanReference()` (locked resolution) and
the ledger helpers, with identical transaction boundaries, messages,
fingerprinting and duplicate-retry semantics (retry transactions now always
terminate). The controller delegates resolution/ledger helpers and keeps
session feedback plus the untouched generic unlinked path. Outcomes are
structured (`created`/`replayed` with entry identity, actual ledger-posted
flag, coverage/post-commit error separation) so post-commit failures never
misrepresent a committed entry as nonexistent. IPM-037/038 probe assertions
were retargeted to the service source without weakening guarantees.

**Evidence**
`ProductionEntryRecordingService`, controller delegation, probes IPM-037
**53/53**, IPM-038 **38/38**, execution navigation **46/46**.

### 2026-12-15 — Explicit navigation establishes entry form context (OH-MFG-EXECUTION-NAV-01)

**Status:** Accepted and implemented.

**Context**
`addForm()` preferred session rejected-input over query parameters, so
following a recording link for Plan B after abandoning Plan A's rejected
attempt silently continued against Plan A, including its submission
identity.

**Decision**
Explicit query context wins through one pure resolver in
`ProductionEntryPlanReferenceService`: same plan preserves the feedback
loop unchanged; a different explicit plan drops all previous-attempt values
and the stale identity (a fresh identity is generated downstream and the
existing fingerprint binding in `create()` is untouched); malformed explicit
references surface a localized invalid-reference error and retain the raw
value so submission still fails closed through sanitization rather than
downgrading to generic unlinked creation; explicit zero drops only
plan-bound fields; organization switches drop organization-bound identity
and downstream resolution fails closed on mismatch. The index exact-plan
filter admits only when the persisted plan organization equals the admitted
membership organization, failing closed (`1=0`) otherwise. Recordable-plan
link visibility reuses the same service's completeness predicate; the
authoritative `buildReference` checks at resolve/submit time are unchanged.

**Evidence**
`ProductionEntryPlanReferenceService::{resolveFormContext,isRecordablePlan}`,
`ProductionEntriesController::{addForm,index}`,
`modules/ProductionEntries/Tests/probe_execution_navigation.php` (**40/40**).

### 2026-12-01 — IPM-037 planning reference integration
**Status:** Accepted — bounded implementation and second-pass review complete.

**Context**

ProductionEntries is the existing execution-record owner, but it has no plan,
organization, pinned revision, engineering snapshot, execution timing, or
explicit actual-resource fields. ProductionPlans approval is a planning
transition and is not an independently proven production-order release.

**Decision**

Reuse the existing ProductionEntries CRUD, workflow, ledger, audit, and routes.
For opt-in IPM-036 plans only, persist a nullable organization-scoped
`production_plan_id` plus immutable Product-compatible mold/revision identity,
planned-machine/quantity snapshots, contract marker, and exact engineering,
assumption, and calculation snapshots. Mark the relationship
`planning_reference` and admit only authorized `InProgress` plans. Record
optional start/finish/duration/setup/changeover/downtime/cycle and rejection
details through the same entry record; do not add operator/staff,
inventory/material, allocation, scheduling, telemetry, or release lifecycles.

Legacy entries remain nullable and retain existing behavior. IPM linked
entries cannot change their Product or historical plan/reference fields.
Planned-versus-recorded reporting sums only entries linked to the selected
plan; unlinked legacy entries are not attributed to an IPM plan.

**Consequences**

ProductionEntries can record multiple actual entries against one eligible plan
without duplicating execution persistence or double-counting IPM queue totals.
Actual machine, staff, material, and production-release semantics remain
explicitly bounded or unresolved. Disposable qualification remains blocked
without owner-controlled `OH_IPM_*` evidence.

**Evidence**

`docs/architecture/ipm/ipm-037-production-entry-integration-2026-12-01.md`;
database-free contract probe `49/49` after IPM-037A corrections.

### 2026-12-01 — IPM-037A execution integrity review
**Status:** PARTIAL — corrections accepted; qualification and broader monitoring
authority remain blocked.

The second pass confirmed the planning-reference boundary and corrected exact
IPM quantity preservation at EntityStore hooks, persisted-organization
reauthorization on linked edit/delete paths, isolated service loading,
organization parity in queue aggregation, and incomplete-actual reporting.
Focused coverage is **49/49** and the existing ProductionEntry integration
suite is **8 tests / 27 assertions**.

The review does not claim disposable, installed-database, transaction,
concurrency, authenticated HTTP, or browser evidence. Existing queue reads
remain Manufacturing app-authorized rather than independently
organization-scoped; duplicate submission/idempotency, cancelled-entry
achievement, deletion history, concurrent plan admission, and actual
staff/material/release semantics require owner decisions before IPM-038 target
monitoring.

Evidence:
`docs/architecture/ipm/ipm-037a-execution-integrity-review-2026-12-01.md`.

### 2026-12-01 — IPM-037B admission integrity and monitoring prerequisites
**Status:** PARTIAL — admission correction implemented; owner policy decisions
and disposable qualification remain pending.

The linked ProductionEntry create path now begins an existing database
transaction before IPM plan admission, locks the selected `production_plans`
row with `FOR UPDATE`, revalidates the existing organization/Product,
`InProgress`, identity, and snapshot contract under that lock, and commits the
entry plus existing ledger synchronization together. Failures roll back the
linked transaction. Legacy unlinked creation retains its prior transaction
path. This is a source-level race correction, not a database concurrency
qualification result.

The consolidated owner package records, without activating, the unresolved
authority for organization-scoped monitoring, duplicate submission identity,
cancellation/deletion history, effective achievement states, production
release, material/inventory, machine, and staff/attendance reporting. IPM-038
must not implement those policies until owner decisions and governed
qualification are complete.

Evidence: focused IPM-037 coverage **53/53**; package
`docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`.

### 2026-12-02 — IPM-038 bounded monitoring and submission identity
**Status:** Accepted — database-free implementation complete; disposable
qualification remains blocked.

**Decision**

Implement explicit identity only for new IPM-linked submissions. Normalize the
caller token, derive a server-side payload fingerprint, enforce replay/conflict
semantics inside the existing linked transaction, and retain a nullable
organization-scoped unique key so legacy and unlinked entries remain
compatible.

Use the existing authenticated organization resolver for IPM target monitoring.
Official achievement is Posted-only; incomplete Posted quantities remain
explicitly incomplete. Existing list, queue, report, and export surfaces are
extended in place. Without selected organization context, IPM-linked rows and
plans are excluded; legacy unlinked compatibility remains.

**Consequences**

The implementation does not establish production release, correction,
inventory/material, machine, staff, scheduling, procurement, reservation, or
cross-organization authority. Disposable transaction and concurrency behavior
still requires owner-attested qualification.

**Evidence**

`docs/architecture/ipm/ipm-038-production-monitoring-submission-identity-closeout-2026-12-02.md`;
IPM-038 probe **32/32**; IPM-037B probe **53/53**; architecture and deletion
gates pass.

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
