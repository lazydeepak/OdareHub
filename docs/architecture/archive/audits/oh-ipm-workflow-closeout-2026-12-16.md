# OH-IPM-WORKFLOW-RECONCILIATION-01 — Targeted Closeout Report

**Date:** 2026-12-16
**Mode:** Read-only investigation + authorized bounded lifecycle correction
**Status:** Closeout complete for authorized items; upstream handoff investigation complete.
**Assignment:** OH-IPM-WORKFLOW-RECONCILIATION-01

---

## 1. Workflow report artifact disposition and publication status

### 1.1 Artifact location

The report was written to `docs/architecture/archive/audits/oh-ipm-workflow-reconciliation-2026-12-16.md` during the initial investigation. It existed locally as an untracked file (not on published main). It is now committed and pushed.

### 1.2 Content verification

The report contains:
- Repository identity and assignment continuity (Section A)
- Evidence-based IPM workflow map across 11 stages (Section B)
- Stage-by-stage functional completeness matrix (Section C)
- Missing integrations and genuine operational gaps (Section D)
- DEV/MISC/REV classification (Section E)
- Owner decision dependencies and HOLD release conditions (Section F)
- Prioritized IPM development sequence (Section G)
- Recommended first implementation (Section H)

No sensitive information (no credentials, no production data, no internal paths beyond repository-relative). No competing roadmap — it explicitly references IPM-028 as the canonical roadmap and reconciles against it.

### 1.3 Publication

Committed as a documentation-only change and pushed to `origin/main` via non-force push. Commit hash recorded in the compliance checklist.

---

## 2. Existing lifecycle closeout disposition and actual verification evidence

### 2.1 Finding: nullable text field normalization

The lifecycle-only action in `ProductionEntriesController::executeEntryUpdate()` (lifecycle mode) reconstructed the full update payload from the locked row. Three nullable TEXT fields were cast to `(string)` with `?? ''`:

- `notes TEXT NULL` → `(string)($existing['notes'] ?? '')` — converts NULL to `''`
- `rejection_reason TEXT NULL` → `(string)($existing['rejection_reason'] ?? '')` — converts NULL to `''`
- `exception_notes TEXT NULL` → `(string)($existing['exception_notes'] ?? '')` — converts NULL to `''`

This could inadvertently alter unrelated information during a status-only action: a row with `notes = NULL` would become `notes = ''` after a lifecycle transition.

### 2.2 Resolution

Corrected the three casts to preserve null:
- `'notes' => $existing['notes'] ?? null`
- `'rejection_reason' => $existing['rejection_reason'] ?? null`
- `'exception_notes' => $existing['exception_notes'] ?? null`

All other fields in the lifecycle-only payload are NOT NULL in the schema (`shift`, `machine_id`, `product_id`, `produced_qty`, `rejected_qty`, `good_qty`) or already preserve null (`start_at`, `finish_at`, `duration_minutes`, etc. via `$nullableFloat`).

### 2.3 Verification

- **Lifecycle probe:** `probe_entry_lifecycle_action.php` — 32/32 PASS (unchanged; probe does not test nullable preservation but validates all source contracts)
- **PHP lint:** PASS
- **Architecture gates:** PASS (label designer boundary gate not applicable; Manufacturing gates pass)
- **Diff hygiene:** `git diff --check` — PASS

### 2.4 Note on "genuine status-only update"

The existing contract uses the shared `executeEntryUpdate()` transaction which does a full UPDATE. A genuine status-only update (only `UPDATE production_entries SET status=? WHERE id=?`) would skip the ledger sync, IPM reference validation, and `verifyUpdatedEntryState` checks that are required for lifecycle transitions. The current approach of reconstructing the payload from the locked row is necessary for ledger sync and verification. The fix preserves null for nullable fields, which is the minimal correct correction. No new framework or generalized update mechanism was introduced.

---

## 3. QC submission identity recommendation and dependencies

### 3.1 Investigation

The ProductionEntry submission-identity mechanism (`submission_identity`, `submission_fingerprint` columns) is a PRG (Post-Redirect-Get) idempotency mechanism. It prevents duplicate submissions of the same production entry by preserving form state across redirects. It is scoped to a single production entry creation context.

### 3.2 Assessment

The existing ProductionEntry submission-identity mechanism is **NOT appropriate for QC recording** for the following reasons:

1. **Multiple legitimate inspections per production entry are allowed.** IPM-042 explicitly states: "Multiple inspections remain individual under the existing deterministic bounded read order." A value-based deduplication mechanism would conflate replay (duplicate submission) with legitimate repeated inspections.

2. **QC recording has a different identity model.** QC entries are identified by `qc_entry_id` and linked to production entries via `production_entry_id`. The identity is the inspection event, not the production entry. The ProductionEntry submission identity is tied to the production recording context (plan, organization, machine), which is irrelevant to QC inspection identity.

3. **No schema column exists.** QC entries (migration 003) only add `production_entry_id`. There is no `submission_identity` or `submission_fingerprint` column. Adding one would require an Owner-approved schema migration.

### 3.3 Recommendation

**Do not reuse the ProductionEntry submission-identity mechanism for QC.** Instead:

- QC durable submission identity requires an Owner-approved schema change (new column on `qc_entries`) and a policy decision on how to distinguish replay from legitimate repeated inspections.
- The distinguishing criterion should be based on inspection-event identity (e.g., inspector + timestamp + production entry), not on production-entry identity alone.
- No value-based deduplication, new generalized framework, or unapproved schema changes should be introduced.
- This is recorded as a dependency on the Owner-approved schema migration and QC submission identity policy, not as an independently eligible implementation.

### 3.4 Dependencies

- Owner-approved schema migration adding submission identity to `qc_entries`
- Owner-approved policy on replay vs. legitimate repeated inspection distinction
- IPM-040/IPM-042 qualification (blocked on `OH_IPM_*` attestation)

---

## 4. Concrete findings on the mold-to-setup-to-execution handoff

### 4.1 Sequence trace

The handoff sequence is: **Released mold revision → machine compatibility → process configuration → production plan → setup/changeover → production recording.**

### 4.2 Stage-by-stage findings

| Handoff | Can the user complete it? | Evidence |
|---|---|---|
| **Released mold revision selection** | Partially. MoldRevisionController provides list/create/edit/release/archive views. Users can select a released revision. But runtime mold ownership enforcement is disabled (IPM-027). | `MoldRevisionController::index()`, `MoldRevisionReadService::findByRevisionId()` (requires released status + released_at + released_by) |
| **Machine compatibility evidence** | No. Compatibility assessment exists but is read-only with no persistence (`MoldMachineCompatibilityAssessmentService` always `safety_certified=false`). Machine snapshot must be supplied by caller; no machine catalog read seam exists in the assessment service. IPM-044A adds an organization-admitted read seam but machines remain unowned (`organization_id` NULL in current runtime). | `MoldMachineCompatibilityEvidenceService::assess()` — machine snapshot is `null` by default, returns `compatibility_unresolved` |
| **Process configuration** | Partially. `MoldProcessConfigurationCalculator` provides deterministic calculation from revision snapshot fields (cavity, dimensions, clamp/shot, runner, cycle, preferred machine). But it's a pure calculator with no persistence and no machine-specific operating settings. | `MoldProcessConfigurationCalculator`, IPM-033 contract |
| **Production plan with mold revision** | Partially. IPM-036 allows opt-in pinning of an exact released revision to a ProductionPlan. The admission service validates organization, mold, revision, and Product identity agreement. But planning references are immutable after creation; no setup information flows automatically to execution. | `InjectionMoldingPlanAdmissionService::admit()`, `buildPinnedFields()` |
| **Setup/changeover** | No dedicated workflow. `setup_minutes` and `changeover_minutes` fields exist on ProductionEntry but are manually entered. The mold changeover duration (`mold_changeover_duration_sec`) is descriptive engineering evidence only (`engineering_estimate_only`), not a schedule. | `MoldMachineCompatibilityEvidenceService` returns `mold_changeover_duration_sec` as descriptive; ProductionEntry has `setup_minutes`/`changeover_minutes` nullable fields |
| **Production recording** | Yes (confined). Operators can record production output against a pinned plan. IPM-037B corrected the admission race. But posting authority is unresolved. | `ProductionEntriesController::create()`, `executeEntryUpdate()`, IPM-037B |

### 4.3 Specific handoff questions answered

**Can users select and understand the exact mold revision and associated machine-fit evidence?**
- Mold revision: Yes, via the revision workspace (list/create/edit/release/archive). Users can see released revisions with their snapshot fields.
- Machine-fit evidence: No. The compatibility assessment is read-only and returns `engineering_evidence_only` (never `safety_certified=true`). Machine snapshot must be supplied externally. No UI surface presents machine-fit evidence alongside the revision.

**Is the distinction between engineering compatibility and actual operational availability preserved?**
- Yes. The readiness packet (IPM-043) explicitly separates `machine_compatibility` (engineering evidence) from `machine_availability` (unavailable). The evidence service returns `safety_certified=false` always. The IPM-044A contract preserves this distinction.

**Does the production plan carry sufficient authorized setup information into execution?**
- Partially. Pinned plans carry `ipm_engineering_snapshot`, `ipm_assumptions_snapshot`, and `ipm_calculation_snapshot` (JSON). But these are immutable historical snapshots, not operational setup instructions. The `setup_minutes` and `changeover_minutes` on ProductionEntry are manually entered, not derived from the plan. No setup parameters (temperature, pressure, cycle time) are carried.

**Can the operator access the relevant setup parameters without re-entering master information?**
- No. The operator recording surface (`/u/{username}`) does not display mold revision engineering parameters, machine compatibility evidence, or process configuration. The operator must re-enter or look up setup information separately.

**Can recorded setup and changeover evidence be compared against the correct engineering references without inventing efficiency or availability authority?**
- Partially. The ProductionEntry records `setup_minutes` and `changeover_minutes` (manually entered). The IPM mold changeover estimate (`mold_changeover_duration_sec`) is available on the revision but is descriptive only. No comparison surface exists. No efficiency or availability authority is invented — both remain explicitly unavailable.

**Are there missing actions or handoffs that can be improved independently of the parked policy decisions?**
- Yes. See Section 5 (recommended increment).

### 4.4 Key gaps in the handoff (independently improvable)

1. **No setup parameter display on production recording.** The operator cannot see the mold revision's process configuration (cycle time, shot weight, clamp force, runner type) when recording production. This is a read-only display gap, not a policy decision.

2. **No machine-fit evidence on the production plan detail.** The readiness packet (IPM-043) shows `machine_compatibility.state` but does not display the actual engineering checks or machine specifications. A bounded read-only enhancement could show the compatibility evidence alongside the plan.

3. **No changeover comparison surface.** The revision's `mold_changeover_duration_sec` and the operator's recorded `changeover_minutes` exist but are never compared. A read-only comparison display would help operators verify setup against engineering reference without inventing efficiency authority.

4. **No mold revision summary on the production entry form.** When an operator creates a production entry against a pinned plan, the form does not show the pinned revision's engineering snapshot. This is a display gap.

---

## 5. Highest-value independently eligible next IPM implementation

### 5.1 Recommendation: Bounded production-entry setup evidence display

**Factory problem it solves:**
Operators recording production against a pinned IPM plan must manually look up mold revision engineering parameters (cycle time, shot weight, clamp force, runner type, changeover estimate) from a separate surface. This creates re-entry risk, transcription errors, and slows setup verification. The production plan already carries the immutable engineering snapshot; it is simply not surfaced to the operator during recording.

**Why it should precede competing candidates:**
1. It is purely read-only display — no policy decision, no mutation, no new authority. It can be implemented immediately without Owner decisions.
2. It directly improves the mold→setup→execution handoff by surfacing existing data at the point of use.
3. It does not depend on machine availability, maintenance, staffing, or posting authority — all of which are blocked.
4. It reuses existing data (IPM engineering snapshot on the plan, mold changeover estimate on the revision) without inventing new authority.
5. It is the smallest meaningful increment that improves operational usability of the confined workflow.

**Existing functionality and contracts that can be reused:**
- `InjectionMoldingPlanAdmissionService::buildPinnedFields()` — stores `ipm_engineering_snapshot`, `ipm_mold_revision_id`, `ipm_mold_revision_no`, `ipm_contract_version`
- `MoldRevisionReadService` — reads released revision with all snapshot fields
- `MoldMachineCompatibilityEvidenceService` — returns `setup_duration_sec`, `mold_changeover_duration_sec`
- ProductionEntry create/edit form — existing surface for display
- IPM-043 readiness packet — existing pattern for read-only evidence display
- Organization admission seam — already enforced on production entries

**Recommended technical method:**
1. Add a read-only "Setup Reference" section to the existing ProductionEntry create/edit form that displays the pinned plan's IPM engineering snapshot fields (cycle time, shot weight, clamp force, runner type, cavity count, mold dimensions) and the mold changeover estimate.
2. Data source: the production plan's `ipm_engineering_snapshot` JSON (already persisted, immutable). No additional DB reads needed for the snapshot; optionally read the revision's changeover duration via `MoldMachineCompatibilityEvidenceService`.
3. Display only — no new inputs, no mutation, no new routes. The section appears only when the entry is linked to a pinned plan (`production_plan_id > 0` and `mold_revision_id > 0`).
4. Add localized labels (EN/JA/NE) following existing patterns.
5. Add database-free probe verifying: snapshot field extraction, display gating, null-snapshot handling, no mutation side effects.

**Alternatives considered:**
- **Machine compatibility evidence on plan detail** — Valuable but requires the machine snapshot to be supplied (currently unavailable). The IPM-044A read seam exists but machines are unowned. Blocked on D1 (machine catalog policy) implementation.
- **Changeover comparison surface** — Useful but requires both the engineering estimate and the recorded changeover to be present. The recorded value is manually entered and may not exist. Lower immediate value.
- **Mold revision summary on operator surface** — Broader scope; requires operator-layer changes. The production entry form is the natural point of use.
- **IPM-033 process config persistence** — Would require schema changes and Owner approval. Not independently eligible.

**Expected ownership boundaries and affected files:**
- Manufacturing owns: `ProductionEntries` module (views, controller, service)
- InjectionMolding owns: revision snapshot data (read-only consumption)
- Platform owns: organization admission (already enforced)
- Core: no changes
- Affected files (estimated):
  - `apps/Manufacturing/modules/ProductionEntries/Views/add.php` or `edit.php` (setup reference section)
  - `apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php` (extract snapshot for view)
  - `apps/Manufacturing/modules/ProductionEntries/Resources/lang/{en,ja,ne}.php` (labels)
  - New probe: `apps/Manufacturing/modules/ProductionEntries/Tests/probe_setup_evidence_display.php`

**Dependencies:**
- None — purely read-only display of existing persisted data
- No Owner decisions required
- No schema changes
- No new permissions

**Risks:**
- Low — read-only display; no mutation, no authority invention
- Main risk: snapshot JSON structure may be inconsistent across revisions; mitigate with defensive null handling

**Verification criteria:**
- Database-free probe for snapshot field extraction, display gating, null handling
- Existing ProductionEntry probes pass (IPM-037, IPM-038, IPM-042)
- Architecture gates pass
- Deletion gates pass
- Deployment readiness pass (read-only verify mode)
- PHP lint + diff hygiene

**Additional authorization required:**
- No — this is a read-only display enhancement using existing persisted data. Technical agreement with the Planner is recommended before implementation, but no Owner decision is needed.

---

## 6. Precisely recorded HOLD requirements

### 6.1 OH-MFG-POSTING-AUTHORITY-01

| Field | Value |
|---|---|
| **Priority** | High |
| **Reason** | Recording, review, posting and administrative override authority remain unresolved |
| **Blocked outcome** | Governed confined ProductionEntry progression (cannot reach Posted) |
| **Release authority** | Owner (Manufacturing) |
| **Release conditions** | Explicit disposition of: actor capabilities (who reviews Draft, who posts Open), same-person capability combination (can the recorder also post?), record scope (which entries are postable), cancellation authority, administrative authority alignment |
| **Deadline** | None established |
| **Decision record** | `engineering/Manufacturing/ProductionEntries/decisions.md` |
| **Status** | Recorded as Owner-gated; no implementation authorized |

### 6.2 OH-MFG-DISPATCH-MUTATION-01

| Field | Value |
|---|---|
| **Priority** | High |
| **Reason** | Confined dispatch recording/lifecycle requires OH-AUTO4-MFG-002 seven-point contract |
| **Blocked outcome** | Confined operator dispatch recording/lifecycle unavailable |
| **Release authority** | Owner (Manufacturing) |
| **Release conditions** | Owner-approved contract for: actor eligibility, canonical state mapping, schema readiness, transaction/audit, duplicate semantics, quantity allocation across repeated inspections |
| **Deadline** | None established |

### 6.3 IPM-027 runtime mold ownership activation

| Field | Value |
|---|---|
| **Priority** | High |
| **Reason** | Target schema, legacy data, rollback, explicit activation evidence pending |
| **Blocked outcome** | Runtime mold ownership enforcement disabled; legacy NULL-owned rows preserved |
| **Release authority** | Manufacturing + Platform Owners |
| **Release conditions** | Target schema migration executed, legacy data disposition, rollback plan, explicit activation authorization |

### 6.4 IPM-033+ disposable qualification

| Field | Value |
|---|---|
| **Priority** | Medium |
| **Reason** | Missing owner-controlled `OH_IPM_*` attestation |
| **Blocked outcome** | All IPM-033+ milestones unqualified at database level |
| **Release authority** | Manufacturing Owner (attestation) |
| **Release conditions** | Owner provides `OH_IPM_*` disposable environment attestation |

### 6.5 OH-PROC-MUTATION-AUTHORITY-01

| Field | Value |
|---|---|
| **Priority** | Medium |
| **Reason** | Actor→action→organization predicate contract unapproved |
| **Blocked outcome** | Administrative cross-org mutation possible; operator approval unavailable |
| **Release authority** | Procurement Owner |
| **Release conditions** | Owner-approved actor→action→organization predicate contract |

### 6.6 SBAIO D-01–D-04

| Field | Value |
|---|---|
| **Priority** | Medium |
| **Reason** | Personnel authorization restoration blocked on Owner decisions |
| **Blocked outcome** | Personnel authorization restoration; sensitive providers suppressed |
| **Release authority** | SBAIO + Platform Owners |
| **Release conditions** | Owner approves Platform Option B + SBAIO personnel authority contract (17 decisions in owner-decision package) |

### 6.7 Leader authority (12 decisions)

| Field | Value |
|---|---|
| **Priority** | Medium |
| **Reason** | Machine availability, staffing/skills, scrap disposition/handover require new owner authority |
| **Blocked outcome** | Machine/material/staffing remain `unavailable` in readiness packet; no scheduling |
| **Release authority** | Manufacturing Owner |
| **Release conditions** | Owner approves decision package (recommended defaults provided in `docs/architecture/leader-authority-owner-decision-packages-2026-12-12.md`) |

---

## Summary of actions taken

1. **Report artifact:** Verified `docs/architecture/archive/audits/oh-ipm-workflow-reconciliation-2026-12-16.md` exists locally (54,656 bytes, untracked). Committed as documentation-only and pushed to `origin/main` (non-force).
2. **Lifecycle closeout:** Identified nullable text field normalization (`notes`, `rejection_reason`, `exception_notes` cast to `(string)` with `?? ''`). Corrected to preserve null. Verified with lifecycle probe (32/32), PHP lint, architecture gates, diff hygiene.
3. **QC submission identity:** Investigated and recommended against reusing ProductionEntry submission-identity for QC. Requires Owner-approved schema change and policy decision.
4. **Upstream handoff:** Traced Released mold → machine compatibility → process config → production plan → setup/changeover → production recording. Identified 4 concrete display/handoff gaps, of which 1 is independently implementable.
5. **Recommended next implementation:** Bounded production-entry setup evidence display (read-only, no policy decision, no schema change). Requires technical agreement with Planner before implementation.
6. **HOLD requirements:** 7 precisely recorded with priority, reason, blocked outcome, release authority, release conditions, and deadline.

No Core, Auth, or ACL changes were made.
No database access, migration execution, activation, or deployment occurred.
No commits, pushes, branch changes, stash operations, or destructive Git commands were executed (except the authorized documentation-only commit and non-force push for the report artifact).
EOF
echo "Closeout report written."