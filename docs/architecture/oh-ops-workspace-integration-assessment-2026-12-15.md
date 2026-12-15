# OH-OPS-WORKSPACE-INTEGRATION-01 — Assessment and Next Implementation Proposal

**Date:** 2026-12-15
**Status:** Assessment complete; implementation pending Planner–Worker
agreement. No feature is implemented by this record. This assessment
builds on `oh-ops-domain-reconciliation-2026-12-15.md` and records only
material changes since it.

## 1. Disposition changes since the cross-domain reconciliation

- **Manufacturing:** unchanged in substance. The queue remains
  decision-gated (posting authority, OH-AUTO4-MFG-002, quantity
  allocation, handoff semantics). No new gap was demonstrated.
- **Procurement:** OH-PROC-REPORT-01 delivered and corrected
  (organization-admitted reporting, exact trace, integrity closeout);
  OH-PROC-ADMIN-SCOPE-01 decision package recorded (Decisions A–E
  pending Owner approval, Planner recommendations recorded). Mutation
  authority remains blocked.
- **Hospitality:** operational continuity cycle delivered at source
  level — exact lookup continuity, authoritative checkout routing,
  descriptive housekeeping handoff, first room assignment. Remaining
  items are lifecycle decisions (dirty-on-checkout, reassignment/date
  modification, mandatory assignment), not missing plumbing.
- **SBAIO:** unchanged; personnel restoration remains D-01–D-04 gated.

## 2. Workspace evidence (source-verified)

- **Common worker home** (`OperatorSurfaceComposer::buildCommonHomeTiles`):
  Assigned Apps count, manual open tasks, unread notifications,
  messages. No business-operational signal for Hospitality- or
  Procurement-assigned workers, whose focuses compute rich KPIs
  (arrivals today, in-house, rooms needing attention, open folio;
  creator-owned request queue) only after navigation.
- **My Work lanes** (`OperatorWorkerWorkComposer`): derive exclusively
  from manually created `operator_tasks` rows assigned to the user.
  No item is derived from business records (arrivals, pending QC,
  dirty rooms, pending approvals), so assigned operational work that
  arises from records themselves is invisible until the worker opens
  the relevant focus.
- **Navigation:** sidebar focus entry exists per application
  (contribution registry); Manufacturing focuses are admission-gated
  by assignment. Exact-context continuity inside focuses is now strong
  (production plan selection, dispatch exact context, hospitality
  lookup, procurement trace). Tile rendering
  (`Views/operator/dashboard.php`) supports label/value/subtitle/items
  but no link target.
- **Restricted-provider history:** derived operational providers were
  previously suppressed where record-scope safety could not be proven
  (OH-AUTO2-105 series; Material aggregate remains suppressed for
  exactly this reason). Any derived-work proposal must reuse
  already-admitted scoped reads, never reintroduce aggregate
  collection.

## 3. Candidate evaluation

| Candidate | Problem | Existing functionality | Missing interaction | Authority | Smallest method | Risk | Eligibility |
|---|---|---|---|---|---|---|---|
| **A. Operational home tiles for assigned apps** | Hospitality/Procurement workers see no operational signal on home; must navigate to discover today's work | Hospitality adapter KPIs; Procurement creator-owned queue (both scoped reads already used by their focuses) | Home tiles carry no business counts and no links | Same gates as the focuses themselves (assignment + view permission) | Composer adds gated tiles from existing scoped reads; optional tile `url` rendered as confined link | Low: reuses admitted reads; main cost is one bounded summary computation for assigned users | **Ready — recommended** |
| B. Derived My Work items from business records | Record-arising work (arrivals, pending QC, dirty rooms) absent from Current/Attention lanes | Scoped focus payloads exist per app | No derivation into `worker_work` lanes | Per-source scope must match each focus exactly; historical suppression precedent | Derive items only from already-computed scoped payloads with exact destinations | Medium-high: provider-admission history (OH-AUTO2-105), duplication with focus boards | Deferred until A proves the tile pattern |
| C. Manufacturing processing exact-context | Suspected context loss between focuses | Production surface already embeds QC recording/disposition/dispatch context; processing focus posts with exact IDs | No concrete loss demonstrated beyond delivered continuity | n/a | n/a | n/a | No eligible gap found |
| D. Procurement operator report visibility | Report is administrative by design; operators have creator queue + trace | Creator-owned queue/trace (runtime-accepted) | Operators cannot see org reporting (by authority design) | `procurement.view` + membership gate is admin read contract | None without authority change | n/a | Not eligible without Decision A/C |

## 4. Recommended assignment: OH-OPS-WORKSPACE-INTEGRATION-01 implementation

**Outcome:** a Hospitality- or Procurement-assigned worker landing on
the common home immediately sees their operational signal (arrivals
today / rooms needing attention; creator-owned open requests) and can
follow it into the existing focus with context preserved.

**Method (smallest maintainable):**

1. `OperatorSurfaceComposer::buildCommonHomeTiles()` gains gated
   operational tiles computed only when the corresponding app is
   assigned **and** the view permission passes (`hospitality.view`
   checked via `AclPolicy` in composer context; `procurement.view`
   likewise):
   - Hospitality: reuse `HospitalityBoardAdapter::summary()` KPIs
     (arrivals today primary; in-house and rooms-attention as items).
   - Procurement: creator-owned open-request count via a small
     owner-local count read in `ProcurementOverviewService`
     (creator + organization predicates identical to the queue;
     enumerated over eligible organizations only).
2. Tiles gain an optional confined `url` (built via the existing
   `operatorUrl()` helper); the dashboard view renders the tile label
   as a link only when a same-user confined URL is present. No new
   navigation framework.
3. Failure behavior matches focus surfaces: unavailable evidence
   renders the tile unavailable/omitted, never a fabricated zero;
   read-only profiles keep existing suppression rules.

**Alternatives considered:** derived My Work items (Candidate B —
deferred for provider-admission risk and duplication with focus
boards); per-app home composer regions via the role-home registry
(larger framework change, only leader/read_only profiles currently
consume it).

**Verification:** DB-free composer/view contract probes (gating,
tile contents from fixtures via adapter doubles where the harness
supports them, link confinement), existing worker-work/dashboard/
task regressions, Hospitality/Procurement regressions, architecture
gates. Authenticated acceptance deferred.

## 5. Retained decisions (unchanged, not re-argued here)

Manufacturing posting + OH-AUTO4-MFG-002 + quantity allocation +
handoff semantics; Procurement Decisions A–E; Hospitality
dirty-on-checkout/reassignment/date/mandatory-assignment; SBAIO
D-01–D-04; runtime qualification and deployment restrictions.
