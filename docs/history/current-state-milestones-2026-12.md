# Archived Current-State Milestones (Extracted 2026-12-19)

Status: evidence only (extracted verbatim from `docs/CURRENT.md` on 2026-12-19 to keep `docs/CURRENT.md` concise as a context router). Do not treat this file as authority for active rules or current state.

## Manufacturing / IPM Milestones (IPM-025 through IPM-044A)

IPM-025 prepared and qualified the Products-owned organization-scoped mold
projection (**18/18** static, **14/14** disposable). IPM-026 integrated that
projection into authenticated admin/operator Part 360 flows and passed
**27/27** disposable controller acceptance. Cross-organization and NULL-owned
molds remain hidden; IPM-027 corrected disabled-gate mutation fallbacks and
qualified active behavior through a test-only source overlay (**32/32**).
Runtime mold ownership activation and revision workflows remain disabled.
Production activation is READY WITH CONDITIONS pending target-schema,
legacy-data, rollback, and explicit activation evidence.

IPM-028 defined the proposed mold revision lifecycle and reconciled the
owner's broader Manufacturing direction against the existing app/module
inventory. IPM-029 added and qualified the bounded draft create/edit workflow
through the existing Products ownership and membership seams. IPM-030
qualified release, atomic supersession, and superseded archival. IPM-030A
added the forward schema correction allowing abandoned drafts to archive with
NULL release evidence while preserving released/superseded evidence. IPM-031
added the bounded organization-scoped revision workspace, and IPM-032 added
the read-only mold/machine compatibility assessment boundary without new
persistence. Runtime activation, shared machine-catalog authorization,
planning/allocation, and execution linkage remain deferred.

IPM-033 is constrained to revision-owned production engineering fields and
deterministic theoretical calculations. It does not add a second approval
lifecycle, machine-specific operating settings, material/BOM master
integration, scheduling, allocation, execution, or safety limits.
Its database-free process probe passed **17/17**; governed disposable
qualification passed fresh/replay migration checks and **41/41** assertions;
IPM-029 and IPM-030 controller acceptance passed **45/45** and **73/73**.
Browser acceptance remains environment-bound, and IPM-024 qualification,
commit-failure injection, operational machine compatibility confirmation, and
IPM-027 activation prerequisites remain outstanding.

IPM-034 is complete (delivered on the former `ipm` branch, since consolidated
into `main`). It adds one nullable
live Product material-mapping reference to each mold revision, explicit
combined/decomposed loss semantics, and deterministic material requirements with
regrind as a source split rather than an added quantity. Material and BOM reads
remain owner-controlled, read-only, and scoped through the organization-owned
Product; material-master ownership and inventory remain unavailable. Released
revision immutability and the disabled runtime mutation gate are unchanged.
Final revalidation passed database-free coverage **44/44**, qualification
contract **37/37**, governed disposable qualification **55/55**, authenticated
IPM-029 acceptance **50/50**, architecture gates, deletion gates **28/28**, and
read-only deployment readiness. Browser acceptance remains environment-bound;
operational material movement, procurement, reservation, stock issue,
adjustment, and ledger transactions are not authorized. The existing
`sbaio-sales-status` and `manufacturing-bom` disposable dispatches remain blocked
by pre-entry repository-identity mismatch; no guard boundary was weakened.

IPM-035 adds pure, side-effect-free production capacity and resource
calculations. Its database-free probe passed **111/111**. IPM-035A verified
that ProductionPlans currently has no organization ownership, released mold
revision pin, or historical calculation snapshot. The future pin boundary is
the existing ProductionPlans create operation plus InjectionMolding's exact
released-revision read seam; generic reference fields are insufficient.
Machine, material-stock, staffing, scheduling, allocation, and operational
feasibility remain unresolved and are not production readiness. See
`docs/architecture/ipm/ipm-035a-production-plans-integration-readiness-2026-12-01.md`.

IPM-036A independently reviewed and corrected the bounded integration: pinned
plans also keep Product identity and planned good-part target immutable so they
cannot diverge from the IPM-035 snapshot. Existing approval remains a generic
planning transition, not production-order release. See
`docs/architecture/ipm/ipm-036a-production-plans-second-pass-closeout-2026-12-01.md`.

IPM-037B corrected the linked ProductionEntry admission race at source level:
the authoritative plan row is locked and revalidated inside the existing
transaction before entry/ledger commit. Focused coverage is **53/53**. The
consolidated owner package at
`docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`
provided the bounded policy basis for IPM-038. IPM-038 now implements explicit
linked submission identity, organization-scoped monitoring, Posted-only
achievement, incomplete-data disclosure, and existing queue/index/report/export
extensions. Release, cancellation/deletion correction, material, machine,
staff, scheduling, procurement, reservation, and cross-organization policy
remain excluded. Disposable qualification remains blocked by missing
owner-controlled `OH_IPM_*` evidence. IPM-038A corrected incomplete Posted
quantity projection so monitoring and queue surfaces no longer present missing
quantities as zero. See
`docs/architecture/ipm/ipm-038-production-monitoring-submission-identity-closeout-2026-12-02.md`.

IPM-040 implemented the bounded QC traceability foundation: nullable exact
QC-entry-to-ProductionEntry linkage, canonical admission through the persisted
organization and IPM snapshot chain, and a read-only organization-scoped
projection with explicit lifecycle and incomplete historical-attribution
states. Legacy/unlinked QC rows remain unattributed; no quality KPI,
disposition, scrap, defect, or production-control semantics were added.
Disposable migration/transaction/concurrency/authenticated-path qualification
remains blocked by missing owner-controlled `OH_IPM_*` evidence. See
`engineering/Manufacturing/QCEntries/decisions.md`.

IPM-042 implemented the owner-approved, detail-only ProductionEntries consumer
of that read model. The existing edit/detail surface displays exact linked QC
identity/type/lifecycle, checked/pass/fail quantities, historical attribution,
and production-quantity completeness after persisted organization admission
and independent `qc_entries.leader.view` authorization. Multiple inspections
remain individual under the existing deterministic bounded read order. No QC
navigation, metric, mutation, route, permission, report, export, dashboard,
widget, schema, or ProductionPlans behavior was added. IPM-040 qualification
and authenticated/browser acceptance remain blocked or unexecuted.

IPM-043 now implements the bounded, read-only ProductionPlans readiness packet
on the existing detail surface. It is organization-admitted and separates
planning, historical engineering, Posted execution, unresolved resources, and
production-release authority. `InProgress`, planning references, and pinned
revision snapshots remain insufficient to claim release authorization. See
`docs/architecture/ipm/ipm-043-production-control-readiness-boundary-closeout-2026-12-04.md`.

IPM-044 completed the repository-backed machine compatibility and availability
authority assessment. Machines and PartMachineMap remain global/unscoped in
current runtime paths; Product–Machine mappings are eligibility evidence, not
mold/revision compatibility, and no authoritative machine maintenance,
scheduling, reservation, allocation, or availability source exists. The
recommended next slice is an owner-approved organization-admitted read-only
machine evidence seam consumed by the existing ProductionPlans packet. See
`docs/architecture/ipm/ipm-044-machine-compatibility-availability-authority-assessment-2026-12-06.md`.

The IPM-044A owner decision package is prepared at
`docs/architecture/ipm/ipm-044a-machine-evidence-read-boundary-owner-decisions-2026-12-12.md`.
Its six decisions were approved 2026-12-12 and the bounded source
implementation is complete with database-free coverage **59/59**, including a
descriptive mold-changeover estimate (`engineering_estimate_only`). Operational
qualification remains blocked on `OH_IPM_*` attestation; machine availability,
maintenance, scheduling, allocation, and release remain unavailable authorities.

## Shell / My Work / Provider Admission Milestones (OH-AUTO1-095 through OH-AUTO2-112)

- OH-AUTO1-095 — the read-only work/process-area authority inventory is
  complete. It found no independent area authorization dimension.
- OH-AUTO1-096 — the bounded Manufacturing-owned scope-safe work/process
  presentation projection is complete for existing Assembly/QC Processing
  lanes. Machine/production and broad My Work sources remain excluded pending
  equivalent scope evidence.
- OH-AUTO1-097 — the broad My Work projection now fails closed before limited
  queue collection for restricted operational scopes. Explicit empty scope
  retains its existing owner-defined unrestricted meaning; Core remains
  unchanged.
- OH-AUTO1-098 — the restricted-scope state is forwarded through Shell `/me`
  composition and rendered as a localized unavailable state. Notifications and
  role links remain suppressed because their current providers do not provide
  an independently proven, non-mutating, scope-safe read contract.
- OH-AUTO2-100 — restricted My Work now performs a read-only assignment/scope
  preflight before legacy schema/bootstrap paths. Restricted, malformed,
  denied, and unavailable evidence remains contained; explicit unrestricted
  scope preserves the established path. Unrestricted notification/escalation
  safety and parallel `/me` provider mutation remain deferred.
- OH-AUTO2-101 — My Work notification summary and recent-list reads no longer
  initialize notification schema or invoke escalation. Missing notification
  storage is surfaced as unavailable to the My Work projection. Explicit
  escalation service entry points remain separate; no scheduler or route was
  added.
- OH-AUTO2-104 — Material Management `/me` summaries now use a non-mutating
  read path with missing/incompatible storage suppression; ordinary setup and
  mutation consumers retain schema authority.
- OH-AUTO2-105 — Manufacturing host providers now require existing Platform
  app/module authority before operational collection. SBAIO personnel/payroll
  summaries and watchlists remain suppressed because no record-level
  authorization contract is available; route-authorized navigation remains.
  Implementation acceptance is provisional: OH-AUTO2-105R is open because an
  existing DB-backed SBAIO probe was accidentally run against the repository's
  configured local development target. No cleanup or further DB operation is
  authorized until the target and impact are independently assessed.
- OH-AUTO2-105S — the unguarded SBAIO DB-backed probe now requires the existing
  disposable entry-point attestation before any application autoload/bootstrap;
  the isolated source-root inventory contains 29 governed DB entry points.
- OH-AUTO2-106 — the independent, non-database host-provider capability
  governance design audit was accepted by Planner. Its findings authorize the
  bounded OH-AUTO2-107 implementation; OH-AUTO2-105B remains blocked.
- OH-AUTO2-107 — the bounded Platform-owned `/me` provider admission
  foundation is implemented. Six navigation-only providers are admitted from
  version-controlled app manifests; unsupported operational callbacks fail
  closed before provider loading. No Core or database change was made.
- OH-AUTO2-108 — suppressed operational providers were inventoried against
  their actual callbacks and read-safety evidence. No operational provider met
  the complete admission contract, so none was restored; Material Management
  read safety remains proven but its composite summary callback lacks complete
  record-scope evidence. SBAIO sensitive providers remain suppressed.
- OH-AUTO2-109 — extracted and admitted one bounded Manufacturing Material
  Management aggregate summary provider. It uses existing module authority and
  `summaryReadOnly()` only; the composite callback, monitoring providers, and
  SBAIO sensitive providers remain suppressed.
- OH-AUTO2-110 — record-scope audit proved that the Material aggregate ignores
  restricted scope and must not be admitted on module authority alone.
- OH-AUTO2-111 — the unsafe Material aggregate hook and descriptor are removed
  from executable Manufacturing `/me` metadata. The provider source and
  `summaryReadOnly()` remain preserved but inactive; six navigation providers
  remain admitted.
- OH-AUTO2-112 — the read-only record-scope investigation is complete and
  classified **OPTION C — BLOCKED**. Existing part/machine query filters do not
  map consistently to all Material aggregate sources; no whole-domain authority
  was found. OH-AUTO2-111 containment remains in force.
