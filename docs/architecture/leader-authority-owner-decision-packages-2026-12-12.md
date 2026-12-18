# Leader Authority Owner Decision Packages

**Date:** 2026-12-12
**Status:** **DECISIONS APPROVED 2026-12-12 — implemented at source level with
database-free probes. Operational qualification remains blocked on
owner-controlled `OH_IPM_*` attestation.**
**Context:** `docs/architecture/archive/audits/leader-experience-dependency-reconciliation-2026-12-12.md`
**Owner record:** `engineering/Manufacturing/decisions.md`

Three leader-experience gaps remain blocked on authority that does not exist in
the repository. This document presents each decision with verified evidence,
options, and a recommended default. Only the owner can approve them.

No code, schema, migration, database, route, permission, UI, or runtime
activation is changed by this document.

---

## 1. Verified baseline

| Fact | Evidence |
|---|---|
| Machine catalog has no controlled operational state; `status` is free-form `VARCHAR(50)` defaulting to `Available`, `is_active` is a catalog flag | `modules/Machines/migrations/001_machines.sql` |
| Machine specifications exist (clamp, shot, platen, mold-height window) | `modules/Machines/migrations/002_machine_specs.sql` |
| Organization ownership columns for machines/maps are committed but unexecuted | `003_machine_organization_ownership.sql`, `002_part_machine_map_organization_ownership.sql` |
| No machine downtime, maintenance, or intervention table exists | repository search finds only mold/tooling maintenance and ledger maintenance |
| Production entries record a free-text `shift` plus `start_at`/`finish_at` | `modules/ProductionEntries/migrations/001_production_entries.sql`, `002_ipm037_plan_references_and_actuals.sql` |
| A generic ownership handoff ledger exists | `plugins/Base/migrations/003_handoff_tracking.sql` (`entity_type`, `entity_id`, `stage`, `owner_role`, `owner_user_id`, `entered_stage_at`, `escalation_*`) |
| Organization membership is the sanctioned identity source | `org_user_memberships`, `OrganizationMembershipContext` |
| No skills, certification, roster, scrap, rework, or disposition source exists | repository search finds none in Manufacturing |

The disposable database remains unavailable, so any schema proposal below is
committed as migration files only until `OH_IPM_*` attestation exists.

---

## 2. Package A — Machine availability and maintenance

### A1. Controlled operational state

**Question:** Does Manufacturing introduce a controlled machine operational
state, and does it replace or sit beside the free-form `status`?

**Options:**

| Option | Meaning | Consequence |
|---|---|---|
| A. New controlled column beside `status` | `operational_state` enum (`unknown`, `running`, `idle`, `down`, `maintenance`, `setup`) while `status` stays a display label | No destructive change; old data keeps meaning |
| B. Constrain `status` itself | Convert the free-form column to an enum | Breaks existing free text and imports |
| C. Derive state from plan/entry activity | Infer running/down from workboard data | Rejected: activity is not machine state |

**Recommended: A.** Never derive operational state from `is_active`, plan rows,
queue counts, or the phase-8 free-form status.

### A2. Downtime and maintenance authority

**Question:** Who may record a machine intervention, in what shape?

**Options:** append-only intervention events; mutable per-machine state; full
maintenance-management subsystem.

**Recommended: an append-only, organization-owned intervention record**
(machine, reason code, opened/closed timestamps, opened_by/closed_by, note,
optional work order reference), read by the leader surface. It is not a
maintenance-management system, spare-parts inventory, or technician scheduler.

**Reason vocabulary** stays a short owner-approved set (`breakdown`,
`mold_change`, `material_wait`, `quality_hold`, `planned_maintenance`, `other`).

### A3. Availability read semantics

**Recommended:** expose only descriptive evidence: current operational state,
open intervention (reason, since), and last recorded transition. Never expose
`available`, `free`, `reserved`, `scheduled`, or `capacity` until a separate
capacity/allocation authority exists.

### A4. Permission

**Recommended split:** reading requires the existing Manufacturing app access
plus the existing operator/admin route admission; writing an intervention
requires a new explicit permission (for example `manufacturing.machine.manage`)
approved by Platform ACL. Do not reuse plan-edit authority.

### A5. Qualification dependency

The organization ownership migrations are unexecuted. Therefore the
availability section must remain `unavailable` in ProductionPlans until
disposable qualification attests the schema and legacy-row behavior.

**Authority:** Owner (Manufacturing) for A1-A3; Owner (Platform ACL) for A4.

---

## 3. Package B — Staffing and skills

### B1. Does Manufacturing own a staffing read contract?

**Existing authorities:** organization membership, Workspace Profiles, app
roles, access profiles, and `production_entries.shift` (free text).

**Options:** reuse the existing assignment/profile context only; add a
Manufacturing-owned read-only staffing projection; build a roster/shift
scheduling subsystem.

**Recommended: reuse existing assignment context, and if a leader view needs
more, add a read-only projection over existing assignments plus a normalized
shift vocabulary.** A roster or scheduling subsystem is explicitly not
recommended: it would duplicate ACL/Workspace Profile authority.

### B2. Skills and certification

**Question:** Is machine-operation certification a Manufacturing-owned record?

**Recommended:** defer. There is no certification authority, and claiming one
would imply the app can certify an operator. If needed later, it must be an
owner-approved record with an issuing authority, not an inferred list.

### B3. Shift vocabulary

`shift` is currently free text with a default. **Recommended:** normalize to an
owner-approved vocabulary (`day`, `swing`, `night`, or the plant's own names)
through a controlled list, while preserving historical values as aliases.

**Authority:** Owner (Manufacturing + Platform identity).

---

## 4. Package C — Scrap disposition and shift handover

### C1. Disposition authority

**Question:** Who can decide that a rejected quantity is reworked, rejected, or
scrapped?

**Existing evidence:** production entries record good/rejected quantities; QC
entries link exactly; no disposition state exists.

**Options:** implicit (rejected is final); explicit append-only disposition
record; full rework work-order subsystem.

**Recommended: an explicit, append-only disposition record** (entry reference,
quantity, disposition `rework|reject|scrap`, reason code, decided_by, decided_at,
note), with the sum of dispositions never exceeding the recorded rejected
quantity. This is not a rework routing or costing system.

**Reason vocabulary** stays owner-approved and short.

### C2. QC relationship

A disposition may reference the exact linked QC entry when one exists. It must
not derive quality metrics, yields, or defect rates.

### C3. Shift handover artifact

**Recommended: reuse the existing `handoff_tracking` ledger** with a
`shift_handover` stage for open exceptions, rather than a new table. A dedicated
handover note table is the alternative if the owner wants immutable shift
narratives.

### C4. Permission

Writing a disposition is a production authority; it should be its own
permission, separate from plan editing and from QC inspection entry.

**Authority:** Owner (Manufacturing quality/production + Platform ACL).

---

## 5. Consolidated approval record

| Decision | Recommended default | Status |
|---|---|---|
| A1 controlled operational state | New column beside `status` | APPROVED 2026-12-12 |
| A2 intervention record | Append-only, organization-owned | APPROVED 2026-12-12 |
| A3 availability semantics | Descriptive evidence only | APPROVED 2026-12-12 |
| A4 machine permissions | Read: existing; write: new explicit permission | APPROVED 2026-12-12 |
| A5 qualification dependency | Keep `unavailable` until attested | APPROVED 2026-12-12 |
| B1 staffing authority | Reuse assignment context; optional read projection | APPROVED 2026-12-12 |
| B2 skills/certification | Defer | APPROVED 2026-12-12 |
| B3 shift vocabulary | Normalize with aliases | APPROVED 2026-12-12 |
| C1 disposition authority | Explicit append-only record | APPROVED 2026-12-12 |
| C2 QC relationship | Exact link only, no metrics | APPROVED 2026-12-12 |
| C3 handover artifact | Reuse `handoff_tracking` | APPROVED 2026-12-12 |
| C4 disposition permission | Separate production permission | APPROVED 2026-12-12 |

Approved by: Owner (Manufacturing)  Date: 2026-12-12

---

## 6. What becomes implementable after approval

- One machine-intervention migration plus an organization-admitted read seam.
- A descriptive machine-state row in the leader board and ProductionPlans
  packet (still never `available`).
- A normalized shift vocabulary and an optional staffing read projection.
- An append-only disposition record with exact rejected-quantity bounds.
- A shift handover entry in the existing handoff ledger.
- Database-free contract probes first; database qualification only with
  `OH_IPM_*` attestation.

## 7. Non-goals

Machine scheduling, capacity calendars, reservation, allocation, operator
certification, roster scheduling, rework routing, costing, quality metrics,
production release, telemetry, OEE, and physical safety certification.

## 8. Evidence commands

```bash
grep -rn -i 'downtime|machine_maintenance' --include='*.php' --include='*.sql' apps/Manufacturing
grep -rh 'CREATE TABLE' --include='*.sql' app/ apps/Platform apps/Manufacturing | grep -i 'shift|skill|certif|scrap|rework'
grep -rn 'shift' apps/Manufacturing/modules/ProductionEntries/migrations/*.sql
sed -n '1,30p' plugins/Base/migrations/003_handoff_tracking.sql
```

## 9. Implementation record (2026-12-12)

All 12 decisions were approved as recommended and implemented at source level:

| Area | Artifact | Probe |
|---|---|---|
| A1-A3 machine state and interventions | `modules/Machines/migrations/004_machine_operational_state.sql`, `modules/Machines/Services/MachineOperationalStateService.php` | `modules/Machines/Tests/probe_machine_operational_state.php` (**24/24**) |
| B3 shift vocabulary | `modules/ProductionEntries/Services/ShiftVocabularyService.php` | `modules/ProductionEntries/Tests/probe_shift_vocabulary.php` (**15/15**) |
| C1-C2 dispositions | `modules/ProductionEntries/migrations/004_production_dispositions.sql`, `modules/ProductionEntries/Services/ProductionDispositionService.php` | `modules/ProductionEntries/Tests/probe_production_disposition_contract.php` (**39/39**) |
| C3 shift handover | `Services/HandoffBoardService.php` (`shift_handover` stage, SLA entry, default owner) | same disposition probe |

Implemented behavior:

- Recording surfaces are wired: the Machines detail page shows the admitted
  operational state and intervention history and records open/close under
  `manufacturing.machine.manage`; the ProductionEntries edit page shows the
  disposition summary/history and records under
  `manufacturing.disposition.record`. Both permissions are owner-declared in
  `apps/Manufacturing/manifest.json`, so `platform_admin` receives them through
  the existing registry and other roles need an explicit ACL grant.
- `operational_state` is recorded evidence with a fixed vocabulary; it is
  never derived from `status`, `is_active`, plan rows, or queue counts.
- Interventions are append-only and organization-owned; opening locks the
  machine row, enforces one open intervention, and stores the prior state,
  which closing restores.
- Dispositions are append-only `rework|reject|scrap` records bounded by the
  entry's recorded rejected quantity; QC links must be exact.
- Shift normalization never rewrites stored rows; historical values remain.
- Availability remains `unavailable` everywhere.

Not done (authority or environment still missing): executing the migrations,
disposable database qualification, authenticated/browser acceptance for
recording interventions or dispositions, and any UI to record them.
