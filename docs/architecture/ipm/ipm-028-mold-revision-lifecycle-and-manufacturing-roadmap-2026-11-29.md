# IPM-028 Mold Revision Lifecycle and Manufacturing Roadmap Reconciliation

**Date:** 2026-11-29  
**Verdict:** **PASS for lifecycle definition and roadmap reconciliation.**

Runtime revision mutation remains inactive. Runtime mold ownership enforcement
remains the literal committed `false` gate. This record defines proposed
business rules and sequencing only; it does not add routes, services, schema,
migrations, activation, or database behavior.

## 1. IPM-027 Activation Gate Preserved

Operational mold creation and deletion remain unavailable while
`ProductMoldMutationAdmission::isRuntimeActivationEnabled()` is disabled.
IPM-026 scoped reads and the IPM-027 fail-closed mutation correction must ship
with any separately authorized active enforcement change.

The following release prerequisites remain pending:

1. Migration 016 target-schema and idempotency evidence.
2. Read-only inventory of organization-owned, NULL-owned, and dependent mold
   records.
3. Application/schema compatibility evidence.
4. Deployment ordering and rollback ownership.
5. Explicit owner authorization to enable runtime enforcement.

No target environment was accessed, no runtime gate was enabled, and no
completed activation qualification was repeated.

## 2. Existing Revision Reality

### Canonical sources

- Products owns `part_molds`, its `INT` canonical mold identity, Product-scoped
  `(product_id, mold_code)` uniqueness, machine preference fields, and
  organization ownership migration 016.
- InjectionMolding owns the additive `ipm_mold_revisions` table and the
  organization-scoped `MoldRevisionReadService`.
- Platform Organization owns membership authority and
  `OrganizationMembershipContext`.
- Product ownership admission and transaction/locking behavior are reused; no
  parallel ownership or authorization service is proposed.

### Current schema

`ipm_mold_revisions` currently provides:

- `revision_id`, `mold_id`, `organization_id`, positive `revision_no`;
- `status` values `draft`, `released`, `superseded`, `archived`;
- a snapshot of cavity, dimensions, clamp/shot, runner, cycle, and preferred
  machine fields;
- `effective_from`/`effective_to`;
- release and creator audit identities/timestamps;
- unique `(mold_id, revision_no)`;
- restrictive foreign keys to the canonical mold, organization, and users;
- release-evidence and effective-window checks.

The schema does **not** currently provide a replacement/replaced-by reference,
release approval identity separate from `released_by_user_id`, a release
reason, a change request, a production-order reference, a machine-fit child
table, an active-revision uniqueness constraint, or a multi-product mold
relationship. These are limitations to resolve through an approved future
contract or migration, not to infer or implement in IPM-028.

## 3. Proposed Mold Revision Lifecycle

These are **PROPOSED** defaults for owner approval.

### State meanings

| State | Meaning | Operational use |
|---|---|---|
| `draft` | Editable engineering candidate not eligible for production | Authoring and review |
| `released` | Approved revision eligible for new production setup | Exact production reference |
| `superseded` | Replaced by a later released revision | Historical traceability only |
| `archived` | Retained but intentionally unavailable for future use | Audit/history only |

### Recommended transitions

| From | To | Allowed condition |
|---|---|---|
| `draft` | `draft` | Edit only by authorized revision editor |
| `draft` | `released` | Release validation and approval pass |
| `draft` | `archived` | Author abandons candidate; preserve audit row |
| `released` | `superseded` | Atomic release of a replacement revision |
| `superseded` | `archived` | Retention/archive authority confirms no active use |
| `archived` | — | Terminal; never reopen or edit |
| `released` | `draft` | **Denied**; create a new revision |
| `superseded` | `released` | **Denied**; create a new revision |

The recommended operational model is **one current released revision per
physical mold**. Releasing a new revision locks the mold row, validates the
new revision, marks the prior released revision `superseded`, and releases the
new revision in one transaction. This avoids ambiguous setup selection and
keeps historical production references stable.

An alternative is to permit multiple non-overlapping future `released`
revisions based on effective windows. That requires an exclusion/overlap
contract not present in the schema and is not recommended for the first
implementation.

### Revision numbering and uniqueness

- `revision_no` is server-assigned as the next positive number under a
  canonical mold row lock.
- The database uniqueness constraint remains authoritative.
- Numbers are never reused after archive or supersession.
- Client-provided numbers are hints at most; the server must not trust them.
- Concurrent draft/revision creation must serialize on the mold identity and
  convert duplicate-key evidence into a safe retry/error outcome.

### Draft creation, editing, abandonment, and deletion

- A draft copies the selected engineering snapshot and ownership identity from
  the authorized canonical mold/revision context.
- Draft edits are allowed only while `status='draft'`, under the proposed
  revision-edit permission and existing organization/assignment admission.
- Abandonment should transition to `archived`, not delete, to preserve the
  engineering decision trail.
- Hard deletion is not part of the default lifecycle. If the owner permits it,
  it is limited to an unreferenced draft, inside a transaction, after
  restrictive dependent-row checks. Released, superseded, or archived
  revisions are never ordinarily deleted.

### Release prerequisites

A future release service should require:

1. validated membership context matching both canonical mold ownership and
   revision organization;
2. canonical mold existence and stable identity;
3. positive unique revision number allocated under lock;
4. all required engineering fields validated with domain ranges;
5. machine compatibility evidence for the intended production use;
6. effective window validity and no overlapping current release;
7. release reason/change evidence and creator/releaser identity;
8. no unresolved ownership, dependent-reference, or contradictory snapshot
   state; and
9. the proposed release permission plus existing mold assignment/management
   authority.

### Released immutability

After release, `mold_id`, `organization_id`, `revision_no`, all engineering
snapshot fields, creator identity, and release identity/time are immutable.
Only lifecycle transitions and their bounded audit metadata may change. A
correction to an engineering field requires a new revision; it must never
rewrite a released historical snapshot.

### Engineering change versus maintenance

The following require a new engineering revision:

- cavity count or family configuration;
- mold dimensions, weight, runner, cycle, clamp, or shot requirements;
- machine compatibility requirements;
- validated process capability that changes the mold's production envelope.

Routine cleaning, repair, inspection, lubrication, preventive maintenance,
replacement of wear parts, and temporary downtime are not revisions. They
belong to a future Maintenance/event capability and must reference the mold
and, where relevant, the exact released revision. Routine process parameters
belong to a future production-process/setup record unless they change the
certified mold capability.

### Production references and history

Future production orders/setups must reference the exact
`(mold_id, revision_id, organization_id)` released snapshot selected at setup
time. The reference must be immutable after production starts and must remain
readable even after the mold revision is superseded or archived. A future
schema contract must enforce that the revision belongs to the referenced mold
and organization; this is not implemented here.

## 4. Model Limitations and Owner Decisions

| Decision | Recommended default | Consequence |
|---|---|---|
| One or multiple released revisions | One current released revision per mold | Simple setup selection; future scheduling needs a separate effective-window decision |
| Release replacement behavior | New release atomically supersedes old release | Strong traceability; requires row locking |
| Draft abandonment | Archive, do not delete | Preserves engineering history and consumes revision number |
| Draft hard deletion | Deny by default; optional only for unreferenced drafts | Avoids irreversible audit loss |
| Revision numbering | Server `MAX + 1` under mold lock; never reuse | Predictable history and concurrency safety |
| Release authority | Existing mold assignment/admin admission plus explicit future revision-release permission | Prevents ordinary edit authority from silently becoming release authority |
| Effective dates | Validate windows; no overlapping active release in V1 | Avoids ambiguous production selection |
| Production reference | Require exact released revision before production starts | Reconstructable historical production |
| Family/multi-product mold | Keep current Product-owned model; defer cross-product relationship | No speculative join table; current `is_family_mold` is only a flag |
| Maintenance/repair | Separate future Maintenance/event record | Prevents revision history from becoming a repair log |
| Release correction | New revision only | Released snapshots remain immutable |
| Legacy NULL-owned revisions/molds | Preserve and deny ordinary scoped use/mutation | Requires explicit owner disposition before any remediation |

The owner must approve or reject the defaults, especially: one released
revision, archive-versus-delete, release authority, future effective windows,
and the production-order reference contract.

## 5. Roadmap Reconciliation

This is a reconciliation of the existing Manufacturing app/module inventory,
not a new governance framework.

### Existing authoritative capabilities

| Direction | Existing owner and evidence | Classification |
|---|---|---|
| Parts, canonical molds, BOM references | Manufacturing `Products`, `Bom`, Shared Item `item_ref` contract | Existing; reuse |
| Mold revision foundation | Manufacturing `InjectionMolding`; schema/read-only service only | Existing foundation; next implementation after approval |
| Machines and part-machine eligibility | Manufacturing `Machines`, `PartMachineMap` | Existing; extend with mold-fit contract |
| Materials, stock, reservations, storage governance | Manufacturing `MaterialManagement` | Existing; extend/integrate, do not create Inventory duplicate |
| Production plans/targets | `ProductionPlans`, `Coverage`, `DailyOrders`, `PreOrders` | Existing planning surfaces; reconcile |
| Production execution/shift reporting | `ProductionEntries`, `AssemblyPlans`, `AssemblyEntries` | Existing process modules; extend |
| QC and controls | `QCPlans`, `QCEntries`, `Workflow` | Existing; extend |
| Dispatch/reconciliation | `DispatchEntries`, `DispatchOpsService`, `Ledger` | Existing; currently has separate lifecycle constraints |
| Purchasing/suppliers/receipts | Procurement app and its Requests/Purchase Orders/Receipts modules | Existing adjacent app; integrate through contracts |
| Staff, attendance, leave, timecards, schedules | SBAIO `Staff` and process modules | Existing adjacent app; consume authoritative availability/qualification evidence |

### Candidate classification

| Proposed capability | Classification | Recommended owner/boundary |
|---|---|---|
| Mold revision management | Extension of existing module | InjectionMolding, using Products mold and Platform membership |
| Mold-machine compatibility | Extension/integration | Products/PartMachineMap owns general eligibility; InjectionMolding owns molding-specific requirements |
| Injection process configurations | Extension | InjectionMolding, referencing exact mold revision and machine |
| Capacity calculations and production targets | Extension of existing planning | Manufacturing `Coverage`/`ProductionPlans`; use Machines, materials, staff, and time reservations |
| Production scheduling/resource allocation | Extension/integration | Manufacturing planning modules; no new scheduler until current contracts are reconciled |
| Production execution, shift reports, monitoring | Existing extension | ProductionEntries, AssemblyEntries, QCEntries, DispatchEntries |
| Deviation/corrective action and reconciliation | Cross-domain extension | Manufacturing Workflow/QC/Ledger, with audit semantics; do not duplicate generic workflow blindly |
| OEE, productivity, cost, traceability | Deferred extension | Manufacturing after reliable execution, material, labor, and machine event evidence |
| Material requirements planning | Existing extension | MaterialManagement plus BOM and ProductionPlans |
| Purchasing and supplier replenishment | Existing adjacent app integration | Procurement; Manufacturing sends bounded requirements, Procurement owns purchasing records |
| Stock/inventory | Existing Manufacturing capability | MaterialManagement/Ledger; no new Inventory app proposed |
| HR/staff/shift scheduling/qualifications | Existing adjacent domain | SBAIO Staff/Schedules/Attendance/Leave/Timecards; no HR duplicate in Manufacturing |
| Hako/box management | Deferred candidate | First inventory/packaging/logistics ownership audit; no module approved |
| Pallet management | Deferred candidate | Evaluate with packaging, warehouse, and logistics; no duplicate master |
| Space/storage management | Deferred candidate | Evaluate with MaterialManagement storage fields and future logistics; no new schema yet |
| Internal logistics/resource movement | Deferred cross-domain integration | Requires stock, containers, pallets, locations, and reservations contracts |
| Quality management | Existing extension | QC modules first; broader quality domain only after gap inventory |
| Machine/mold maintenance | Deferred cross-domain capability | Requires Maintenance ownership decision; repair events must not become revisions |
| Advanced scheduling/telemetry | Deferred | Depends on stable planning and execution contracts; PLC safety remains outside software |

No existing authoritative Hako, pallet, independent warehouse, HR, or
telemetry application/module was found in the relevant inventory. Their absence
is a planning fact, not authorization to create them in this milestone.

## 6. Dependency-Driven Sequence

1. **Approve this revision lifecycle** and retain IPM-027 activation gates.
2. **Implement the revision lifecycle** in InjectionMolding only after owner
   decisions and target schema/activation prerequisites are separately
   authorized.
3. **Define mold-machine fit and process configuration** using Products,
   Machines, PartMachineMap, and exact released revision references.
4. **Reconcile BOM/material requirements and capacity** through Bom,
   MaterialManagement, Coverage, and ProductionPlans.
5. **Connect planning to execution readiness** across ProductionEntries,
   Assembly, QC, and Dispatch without replacing existing lifecycle authorities.
6. **Integrate purchasing, staff availability/qualification, inventory,
   containers, pallets, storage, and logistics reservations** only where an
   authoritative owner contract exists.
7. **Add deviations, reconciliation, OEE, cost, and traceability** after
   source events and reservations are reliable.
8. **Run authenticated end-to-end operational acceptance** over the full
   setup-to-execution path.

Total consumption and peak simultaneous availability must remain separate
resource concepts. Time-dependent reservations must not be represented as
static capacity alone.

## 7. Status and Next Milestone

- Runtime mold ownership enforcement: **disabled**.
- Revision routes and mutation workflows: **inactive**.
- IPM-027 activation requirements: **retained**.
- Legacy ownership: **preserved; no attribution or remediation**.
- Roadmap candidates: **recorded, not implemented**.

Recommended next functional milestone: owner-approved implementation of the
bounded InjectionMolding revision lifecycle, beginning with draft creation,
server-assigned numbering, release validation, one-current-release
supersession, and exact future production-reference design. It must follow,
not bypass, IPM-027 activation authorization and target-schema evidence.
